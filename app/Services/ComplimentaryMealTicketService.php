<?php

namespace App\Services;

use App\Models\ComplimentaryMeal;
use App\Models\PrintLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ComplimentaryMealTicketService
{
    /**
     * French-only BON DE CUISINE for Repas Personnel / Repas Famille.
     * Displays NO prices, NO indicative values, NO payments, and NO cash totals.
     * Uses the saved PC-local confirmation date/time directly without extra timezone offsets.
     */
    public function formatFrenchKitchenText(ComplimentaryMeal $meal): string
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
            '',
            'BON DE CUISINE',
            '',
            $typeHeading,
            '',
            $ticketCode,
            '',
            'DATE : ' . $dateFormatted,
            'HEURE : ' . $timeFormatted,
            '',
            'CAISSIER : ' . $cashierName,
            'BÉNÉFICIAIRE : ' . $beneficiaryName,
            '',
            '--------------------------',
        ];

        foreach ($meal->items as $item) {
            $itemName = mb_strtoupper(trim($item->product_name));
            $lines[] = "{$item->quantity} x {$itemName}";
            if (! empty($item->variant_notes)) {
                $lines[] = '   (' . trim($item->variant_notes) . ')';
            }
        }

        if (! empty($meal->notes)) {
            $lines[] = '';
            $lines[] = 'NOTE : ' . trim($meal->notes);
        }

        $lines[] = '--------------------------';
        $lines[] = '';
        $lines[] = 'OFFERT';

        return implode("\n", $lines);
    }

    /**
     * Atomic, strictly one-time initial Bon de Cuisine print on confirmation.
     * Prevents duplicate initial prints under concurrent requests, retries, or refreshes.
     *
     * @return array{0: bool, 1: string}
     */
    public function dispatchInitialKitchenPrint(ComplimentaryMeal $meal, ?User $actor = null): array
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

        return $this->executeAndLogPrint($claim, false, $actor);
    }

    /**
     * Admin-only exceptional reprint of Bon de Cuisine.
     *
     * @return array{0: bool, 1: string}
     */
    public function dispatchReprintKitchenPrint(ComplimentaryMeal $meal, User $admin): array
    {
        $meal->increment('kitchen_print_count');
        $meal->update(['last_kitchen_printed_at' => now('Africa/Casablanca')]);

        return $this->executeAndLogPrint($meal, true, $admin);
    }

    /**
     * @return array{0: bool, 1: string}
     */
    private function executeAndLogPrint(ComplimentaryMeal $meal, bool $isDuplicate, ?User $actor = null): array
    {
        $text = $this->formatFrenchKitchenText($meal);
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
                $tmpFile = storage_path('app/tmp_kitchen_' . uniqid() . '.txt');
                file_put_contents($tmpFile, $text);

                $cmd = sprintf(
                    'powershell -NoProfile -ExecutionPolicy Bypass -File %s -TextPath %s 2>&1',
                    escapeshellarg($scriptPath),
                    escapeshellarg($tmpFile)
                );
                exec($cmd, $output, $exitCode);

                if (file_exists($tmpFile)) {
                    @unlink($tmpFile);
                }

                if ($exitCode !== 0) {
                    $status = 'failed';
                    $errorMessage = mb_substr(implode("\n", $output), 0, 250);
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
