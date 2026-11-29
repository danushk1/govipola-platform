<?php

namespace Modules\Advertising\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Advertising\Filament\Resources\AdSlotResource;

class ManageAdSlots extends ManageRecords
{
    protected static string $resource = AdSlotResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
