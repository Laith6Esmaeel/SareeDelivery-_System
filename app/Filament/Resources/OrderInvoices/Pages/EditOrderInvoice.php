<?php

namespace App\Filament\Resources\OrderInvoices\Pages;

use App\Filament\Resources\OrderInvoices\OrderInvoiceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOrderInvoice extends EditRecord
{
    protected static string $resource = OrderInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
