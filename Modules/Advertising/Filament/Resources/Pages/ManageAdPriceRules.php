<?php

namespace Modules\Advertising\Filament\Resources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Advertising\Filament\Resources\AdPriceRuleResource;

class ManageAdPriceRules extends ManageRecords
{
    protected static string $resource = AdPriceRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
