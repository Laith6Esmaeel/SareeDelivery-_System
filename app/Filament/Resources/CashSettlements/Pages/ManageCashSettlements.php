<?php

namespace App\Filament\Resources\CashSettlements\Pages;

use App\Filament\Resources\CashSettlements\CashSettlementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCashSettlements extends ManageRecords
{
    protected static string $resource = CashSettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
