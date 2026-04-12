<?php

namespace App\Filament\Resources\OrderStockResource\Pages;

use App\Filament\Resources\OrderStockResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateOrderStock extends CreateRecord
{
    protected static string $resource = OrderStockResource::class;
}
