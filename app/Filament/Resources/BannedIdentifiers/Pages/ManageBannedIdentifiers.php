<?php

namespace App\Filament\Resources\BannedIdentifiers\Pages;

use App\Filament\Resources\BannedIdentifiers\BannedIdentifierResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBannedIdentifiers extends ManageRecords
{
    protected static string $resource = BannedIdentifierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
