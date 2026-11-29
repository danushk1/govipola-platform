<?php

namespace Modules\Advertising\Filament\Resources;

use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Advertising\Filament\Resources\Pages\ManageAdInvoices;
use Modules\Advertising\Models\AdInvoice;
use Modules\Advertising\Support\AdFeature;

class AdInvoiceResource extends Resource
{
    protected static ?string $model = AdInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 5;

    public static function getNavigationLabel(): string
    {
        return 'Ad Invoices';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Advertising';
    }

    public static function canViewAny(): bool
    {
        return AdFeature::isEnabled() && (
            AdFeature::userHasPermission(auth()->user(), 'ads.manage')
            || AdFeature::userHasPermission(auth()->user(), 'ads.finance')
        );
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('invoice_number')->disabled(),
            TextInput::make('status')->disabled(),
            TextInput::make('subtotal_rs')->disabled(),
            TextInput::make('discount_rs')->disabled(),
            TextInput::make('vat_rs')->disabled(),
            TextInput::make('total_rs')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('invoice_number')->searchable()->sortable(),
                TextColumn::make('advertiser.business_name')->label('Advertiser')->searchable(),
                TextColumn::make('campaign.category')->label('Category'),
                TextColumn::make('total_rs')->money('LKR')->label('Total'),
                TextColumn::make('status')->badge(),
                TextColumn::make('issued_at')->dateTime('Y-m-d H:i'),
                TextColumn::make('paid_at')->dateTime('Y-m-d H:i'),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAdInvoices::route('/'),
        ];
    }
}
