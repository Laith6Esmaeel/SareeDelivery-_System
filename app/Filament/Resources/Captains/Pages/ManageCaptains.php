<?php

namespace App\Filament\Resources\Captains\Pages;

use App\Filament\Resources\Captains\CaptainResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCaptains extends ManageRecords
{
    protected static string $resource = CaptainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
