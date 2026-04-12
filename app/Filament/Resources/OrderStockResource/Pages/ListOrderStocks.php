<?php

namespace App\Filament\Resources\OrderStockResource\Pages;

use App\Filament\Resources\OrderStockResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOrderStocks extends ListRecords
{
    protected static string $resource = OrderStockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->url('/stock-order'),
        ];
    }
}
