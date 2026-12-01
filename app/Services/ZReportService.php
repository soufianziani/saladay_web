<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\ComplimentaryMeal;
use App\Models\Order;
use Carbon\Carbon;

class ZReportService
{
    /**
     * Build TWO physically separate End-of-Service reports for a closed CashSession:
     * 1. FIN DE CAISSE — CUSTOMER SALES
     * 2. FIN DE SERVICE — REPAS OFFERTS
     *
     * @return array<string, mixed>
     */
    public function buildEndOfServiceReports(CashSession $session): array
    {
        $session->loadMissing(['user', 'cashRegister']);
        $cashierName = $session->user?->name ?? 'Caissier';
        $registerName = $session->cashRegister?->name ?? 'Caisse non attribuée';
        $openedAt = Carbon::parse($session->opened_at ?? $session->created_at ?? now());
        $closedAt = Carbon::parse($session->closed_at ?? now());

        $orders = Order::where('cash_session_id', $session->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->get();

        $ordersCount = $orders->count();
        $salesTotal = round((float) $orders->sum('total'), 2);
        $discountsTotal = round((float) $orders->sum('discount'), 2);

        $salesReportText = implode("\n", [
            'SALADAY',
            'FIN DE CAISSE — CUSTOMER SALES',
            'Caisse : ' . $registerName,
            'Caissier : ' . $cashierName,
            'Session #' . $session->id,
            'Ouverture : ' . $openedAt->format('d/m/Y H:i'),
            'Clôture : ' . $closedAt->format('d/m/Y H:i'),
            '---------------------------',
            "Commandes payées : {$ordersCount}",
            'Total ventes : ' . number_format($salesTotal, 2, ',', ' ') . ' DH',
            'Remises : ' . number_format($discountsTotal, 2, ',', ' ') . ' DH',
            'Fond initial : ' . number_format((float) $session->opening_float, 2, ',', ' ') . ' DH',
            'Théorique caisse : ' . number_format((float) $session->closing_cash_expected, 2, ',', ' ') . ' DH',
            'Comptage caisse : ' . number_format((float) $session->closing_cash_counted, 2, ',', ' ') . ' DH',
            'Écart : ' . number_format((float) $session->closing_variance, 2, ',', ' ') . ' DH',
        ]);

        // Report 2: Complimentary meals in this session (strictly separate, zero cash impact)
        $meals = ComplimentaryMeal::with('items')
            ->where('cash_session_id', $session->id)
            ->where('status', ComplimentaryMeal::STATUS_APPROVED)
            ->orderBy('id')
            ->get();

        $personnelMeals = $meals->where('meal_type', ComplimentaryMeal::TYPE_PERSONNEL);
        $familyMeals = $meals->where('meal_type', ComplimentaryMeal::TYPE_FAMILY);

        $pCount = $personnelMeals->count();
        $pValue = round((float) $personnelMeals->sum('indicative_total'), 2);
        $fCount = $familyMeals->count();
        $fValue = round((float) $familyMeals->sum('indicative_total'), 2);
        $totalCount = $pCount + $fCount;
        $totalValue = round($pValue + $fValue, 2);

        $mealLines = [
            'SALADAY',
            'FIN DE SERVICE — REPAS OFFERTS',
            'Caisse : ' . $registerName,
            'Caissier : ' . $cashierName,
            'Session #' . $session->id,
            'Date : ' . $closedAt->format('d/m/Y H:i'),
            '---------------------------',
            'REPAS PERSONNEL',
        ];
        foreach ($personnelMeals as $m) {
            $itemsTxt = $m->items->map(fn ($i) => "{$i->quantity}x {$i->product_name}")->implode(', ');
            $mealLines[] = "{$m->ticket_number} | {$m->beneficiary_name} | {$itemsTxt} | " . number_format((float) $m->indicative_total, 2, ',', ' ') . ' DH';
        }
        $mealLines[] = '';
        $mealLines[] = 'REPAS FAMILLE';
        foreach ($familyMeals as $m) {
            $itemsTxt = $m->items->map(fn ($i) => "{$i->quantity}x {$i->product_name}")->implode(', ');
            $mealLines[] = "{$m->ticket_number} | {$m->beneficiary_name} | {$itemsTxt} | " . number_format((float) $m->indicative_total, 2, ',', ' ') . ' DH';
        }
        $mealLines[] = '---------------------------';
        $mealLines[] = "Repas Personnel : {$pCount} (" . number_format($pValue, 2, ',', ' ') . ' DH)';
        $mealLines[] = "Repas Famille : {$fCount} (" . number_format($fValue, 2, ',', ' ') . ' DH)';
        $mealLines[] = "Total repas offerts : {$totalCount}";
        $mealLines[] = 'Valeur indicative totale : ' . number_format($totalValue, 2, ',', ' ') . ' DH';
        $mealLines[] = 'MONTANT ENCAISSÉ: 0 DH';
        $mealLines[] = 'HORS CAISSE';

        return [
            'customer_sales_report' => [
                'orders_count' => $ordersCount,
                'sales_total' => $salesTotal,
                'discounts_total' => $discountsTotal,
                'text' => $salesReportText,
            ],
            'complimentary_meals_report' => [
                'personnel_count' => $pCount,
                'personnel_indicative_value' => $pValue,
                'family_count' => $fCount,
                'family_indicative_value' => $fValue,
                'total_count' => $totalCount,
                'total_indicative_value' => $totalValue,
                'collected_amount' => 0.00,
                'text' => implode("\n", $mealLines),
            ],
        ];
    }
    /**
     * Build a Z-report summary for a date (and optional cashier/session),
     * keeping paid sales totals 100% isolated from complimentary meal indicative values.
     *
     * @return array<string, mixed>
     */
    public function buildReport(string $date, ?int $cashierUserId = null, ?int $cashSessionId = null): array
    {
        // 1. Paid sales totals (strictly from completed orders, untouched)
        $ordersQuery = Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereDate('created_at', $date);

        if ($cashierUserId !== null) {
            $ordersQuery->where('user_id', $cashierUserId);
        }

        $ordersCount = (clone $ordersQuery)->count();
        $grossSales = round((float) (clone $ordersQuery)->sum('total'), 2);
        $totalDiscounts = round((float) (clone $ordersQuery)->sum('discount'), 2);

        // 2. Complimentary meals section (strictly informational / hors caisse)
        $mealsQuery = ComplimentaryMeal::query()
            ->where('status', ComplimentaryMeal::STATUS_APPROVED)
            ->whereDate('meal_date', $date);

        if ($cashSessionId !== null) {
            $mealsQuery->where('cash_session_id', $cashSessionId);
        } elseif ($cashierUserId !== null) {
            $mealsQuery->where('cashier_user_id', $cashierUserId);
        }

        $personnelQuery = (clone $mealsQuery)->where('meal_type', ComplimentaryMeal::TYPE_PERSONNEL);
        $familyQuery = (clone $mealsQuery)->where('meal_type', ComplimentaryMeal::TYPE_FAMILY);

        $personnelCount = $personnelQuery->count();
        $personnelValue = round((float) $personnelQuery->sum('indicative_total'), 2);

        $familyCount = $familyQuery->count();
        $familyValue = round((float) $familyQuery->sum('indicative_total'), 2);

        $combinedCount = $personnelCount + $familyCount;
        $combinedValue = round($personnelValue + $familyValue, 2);

        $frenchSection = $this->formatFrenchSection(
            $personnelCount,
            $personnelValue,
            $familyCount,
            $familyValue,
            $combinedCount,
            $combinedValue
        );

        return [
            'date' => $date,
            'cashier_user_id' => $cashierUserId,
            'cash_session_id' => $cashSessionId,
            'financial' => [
                'orders_count' => $ordersCount,
                'sales_total' => $grossSales,
                'discounts_total' => $totalDiscounts,
            ],
            'complimentary_meals' => [
                'personnel_count' => $personnelCount,
                'personnel_indicative_value' => $personnelValue,
                'family_count' => $familyCount,
                'family_indicative_value' => $familyValue,
                'total_count' => $combinedCount,
                'total_indicative_value' => $combinedValue,
                'collected_amount' => 0.00,
                'revenue_impact' => 0.00,
                'cash_impact' => 0.00,
            ],
            'french_z_section_text' => $frenchSection,
        ];
    }

    private function formatFrenchSection(
        int $personnelCount,
        float $personnelValue,
        int $familyCount,
        float $familyValue,
        int $combinedCount,
        float $combinedValue
    ): string {
        $pVal = number_format($personnelValue, 2, ',', ' ');
        $fVal = number_format($familyValue, 2, ',', ' ');
        $cVal = number_format($combinedValue, 2, ',', ' ');

        return implode("\n", [
            'REPAS OFFERTS — HORS CAISSE',
            '',
            'REPAS PERSONNEL',
            "Nombre : {$personnelCount}",
            "Valeur indicative : {$pVal} DH",
            '',
            'REPAS FAMILLE',
            "Nombre : {$familyCount}",
            "Valeur indicative : {$fVal} DH",
            '',
            '---------------------------',
            "Total repas offerts : {$combinedCount}",
            "Valeur totale : {$cVal} DH",
            '',
            'Montant encaissé : 0,00 DH',
            '',
            'GRATUIT / OFFERT',
        ]);
    }
}
