<?php

namespace Modules\Advertising\Filament\Resources;

use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Advertising\Filament\Resources\Pages\ManageAdPolicies;
use Modules\Advertising\Models\AdPolicy;
use Modules\Advertising\Support\AdFeature;

class AdPolicyResource extends Resource
{
    protected static ?string $model = AdPolicy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 7;

    public static function getNavigationLabel(): string
    {
        return 'Ad Policies';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Advertising';
    }

    public static function canViewAny(): bool
    {
        return AdFeature::isEnabled() && AdFeature::userHasPermission(auth()->user(), 'ads.manage');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('slug')->default('default')->required()->maxLength(60),
            TextInput::make('version')->required()->maxLength(24),
            TextInput::make('title_si')->required()->maxLength(200),
            TextInput::make('title_en')->required()->maxLength(200),
            TextInput::make('title_ta')->required()->maxLength(200),
            Textarea::make('terms_body_si')->rows(3)->required(),
            Textarea::make('terms_body_en')->rows(3)->required(),
            Textarea::make('terms_body_ta')->rows(3)->required(),
            TagsInput::make('prohibited_categories')->placeholder('Add prohibited category'),
            TagsInput::make('domain_blocklist')->placeholder('Add blocked domain'),
            TextInput::make('max_active_ads_per_advertiser')->numeric()->default(5)->required(),
            TextInput::make('default_frequency_cap_per_session')->numeric()->default(3)->required(),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version')->badge(),
                TextColumn::make('default_frequency_cap_per_session')->label('Freq Cap'),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('updated_at')->dateTime('Y-m-d H:i'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAdPolicies::route('/'),
        ];
    }
}
