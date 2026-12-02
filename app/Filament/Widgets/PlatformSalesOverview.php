<?php

namespace App\Filament\Widgets;

use App\Services\PlatformSales;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;

class PlatformSalesOverview extends Widget
{
    protected static string $view = 'filament.widgets.platform-sales-overview';
    protected static ?int $sort = 3;
    protected int|string|array $columnSpan = 'full';

    public string $month = '';

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    public function periods(): array
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $this->month) ? $this->month : now()->format('Y-m');

        return PlatformSales::monthlyPeriods(CarbonImmutable::parse($month . '-01'));
    }
}
