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

    public ?string $stockDateFrom = null;
    public ?string $stockDateTo = null;
    public ?string $revenueDateFrom = null;
    public ?string $revenueDateTo = null;

    public float $totalRevenue = 0;
    public float $totalStockCost = 0;
    public float $profit = 0;
    public bool $hasCalculated = false;

    public function mount(): void
    {
        $this->form->fill([
            'stockDateFrom' => now()->startOfMonth()->format('Y-m-d'),
            'stockDateTo' => now()->endOfMonth()->format('Y-m-d'),
            'revenueDateFrom' => now()->startOfMonth()->format('Y-m-d'),
            'revenueDateTo' => now()->endOfMonth()->format('Y-m-d'),
        ]);
        $this->calculate();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                \Filament\Forms\Components\Section::make('Stock Purchases Date Range')
                    ->schema([
                        DatePicker::make('stockDateFrom')->required()->label('Stock From Date'),
                        DatePicker::make('stockDateTo')->required()->label('Stock To Date'),
                    ])->columns(2),
                \Filament\Forms\Components\Section::make('Customer Orders (Revenue) Date Range')
                    ->schema([
                        DatePicker::make('revenueDateFrom')->required()->label('Revenue From Date'),
                        DatePicker::make('revenueDateTo')->required()->label('Revenue To Date'),
                    ])->columns(2),
            ]);
    }

    public function calculate()
    {
        $data = $this->form->getState();

        // Safe fallback in case date is empty
        if (!isset($data['stockDateFrom']) || !isset($data['revenueDateFrom'])) {
            return;
        }

        $stockFrom = $data['stockDateFrom'] . ' 00:00:00';
        $stockTo = $data['stockDateTo'] . ' 23:59:59';
        
        $revenueFrom = $data['revenueDateFrom'] . ' 00:00:00';
        $revenueTo = $data['revenueDateTo'] . ' 23:59:59';

        $this->totalRevenue = Order::whereBetween('created_at', [$revenueFrom, $revenueTo])->sum('total');
        $this->totalStockCost = OrderStock::whereBetween('created_at', [$stockFrom, $stockTo])->sum('total');
        
        $this->profit = $this->totalRevenue - $this->totalStockCost;
        $this->hasCalculated = true;
    }
}

