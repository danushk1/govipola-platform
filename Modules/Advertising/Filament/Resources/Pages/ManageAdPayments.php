<?php

namespace Modules\Advertising\Filament\Resources\Pages;

use Filament\Resources\Pages\ManageRecords;
use Modules\Advertising\Filament\Resources\AdPaymentResource;

class ManageAdPayments extends ManageRecords
{
    protected static string $resource = AdPaymentResource::class;
}
