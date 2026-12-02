<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CashSession;
use App\Models\ComplimentaryMeal;
use App\Models\Order;

class ZReportService
{
    /**
     * Build the sales report and an optional, separate complimentary-meal report.
     *
     * @return array<string, mixed>
     */
    public function buildEndOfServiceReports(CashSession $session): array
    {
        $session->loadMissing('cashRegister');
        $registerName = $session->cashRegister?->name ?? 'Caisse non attribuée';
        $events = AuditLog::where('cash_session_id', $session->id)
            ->whereIn('action', ['cash_session.opened', 'cash_session.closed'])
            ->orderBy('id')->get(['action', 'metadata'])->keyBy('action');
        $openedAt = $events->get('cash_session.opened')?->metadata['pc_time']
            ?? ($session->opened_at ?? $session->created_at)->format('d/m/Y H:i:s');
        $closedAt = $events->get('cash_session.closed')?->metadata['pc_time']
            ?? $session->closed_at?->format('d/m/Y H:i:s');

        $orders = Order::with('orderItems.product.category')
            ->where('cash_session_id', $session->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->orderBy('id')
            ->get();

        $ordersCount = $orders->count();
        $directOrders = $orders->where('payment_method', '!=', Order::PAYMENT_PLATFORM);
        $salesTotal = round((float) $directOrders->sum('total'), 2);
        $discountsTotal = round((float) $directOrders->sum('discount'), 2);
        $platforms = PlatformSales::summarize($orders);
        $cashOrders = $orders->where('payment_method', Order::PAYMENT_CASH);
        $cardOrders = $orders->where('payment_method', Order::PAYMENT_CARD);
        $cardCount = $cardOrders->count();
        $cashTotal = round((float) $cashOrders->sum('total'), 2);
        $cardTotal = round((float) $cardOrders->sum('total'), 2);
        $cardVariance = $session->cardVariance();
        $formatMoney = fn (float $amount) => number_format($amount, 2, ',', ' ') . ' DH';
        $productsSold = $orders->flatMap->orderItems
            ->groupBy('product_id')
            ->map(function ($items): array {
                $item = $items->first();
                $product = $item->product;
                $category = $product?->category?->name;
                $name = $product?->affichage_name ?: ($product?->name ?? 'Produit #' . $item->product_id);
                if ($category && ! str_starts_with(mb_strtolower($name), mb_strtolower($category))) {
                    $name = $category . ' ' . $name;
                }

                return [
                    'name' => $name,
                    'quantity' => (int) $items->sum('quantity'),
                ];
            })->sortBy('name')->values();

        $salesReportText = implode("\n", [
            'SALADAY',
            'FIN DE CAISSE — CUSTOMER SALES',
            'Caisse : ' . $registerName,
            'Session #' . $session->id,
            'Date : ' . $openedAt,
            'Imprimé le : ' . ($closedAt ?? '—'),
            '---------------------------',
            "Commandes payées : {$ordersCount}",
            ...$productsSold->map(fn (array $product) => "{$product['quantity']} x {$product['name']}")->all(),
            'Total produits vendus : ' . $productsSold->sum('quantity'),
            '---------------------------',
            'Espèces : ' . $formatMoney($cashTotal),
            "Carte bancaire : {$cardCount} " . ($cardCount > 1 ? 'paiements' : 'paiement') . ' — ' . $formatMoney($cardTotal),
            '---------------------------',
            'Total ventes en caisse : ' . $formatMoney($salesTotal),
            'Remises : ' . number_format($discountsTotal, 2, ',', ' ') . ' DH',
            'Fond initial : ' . number_format((float) $session->opening_float, 2, ',', ' ') . ' DH',
            'Espèces attendues : ' . $formatMoney((float) $session->closing_cash_expected),
            'Espèces comptées : ' . $formatMoney((float) $session->closing_cash_counted),
            'Écart espèces : ' . $formatMoney((float) $session->closing_variance),
            'Carte attendue : ' . $formatMoney((float) ($session->closing_card_total ?? $cardTotal)),
            'Carte comptée : ' . ($cardVariance === null ? 'Non vérifiée' : $formatMoney((float) $session->closing_card_counted)),
            ...($cardVariance === null ? [] : [
                'Écart carte : ' . $formatMoney($cardVariance),
                'Total compté : ' . $formatMoney((float) $session->closing_cash_counted + (float) $session->closing_card_counted),
            ]),
            ...($platforms === [] ? [] : ['---------------------------', 'PLATEFORMES — HORS CAISSE']),
            ...collect($platforms)->map(fn (array $amounts, string $platform) => strtoupper($platform) . ' : '
                . $amounts['orders_count'] . ' commande(s) — Net ' . $formatMoney($amounts['net']))->values()->all(),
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
            'Session #' . $session->id,
            'Date : ' . $openedAt,
            'Imprimé le : ' . ($closedAt ?? '—'),
            '---------------------------',
        ];
        $mealSummaries = [];
        foreach ([
            ['Repas Personnel', $personnelMeals, $pValue],
            ['Repas Famille', $familyMeals, $fValue],
        ] as [$label, $group, $value]) {
            if ($group->isEmpty()) {
                continue;
            }

            $mealLines[] = mb_strtoupper($label);
            foreach ($group as $meal) {
                $items = $meal->items->map(fn ($item) => "{$item->quantity}x {$item->product_name}")->implode(', ');
                $mealLines[] = "{$meal->ticket_number} | {$meal->beneficiary_name} | {$items} | " . $formatMoney((float) $meal->indicative_total);
            }
            $mealLines[] = '';
            $mealSummaries[] = $label . ' : ' . $group->count() . ' (' . $formatMoney($value) . ')';
        }
        array_push($mealLines, '---------------------------', ...$mealSummaries);
        array_push($mealLines, "Total repas offerts : {$totalCount}", 'Valeur indicative totale : ' . $formatMoney($totalValue), 'MONTANT ENCAISSÉ: 0 DH', 'HORS CAISSE');

        return [
            'customer_sales_report' => [
                'orders_count' => $ordersCount,
                'products_sold' => $productsSold->all(),
                'sales_total' => $salesTotal,
                'payments' => [
                    Order::PAYMENT_CASH => ['orders_count' => $cashOrders->count(), 'total' => $cashTotal],
                    Order::PAYMENT_CARD => ['orders_count' => $cardCount, 'total' => $cardTotal],
                ],
                'discounts_total' => $discountsTotal,
                'platforms' => $platforms,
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
                'text' => $totalCount > 0 ? implode("\n", $mealLines) : null,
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
