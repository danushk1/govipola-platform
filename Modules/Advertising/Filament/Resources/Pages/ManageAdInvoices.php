<?php

namespace Modules\Advertising\Filament\Resources\Pages;

use Filament\Resources\Pages\ManageRecords;
use Modules\Advertising\Filament\Resources\AdInvoiceResource;

class ManageAdInvoices extends ManageRecords
{
    protected static string $resource = AdInvoiceResource::class;
}
