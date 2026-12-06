<?php

namespace App\Filament\Resources\OrderInvoices\Pages;

use App\Filament\Resources\OrderInvoices\OrderInvoiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOrderInvoices extends ListRecords
{
    protected static string $resource = OrderInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
