<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\ComplimentaryMeal;
use App\Models\Order;
use App\Models\PrintLog;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ZReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class CashSessionController extends Controller
{
    public function __construct(
        private AuditLogService $audit,
        private ZReportService $zReport,
    ) {}

    public function open(Request $request)
    {
        $actor = $request->user();
        $validated = $request->validate([
            'opening_float' => 'sometimes|numeric|min:0',
        ]);

        $registerId = $request->session()->get('pos_cash_register_id') ?? $actor->cashRegister?->id;

        $existing = CashSession::where('status', CashSession::STATUS_OPEN)
            ->where(function ($q) use ($actor, $registerId) {
                $q->where('user_id', $actor->id);
                if ($registerId !== null) {
                    $q->orWhere('cash_register_id', $registerId);
                }
            })
            ->first();
        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Une session de caisse est déjà ouverte.',
                'session' => $existing,
            ], 409);
        }

        $session = DB::transaction(function () use ($actor, $validated, $registerId) {
            ComplimentaryMealController::bumpShiftEpoch();

            return CashSession::create([
                'user_id' => $actor->id,
                'cash_register_id' => $registerId,
                'status' => CashSession::STATUS_OPEN,
                'opening_float' => round((float) ($validated['opening_float'] ?? 1000.00), 2),
                'opened_at' => now('Africa/Casablanca'),
            ]);
        });

        $this->audit->log('cash_session.opened', $actor, null, 'CashSession', $session->id, [
            'opening_float' => (float) $session->opening_float,
        ], $request, $session->id);

        return response()->json([
            'success' => true,
            'session' => $session,
        ], 201);
    }

    public function close(Request $request)
    {
        $actor = $request->user();
        $validated = $request->validate([
            'closing_cash_counted' => 'required|numeric|min:0',
        ]);

        $registerId = $request->session()->get('pos_cash_register_id') ?? $actor->cashRegister?->id;

        $closedSession = DB::transaction(function () use ($actor, $registerId, $validated) {
            $locked = CashSession::where('status', CashSession::STATUS_OPEN)
                ->where('user_id', $actor->id)
                ->when(
                    $registerId !== null,
                    fn ($q) => $q->where('cash_register_id', $registerId),
                    fn ($q) => $q->whereNull('cash_register_id')
                )
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                return null;
            }

            $salesTotal = (float) Order::where('cash_session_id', $locked->id)
                ->where('status', Order::STATUS_COMPLETED)
                ->sum('total');

            $expectedCash = round(((float) $locked->opening_float) + $salesTotal, 2);
            $counted = round((float) $validated['closing_cash_counted'], 2);
            $variance = round($counted - $expectedCash, 2);

            $locked->update([
                'status' => CashSession::STATUS_CLOSED,
                'closing_cash_counted' => $counted,
                'closing_cash_expected' => $expectedCash,
                'closing_variance' => $variance,
                'closed_at' => now('Africa/Casablanca'),
            ]);

            return $locked->fresh();
        });

        if (! $closedSession) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune session ouverte pour cet employé.',
            ], 404);
        }

        // Generate TWO physically separate End-of-Service reports and dispatch sequentially
        $reports = $this->zReport->buildEndOfServiceReports($closedSession);
        $printResult = $this->dispatchTwoEndOfServicePrints($closedSession, $reports, $actor, false);

        $this->audit->log('cash_session.closed', $actor, null, 'CashSession', $closedSession->id, [
            'closing_cash_counted' => (float) $closedSession->closing_cash_counted,
            'closing_cash_expected' => (float) $closedSession->closing_cash_expected,
            'closing_variance' => (float) $closedSession->closing_variance,
            'print_result' => $printResult,
        ], $request, $closedSession->id);

        return response()->json([
            'success' => true,
            'session' => $closedSession,
            'reports' => $reports,
            'print_result' => $printResult,
        ]);
    }

    public function printReports(Request $request, int $id)
    {
        $actor = $request->user();
        $validated = $request->validate([
            'report_type' => 'required|in:sales,complimentary,both',
        ]);

        $session = CashSession::findOrFail($id);
        if (! $actor->isAdmin() && (int) $session->user_id !== (int) $actor->id) {
            return response()->json([
                'success' => false,
                'message' => __('pos.errors.forbidden'),
            ], 403);
        }

        if ($session->isOpen()) {
            return response()->json([
                'success' => false,
                'message' => 'La session doit être clôturée avant d\'imprimer les rapports.',
            ], 422);
        }

        $reports = $this->zReport->buildEndOfServiceReports($session);
        $onlyKeys = match ($validated['report_type']) {
            'sales' => ['customer_sales_report'],
            'complimentary' => ['complimentary_meals_report'],
            'both' => ['customer_sales_report', 'complimentary_meals_report'],
        };

        $printResult = $this->dispatchTwoEndOfServicePrints($session, $reports, $actor, true, $onlyKeys);

        $this->audit->log('cash_session.reports_printed', $actor, null, 'CashSession', $session->id, [
            'report_type' => $validated['report_type'],
            'print_result' => $printResult,
        ], $request, $session->id);

        return response()->json([
            'success' => true,
            'print_result' => $printResult,
        ]);
    }

    /**
     * @return array<string, string|null>
     */
    private function windowsProcessEnv(): array
    {
        $env = [];
        foreach (['SystemRoot', 'WINDIR', 'PATH', 'TEMP', 'TMP', 'ComSpec', 'USERPROFILE', 'APPDATA', 'LOCALAPPDATA'] as $key) {
            $val = getenv($key);
            if ($val !== false && $val !== '') {
                $env[$key] = $val;
            }
        }
        $env['SystemRoot'] = $env['SystemRoot'] ?? 'C:\\Windows';
        $env['WINDIR'] = $env['WINDIR'] ?? 'C:\\Windows';
        $env['TEMP'] = $env['TEMP'] ?? sys_get_temp_dir();
        $env['TMP'] = $env['TMP'] ?? sys_get_temp_dir();
        if (empty($env['PATH'])) {
            $env['PATH'] = 'C:\\Windows\\System32;C:\\Windows;C:\\Windows\\System32\\WindowsPowerShell\\v1.0';
        }

        return $env;
    }

    /**
     * @param  array<int, string>  $onlyKeys
     * @return array{sales_status: string|null, complimentary_status: string|null, sales_error: string|null, complimentary_error: string|null}
     */
    private function dispatchTwoEndOfServicePrints(
        CashSession $session,
        array $reports,
        User $actor,
        bool $isDuplicate = false,
        array $onlyKeys = ['customer_sales_report', 'complimentary_meals_report']
    ): array {
        $scriptPath = storage_path('app/scripts/print_kitchen_text.ps1');
        $psExe = file_exists('C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe')
            ? 'C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe'
            : 'powershell';

        $result = [
            'sales_status' => null,
            'complimentary_status' => null,
            'sales_error' => null,
            'complimentary_error' => null,
        ];

        $map = [
            'customer_sales_report' => ['status_key' => 'sales_status', 'error_key' => 'sales_error', 'ticket_type' => 'end_of_service_sales'],
            'complimentary_meals_report' => ['status_key' => 'complimentary_status', 'error_key' => 'complimentary_error', 'ticket_type' => 'end_of_service_complimentary'],
        ];

        foreach ($onlyKeys as $key) {
            if (! isset($map[$key])) {
                continue;
            }
            $meta = $map[$key];
            $text = $reports[$key]['text'] ?? null;
            if (! $text) {
                continue;
            }

            $errorMessage = null;
            if (app()->runningUnitTests() || PHP_OS_FAMILY !== 'Windows' || ! file_exists($scriptPath)) {
                $status = 'mock';
            } else {
                $tmpFile = storage_path('app/tmp_eos_' . $key . '_' . uniqid('', true) . '.txt');
                file_put_contents($tmpFile, $text);
                try {
                    $proc = new Process([
                        $psExe,
                        '-NoProfile',
                        '-ExecutionPolicy',
                        'Bypass',
                        '-File',
                        $scriptPath,
                        '-TextPath',
                        $tmpFile,
                    ], null, $this->windowsProcessEnv());
                    $proc->setTimeout(15);
                    $proc->run();
                    if ($proc->isSuccessful()) {
                        $status = 'dispatched';
                    } else {
                        $status = 'failed';
                        $errorMessage = mb_substr(trim($proc->getErrorOutput() ?: $proc->getOutput() ?: 'print_failed'), 0, 250);
                    }
                } catch (\Throwable $e) {
                    $status = 'failed';
                    $errorMessage = mb_substr($e->getMessage(), 0, 250);
                } finally {
                    if (file_exists($tmpFile)) {
                        @unlink($tmpFile);
                    }
                }
            }

            if ($status === 'failed') {
                Log::error('End-of-service print failed', [
                    'cash_session_id' => $session->id,
                    'ticket_type' => $meta['ticket_type'],
                    'error' => $errorMessage,
                ]);
            } else {
                Log::info('End-of-service print dispatched', [
                    'cash_session_id' => $session->id,
                    'ticket_type' => $meta['ticket_type'],
                    'status' => $status,
                ]);
            }

            PrintLog::create([
                'printable_type' => 'CashSession',
                'printable_id' => $session->id,
                'ticket_type' => $meta['ticket_type'],
                'is_duplicate' => $isDuplicate,
                'user_id' => $actor->id,
                'cash_session_id' => $session->id,
                'status' => $status,
                'error_message' => $errorMessage,
                'printed_at' => now(),
            ]);

            $result[$meta['status_key']] = $status;
            $result[$meta['error_key']] = $errorMessage;
        }

        return $result;
    }
}
