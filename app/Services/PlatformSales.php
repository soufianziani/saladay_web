<?php

namespace App\Services;

use App\Models\Order;
use Carbon\CarbonImmutable;

class PlatformSales
{
    public const RATES = ['Canzi' => 15, 'Ohay' => 20, 'Glovo' => 33];

    public static function unitPrice(float $price, ?string $platform): float
    {
        $cents = (int) round($price * 100);
        if ($platform === 'Glovo') {
            $halfCents = $cents * 3;
            return (intdiv($halfCents + 1, 2) - ($halfCents % 200 === 100 ? 50 : 0)) / 100;
        }

        return ($cents + (isset(self::RATES[$platform]) ? 500 : 0)) / 100;
    }

    public static function commission(float $total, ?string $platform): float
    {
        return round($total * (self::RATES[$platform] ?? 0) / 100, 2);
    }

    public static function summarize(iterable $orders): array
    {
        $results = [];
        foreach ($orders as $order) {
            $platform = $order->discount_platform;
            if ($order->payment_method !== Order::PAYMENT_PLATFORM || ! isset(self::RATES[$platform])) {
                continue;
            }
            $row = $results[$platform] ?? ['orders_count' => 0, 'gross' => 0, 'commission' => 0, 'net' => 0];
            $row['orders_count']++;
            $row['gross'] = round($row['gross'] + (float) $order->total, 2);
            $row['commission'] = round($row['commission'] + (float) $order->platform_commission, 2);
            $row['net'] = round($row['gross'] - $row['commission'], 2);
            $results[$platform] = $row;
        }

        return $results;
    }

    public static function monthlyPeriods(CarbonImmutable $month): array
    {
        $start = $month->startOfMonth();
        $middle = $start->addDays(15);
        $end = $start->addMonth();
        $orders = Order::query()->where('status', Order::STATUS_COMPLETED)
            ->where('payment_method', Order::PAYMENT_PLATFORM)
            ->where('created_at', '>=', $start)->where('created_at', '<', $end)
            ->get(['discount_platform', 'payment_method', 'total', 'platform_commission', 'created_at']);
        [$first, $second] = $orders->partition(fn (Order $order) => $order->created_at->lt($middle));

        return [
            ['start' => $start, 'end' => $middle, 'totals' => self::summarize($first)],
            ['start' => $middle, 'end' => $end, 'totals' => self::summarize($second)],
        ];
    }
}
