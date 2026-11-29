<?php

namespace Modules\Advertising\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Advertising\Filament\Resources\AdAdvertiserResource;

class ManageAdAdvertisers extends ManageRecords
{
    protected static string $resource = AdAdvertiserResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
