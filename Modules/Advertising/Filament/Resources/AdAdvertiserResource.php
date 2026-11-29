<?php

namespace Modules\Advertising\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Advertising\Filament\Resources\Pages\ManageAdAdvertisers;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Support\AdFeature;

class AdAdvertiserResource extends Resource
{
    protected static ?string $model = AdAdvertiser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return 'Advertisers';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Advertising';
    }

    public static function canViewAny(): bool
    {
        return AdFeature::isEnabled() && (
            AdFeature::userHasPermission(auth()->user(), 'ads.manage')
            || AdFeature::userHasPermission(auth()->user(), 'ads.moderate')
        );
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('business_name')->required()->maxLength(160),
            TextInput::make('contact_name')->required()->maxLength(120),
            TextInput::make('contact_phone')->required()->maxLength(20),
            TextInput::make('contact_email')->email()->maxLength(160),
            TextInput::make('br_number')->maxLength(64),
            TextInput::make('address')->maxLength(255),
            Select::make('status')->options([
                'active' => 'Active',
                'suspended' => 'Suspended',
            ])->default('active')->required(),
            TextInput::make('custom_discount_pct')->numeric()->nullable()->label('Custom Discount %'),
            TextInput::make('custom_price_override_rs')->numeric()->nullable()->label('Custom Flat Price Rs.'),
            TextInput::make('free_trial_days')->numeric()->default(0)->label('Free Trial Days'),
            Select::make('payment_method_override')->options([
                'both' => 'Both (PayHere + Bank Transfer)',
                'payhere' => 'PayHere Only',
                'bank_transfer' => 'Bank Transfer Only',
            ])->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('business_name')->searchable()->sortable(),
                TextColumn::make('contact_name')->searchable(),
                TextColumn::make('contact_phone')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('custom_discount_pct')->label('Disc %'),
                TextColumn::make('free_trial_days')->label('Trial Days'),
                TextColumn::make('payment_method_override')->label('Pay Override'),
            ])
            ->recordActions([
                Action::make('toggleSuspend')
                    ->label(fn (AdAdvertiser $record): string => $record->status === 'active' ? 'Suspend' : 'Activate')
                    ->color(fn (AdAdvertiser $record): string => $record->status === 'active' ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (AdAdvertiser $record): void {
                        $record->status = $record->status === 'active' ? 'suspended' : 'active';
                        $record->save();
                        Notification::make()->title('Advertiser status updated to ' . $record->status)->success()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAdAdvertisers::route('/'),
        ];
    }
}
