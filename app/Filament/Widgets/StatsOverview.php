<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use App\Models\OrderItem;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        // Get completed orders with their items
        $completedOrders = Order::where('status', 'complete')
            ->with(['orderItems.product'])
            ->get();

        // Calculate total sales (revenue)
        $totalSales = $completedOrders->sum('total');

        // Calculate total earnings (profit)
        $totalEarnings = $completedOrders->sum(function ($order) {
            return $order->orderItems->sum(function ($item) {
                return ($item->product->earn ?? 0) * $item->quantity;
            });
        });

        // Calculate profit percentage
        $profitPercentage = $totalSales > 0 ? ($totalEarnings / $totalSales) * 100 : 0;

        $totalProducts = Product::count();
        $pendingOrders = Order::where('status', 'pending')->count();
        $completedOrders = Order::where('status', 'complete')->count();
        $cancelledOrders = Order::where('status', 'cancel')->count();

        return [
            Stat::make(__('pos.filament.total_sales'), number_format($totalSales, 2) . ' MAD')
                ->description(__('pos.filament.total_sales_desc'))
                ->color('primary'),

            Stat::make(__('pos.filament.total_earnings'), number_format($totalEarnings, 2) . ' MAD')
                ->description(__('pos.filament.profit_margin', ['pct' => number_format($profitPercentage, 1)]))
                ->color('success'),

            Stat::make(__('pos.filament.total_products'), $totalProducts)
                ->description(__('pos.filament.available_products'))
                ->color('info'),

            Stat::make(__('pos.filament.orders_status'), '')
                ->description(
                    __('pos.statuses.pending') . ": $pendingOrders | " .
                    __('pos.statuses.complete') . ": $completedOrders | " .
                    __('pos.statuses.cancel') . ": $cancelledOrders"
                )
                ->color('warning'),
        ];
    }
}