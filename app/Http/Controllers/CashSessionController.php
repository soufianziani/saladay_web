<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CashSession;
use App\Models\ComplimentaryMeal;
use App\Models\Order;
use App\Models\PrintLog;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\TicketClock;
use App\Services\ZReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\Process\Process;

class CashSessionController extends Controller
{
    private const CASH_AMOUNT = 'required|numeric|decimal:0,2|min:0|max:99999999.99';

    public function __construct(
        private AuditLogService $audit,
        private ZReportService $zReport,
    ) {}

    public function open(Request $request)
    {
        $actor = $request->user();
        $validated = $request->validate([
            'opening_float' => self::CASH_AMOUNT,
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
                'session' => $existing->only(['id', 'user_id', 'cash_register_id', 'status', 'opening_float', 'opened_at']),
            ], 409);
        }

        $openedOnPc = TicketClock::fromRequest($request);
        $session = DB::transaction(function () use ($actor, $validated, $registerId, $openedOnPc, $request) {
            ComplimentaryMealController::bumpShiftEpoch();

            $session = CashSession::create([
                'user_id' => $actor->id,
                'cash_register_id' => $registerId,
                'status' => CashSession::STATUS_OPEN,
                'opening_float' => $validated['opening_float'],
                'opened_at' => now('Africa/Casablanca'),
            ]);

            $this->audit->log('cash_session.opened', $actor, null, 'CashSession', $session->id, [
                'opening_float' => (float) $session->opening_float,
                'pc_time' => $openedOnPc,
            ], $request, $session->id);

            return $session;
        });

        return response()->json([
            'success' => true,
            'session' => $session->only(['id', 'user_id', 'cash_register_id', 'status', 'opening_float', 'opened_at']),
        ], 201);
    }

    public function total(Request $request)
    {
        $session = $this->activeSession($request)->with('cashRegister:id,name')->first();

        return response()->json([
            'session_id' => $session?->id,
            'opening_float' => $session ? (float) $session->opening_float : null,
            'register_name' => $session?->cashRegister?->name,
            'status' => $session?->status,
            'opened_at' => $session?->opened_at?->toISOString(),
        ])->header('Cache-Control', 'no-store');
    }

    private function activeSession(Request $request): Builder
    {
        $actor = $request->user();
        $registerId = $request->session()->get('pos_cash_register_id') ?? $actor->cashRegister?->id;

        return CashSession::where('status', CashSession::STATUS_OPEN)
            ->where('user_id', $actor->id)
            ->where('cash_register_id', $registerId);
    }

    private function expectedCash(CashSession $session): float
    {
        return round((float) $session->opening_float + $session->completedSalesTotal(Order::PAYMENT_CASH), 2);
    }

    public function close(Request $request)
    {
        $actor = $request->user();
        $validated = $request->validate([
            'session_id' => 'sometimes|required|integer|min:1',
            'closing_cash_counted' => self::CASH_AMOUNT,
            'closing_card_counted' => 'sometimes|' . self::CASH_AMOUNT,
            'count_basis' => 'sometimes|required|in:cash',
        ]);

        $closedOnPc = TicketClock::fromRequest($request);
        $closedSession = DB::transaction(function () use ($request, $validated, $closedOnPc) {
            $query = $this->activeSession($request);
            if (isset($validated['session_id'])) {
                $query->whereKey($validated['session_id']);
            }
            $locked = $query->lockForUpdate()->first();

            if (! $locked) {
                return null;
            }

            $expectedCash = $this->expectedCash($locked);
            $cardTotal = round($locked->completedSalesTotal(Order::PAYMENT_CARD), 2);
            if ($cardTotal > 0 && ! isset($validated['closing_card_counted'])) {
                throw ValidationException::withMessages(['closing_card_counted' => __('pos.errors.card_count_required')]);
            }
            $counted = (float) $validated['closing_cash_counted'];
            $countedCard = (float) ($validated['closing_card_counted'] ?? 0);
            $variance = round($counted - $expectedCash, 2);

            $locked->update([
                'status' => CashSession::STATUS_CLOSED,
                'closing_cash_counted' => $counted,
                'closing_cash_expected' => $expectedCash,
                'closing_card_total' => $cardTotal,
                'closing_card_counted' => $countedCard,
                'closing_variance' => $variance,
                'closed_at' => now('Africa/Casablanca'),
            ]);

            $this->audit->log('cash_session.closed', $request->user(), null, 'CashSession', $locked->id, [
                'closing_cash_counted' => $counted,
                'closing_cash_expected' => $expectedCash,
                'closing_card_total' => $cardTotal,
                'closing_card_counted' => $countedCard,
                'closing_variance' => $variance,
                'pc_time' => $closedOnPc,
            ], $request, $locked->id);

            return $locked;
        });

        if (! $closedSession) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune session ouverte pour cet employé.',
            ], 404);
        }

        // Dispatch the sales ticket and any non-empty complimentary-meal ticket separately.
        $reports = $this->zReport->buildEndOfServiceReports($closedSession);
        $printResult = $this->dispatchTwoEndOfServicePrints($closedSession, $reports, $actor, false);

        $result = $this->countResult($closedSession);
        $result['print_result'] = $actor->isAdmin() ? $printResult : [
            'sales_status' => $printResult['sales_status'],
            'complimentary_status' => $printResult['complimentary_status'],
        ];

        return response()->json($result + ($actor->isAdmin() ? [
            'session' => $closedSession,
            'reports' => $reports,
        ] : []))->header('Cache-Control', 'no-store');
    }

    public function result(Request $request, int $id)
    {
        $session = CashSession::whereKey($id)
            ->where('user_id', $request->user()->id)
            ->where('status', CashSession::STATUS_CLOSED)
            ->whereNotNull('closing_cash_counted')
            ->firstOrFail();

        return response()->json($this->countResult($session))->header('Cache-Control', 'no-store');
    }

    private function countResult(CashSession $session): array
    {
        $cashVariance = (float) $session->closing_variance;
        $cardVariance = $session->cardVariance();
        $cardTotal = (float) $session->closing_card_total;
        $variance = round($cashVariance + ($cardVariance ?? 0), 2);
        $hasBothDirections = min($cashVariance, $cardVariance ?? 0) < 0 && max($cashVariance, $cardVariance ?? 0) > 0;

        return [
            'success' => true,
            'session_id' => $session->id,
            'counted_cash' => $session->closing_cash_counted,
            'expected_cash' => $session->closing_cash_expected,
            'card_total' => $session->closing_card_total ?? '0.00',
            'counted_card' => $session->closing_card_counted,
            'counted_total' => $cardVariance === null && $cardTotal > 0
                ? null
                : number_format((float) $session->closing_cash_counted + (float) $session->closing_card_counted, 2, '.', ''),
            'expected_total' => number_format((float) $session->closing_cash_expected + $cardTotal, 2, '.', ''),
            'cash_variance' => $session->closing_variance,
            'card_variance' => $cardVariance === null ? null : number_format($cardVariance, 2, '.', ''),
            'variance' => number_format($variance, 2, '.', ''),
            'outcome' => match (true) {
                $hasBothDirections => 'mixed',
                $variance < 0 => 'shortage',
                $variance > 0 => 'surplus',
                $cardVariance === null && $cardTotal > 0 => 'card_unverified',
                default => 'balanced',
            },
        ];
    }

    public function history(Request $request)
    {
        $validated = $request->validate(['session' => 'nullable|integer|min:1']);
        $sessions = CashSession::where('status', CashSession::STATUS_CLOSED)
            ->whereNotNull('closing_cash_counted')
            ->with(['cashRegister:id,name', 'user:id,name']);
        $openSessions = CashSession::where('status', CashSession::STATUS_OPEN)->with(['cashRegister:id,name', 'user:id,name']);
        $selected = isset($validated['session'])
            ? (clone $sessions)->find($validated['session']) ?? (clone $openSessions)->findOrFail($validated['session'])
            : null;
        $closed = $selected && ! $selected->isOpen();
        $history = $closed ? AuditLog::where('cash_session_id', $selected->id)
            ->where('action', 'cash_session.count_corrected')
            ->with('authorizedBy:id,name')
            ->latest('id')->get(['id', 'authorized_by_user_id', 'metadata', 'created_at']) : [];

        return Inertia::render('CashCountHistory', [
            'sessions' => $sessions->latest('id')->paginate(20),
            'openSessions' => $openSessions->latest('id')->get(),
            'selected' => $selected,
            'currentExpected' => $selected?->isOpen() ? $this->expectedCash($selected) : null,
            'reports' => $closed ? $this->zReport->buildEndOfServiceReports($selected) : null,
            'corrections' => $history,
        ])->toResponse($request)->header('Cache-Control', 'no-store');
    }

    public function correct(Request $request, int $id)
    {
        $validated = $request->validate([
            'closing_cash_counted' => self::CASH_AMOUNT,
            'previous_counted' => self::CASH_AMOUNT,
            'closing_card_counted' => 'sometimes|' . self::CASH_AMOUNT,
            'previous_card_counted' => 'required_with:closing_card_counted|numeric|decimal:0,2|min:0|max:99999999.99',
            'reason' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($request, $id, $validated) {
            $session = CashSession::where('status', CashSession::STATUS_CLOSED)
                ->whereNotNull('closing_cash_counted')
                ->whereNotNull('closing_cash_expected')
                ->lockForUpdate()->findOrFail($id);
            $previous = (float) $session->closing_cash_counted;
            $corrected = (float) $validated['closing_cash_counted'];
            abort_if($previous !== (float) $validated['previous_counted'], 409, 'Le comptage a changé. Actualisez la session.');
            $previousCard = $session->closing_card_counted === null ? null : (float) $session->closing_card_counted;
            $correctedCard = $previousCard;
            if (isset($validated['closing_card_counted'])) {
                abort_if($previousCard !== (float) $validated['previous_card_counted'], 409, 'Le comptage carte a changé. Actualisez la session.');
                $correctedCard = (float) $validated['closing_card_counted'];
            }
            if ($previous === $corrected && $previousCard === $correctedCard) {
                return;
            }

            $session->update([
                'closing_cash_counted' => $corrected,
                'closing_variance' => round($corrected - (float) $session->closing_cash_expected, 2),
                'closing_card_counted' => $correctedCard,
            ]);
            $admin = $request->user();
            $this->audit->log('cash_session.count_corrected', $admin, $admin, 'CashSession', $session->id, [
                'previous_counted' => $previous,
                'corrected_counted' => $corrected,
                'previous_card_counted' => $previousCard,
                'corrected_card_counted' => $correctedCard,
                'reason' => $validated['reason'],
            ], $request, $session->id);
        });

        return response()->json(['success' => true]);
    }

    public function printReports(Request $request, int $id)
    {
        $actor = $request->user();
        $validated = $request->validate([
            'report_type' => 'required|in:sales,complimentary,both',
        ]);

        $session = CashSession::findOrFail($id);
        if (! $actor->isAdmin() && ($validated['report_type'] !== 'complimentary' || (int) $session->user_id !== (int) $actor->id)) {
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
