<?php

namespace App\Filament\Resources\OrderInvoices\Pages;

use App\Filament\Resources\OrderInvoices\OrderInvoiceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOrderInvoice extends CreateRecord
{
    protected static string $resource = OrderInvoiceResource::class;
}
