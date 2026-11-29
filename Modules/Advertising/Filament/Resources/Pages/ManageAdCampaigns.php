<?php

namespace Modules\Advertising\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Advertising\Filament\Resources\AdCampaignResource;

class ManageAdCampaigns extends ManageRecords
{
    protected static string $resource = AdCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
