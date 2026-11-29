<?php

namespace Modules\Advertising\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Advertising\Filament\Resources\Pages\ManageAdPriceRules;
use Modules\Advertising\Models\AdPriceRule;
use Modules\Advertising\Support\AdFeature;

class AdPriceRuleResource extends Resource
{
    protected static ?string $model = AdPriceRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return 'Price Rules & Discounts';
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
            TextInput::make('name')->required()->maxLength(120),
            Select::make('rule_type')->options([
                'duration_discount' => 'Duration Discount',
                'target_multiplier' => 'Targeting Multiplier',
                'category_surcharge' => 'Category Surcharge',
            ])->required(),
            Select::make('dimension')->options([
                'district' => 'District',
                'crop' => 'Crop',
                'user_role' => 'User Role',
                'language' => 'Language',
            ])->nullable(),
            TextInput::make('min_days')->numeric()->nullable(),
            TextInput::make('discount_pct')->numeric()->default(0)->label('Discount (%)'),
            TextInput::make('multiplier')->numeric()->default(1.000)->label('Multiplier'),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('rule_type')->badge(),
                TextColumn::make('dimension'),
                TextColumn::make('min_days')->label('Min Days'),
                TextColumn::make('discount_pct')->label('Discount %'),
                TextColumn::make('multiplier')->label('Multiplier'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAdPriceRules::route('/'),
        ];
    }
}
