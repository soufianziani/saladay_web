<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Form;
use Filament\Forms\Components\DatePicker;
use App\Models\Order;
use App\Models\OrderStock;

class StockComparison extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static string $view = 'filament.pages.stock-comparison';

    protected static ?string $navigationGroup = 'Financial Reports';

    public ?string $dateFrom = null;
    public ?string $dateTo = null;

    public float $totalRevenue = 0;
    public float $totalStockCost = 0;
    public float $profit = 0;
    public bool $hasCalculated = false;

    public function mount(): void
    {
        $this->form->fill([
            'dateFrom' => now()->startOfMonth()->format('Y-m-d'),
            'dateTo' => now()->endOfMonth()->format('Y-m-d'),
        ]);
        $this->calculate();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                DatePicker::make('dateFrom')->required()->label('From Date'),
                DatePicker::make('dateTo')->required()->label('To Date'),
            ])->columns(2);
    }

    public function calculate()
    {
        $data = $this->form->getState();

        // Safe fallback in case date is empty
        if (!isset($data['dateFrom']) || !isset($data['dateTo'])) {
            return;
        }

        $from = $data['dateFrom'] . ' 00:00:00';
        $to = $data['dateTo'] . ' 23:59:59';

        $this->totalRevenue = Order::whereBetween('created_at', [$from, $to])->sum('total');
        // also account for discount? order total is already the calculated total in DB
        $this->totalStockCost = OrderStock::whereBetween('created_at', [$from, $to])->sum('total');
        $this->profit = $this->totalRevenue - $this->totalStockCost;
        $this->hasCalculated = true;
    }
}
