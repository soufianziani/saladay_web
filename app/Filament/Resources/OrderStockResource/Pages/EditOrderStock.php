<?php

namespace App\Filament\Resources\OrderStockResource\Pages;

use App\Filament\Resources\OrderStockResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOrderStock extends EditRecord
{
    protected static string $resource = OrderStockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
