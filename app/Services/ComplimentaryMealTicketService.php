<?php

namespace App\Services;

use App\Models\ComplimentaryMeal;
use App\Models\PrintLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class ComplimentaryMealTicketService
{
    public function __construct(private RecipeCustomizationService $recipes) {}

    /**
     * French-only BON DE CUISINE for Repas Personnel / Repas Famille.
     * Displays NO prices, NO indicative values, NO payments, and NO cash totals.
     * Uses the saved PC-local confirmation date/time directly without extra timezone offsets.
     */
    public function formatFrenchKitchenText(ComplimentaryMeal $meal, ?string $printedAt = null): string
    {
        $meal->loadMissing(['items', 'cashier', 'approvedBy']);

        $typeHeading = $meal->meal_type === ComplimentaryMeal::TYPE_FAMILY
            ? 'REPAS FAMILLE'
            : 'REPAS PERSONNEL';

        $ticketCode = $meal->ticket_number ?: ($meal->meal_type === ComplimentaryMeal::TYPE_FAMILY ? 'FAM-001' : 'PER-001');

        $dateFormatted = $meal->meal_date->format('d/m/Y');
        $timeFormatted = $meal->meal_time;

        $cashierName = mb_strtoupper(trim($meal->cashier?->name ?? $meal->approvedBy?->name ?? 'CAISSIER'));
        $beneficiaryName = mb_strtoupper(trim($meal->beneficiary_name));

        $lines = [
            'SALADAY',
            'BON DE CUISINE',
            $typeHeading,
            $ticketCode,
            '',
            $dateFormatted . ' — ' . $timeFormatted,
            ...($printedAt === null ? [] : ['Imprimé le : ' . $printedAt]),
            'CAISSIER : ' . $cashierName,
            'BÉNÉFICIAIRE : ' . $beneficiaryName,
            '',
        ];

        foreach ($meal->items as $item) {
            $itemLines = $this->recipes->formatKitchenItemLines(
                (int) $item->quantity,
                (string) $item->product_name,
                is_array($item->customizations_json) ? $item->customizations_json : null,
                $item->customization_summary,
                $item->variant_notes
            );
            array_push($lines, ...$itemLines);
        }

        if (! empty($meal->notes)) {
            $lines[] = 'NOTES CUISINE :';
            $lines[] = '  - ' . mb_strtoupper(trim($meal->notes));
            $lines[] = '';
        }

        $lines[] = '------------------------------';
        $lines[] = 'OFFERT';

        return implode("\n", $lines);
    }

    /**
     * Atomic, strictly one-time initial Bon de Cuisine print on confirmation.
     * Prevents duplicate initial prints under concurrent requests, retries, or refreshes.
     *
     * @return array{0: bool, 1: string}
     */
    public function dispatchInitialKitchenPrint(ComplimentaryMeal $meal, ?User $actor = null, ?string $printedAt = null): array
    {
        $claim = DB::transaction(function () use ($meal) {
            $locked = ComplimentaryMeal::whereKey($meal->id)->lockForUpdate()->firstOrFail();

            $alreadyLogged = PrintLog::query()
                ->where('printable_type', 'ComplimentaryMeal')
                ->where('printable_id', $locked->id)
                ->where('ticket_type', 'kitchen')
                ->where('is_duplicate', false)
                ->exists();

            if ($locked->kitchen_print_count > 0 || $alreadyLogged) {
                return null;
            }

            $locked->update([
                'kitchen_print_count' => 1,
                'kitchen_print_status' => 'printing',
                'last_kitchen_printed_at' => now('Africa/Casablanca'),
            ]);

            return $locked;
        });

        if (! $claim) {
            return [false, 'already_printed'];
        }

        return $this->executeAndLogPrint($claim, false, $actor, $printedAt);
    }

    /**
     * Admin-only exceptional reprint of Bon de Cuisine.
     *
     * @return array{0: bool, 1: string}
     */
    public function dispatchReprintKitchenPrint(ComplimentaryMeal $meal, User $admin, ?string $printedAt = null): array
    {
        $meal->increment('kitchen_print_count');
        $meal->update(['last_kitchen_printed_at' => now('Africa/Casablanca')]);

        return $this->executeAndLogPrint($meal, true, $admin, $printedAt);
    }

    /**
     * @return array{0: bool, 1: string}
     */
    private function executeAndLogPrint(ComplimentaryMeal $meal, bool $isDuplicate, ?User $actor, ?string $printedAt): array
    {
        $text = $this->formatFrenchKitchenText($meal, $printedAt);
        $errorMessage = null;

        if (app()->runningUnitTests() || PHP_OS_FAMILY !== 'Windows') {
            $status = 'mock';
            $ok = true;
        } else {
            $scriptPath = storage_path('app/scripts/print_kitchen_text.ps1');
            if (! file_exists($scriptPath)) {
                $status = 'failed';
                $errorMessage = 'kitchen_print_script_missing';
                $ok = false;
            } else {
                $tmpFile = storage_path('app/tmp_kitchen_' . uniqid('', true) . '.txt');
                file_put_contents($tmpFile, $text);

                $psExe = file_exists('C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe')
                    ? 'C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe'
                    : 'powershell';
                $env = [];
                foreach (['SystemRoot', 'WINDIR', 'PATH', 'TEMP', 'TMP', 'ComSpec', 'USERPROFILE', 'APPDATA', 'LOCALAPPDATA'] as $k) {
                    $v = getenv($k);
                    if ($v !== false && $v !== '') {
                        $env[$k] = $v;
                    }
                }
                $env['SystemRoot'] = $env['SystemRoot'] ?? 'C:\\Windows';
                $env['WINDIR'] = $env['WINDIR'] ?? 'C:\\Windows';
                $env['TEMP'] = $env['TEMP'] ?? sys_get_temp_dir();
                $env['TMP'] = $env['TMP'] ?? sys_get_temp_dir();

                $exitCode = 1;
                $outputStr = '';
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
                    ], null, $env);
                    $proc->setTimeout(15);
                    $proc->run();
                    $exitCode = $proc->getExitCode() ?? 1;
                    $outputStr = trim($proc->getErrorOutput() ?: $proc->getOutput());
                } catch (\Throwable $e) {
                    $outputStr = $e->getMessage();
                } finally {
                    if (file_exists($tmpFile)) {
                        @unlink($tmpFile);
                    }
                }

                if ($exitCode !== 0) {
                    $status = 'failed';
                    $errorMessage = mb_substr($outputStr ?: 'kitchen_print_failed', 0, 250);
                    Log::error('Complimentary kitchen print failed', [
                        'meal_id' => $meal->id,
                        'ticket_number' => $meal->ticket_number,
                        'exit_code' => $exitCode,
                        'stderr' => $errorMessage,
                    ]);
                    $ok = false;
                } else {
                    $status = 'dispatched';
                    $ok = true;
                }
            }
        }

        $meal->update(['kitchen_print_status' => $status]);

        PrintLog::create([
            'printable_type' => 'ComplimentaryMeal',
            'printable_id' => $meal->id,
            'ticket_type' => 'kitchen',
            'is_duplicate' => $isDuplicate,
            'user_id' => $actor?->id,
            'cash_session_id' => $meal->cash_session_id,
            'status' => $status,
            'error_message' => $errorMessage,
            'printed_at' => now('Africa/Casablanca'),
        ]);

        return [$ok, $errorMessage ? ($status . ': ' . $errorMessage) : $status];
    }
}
