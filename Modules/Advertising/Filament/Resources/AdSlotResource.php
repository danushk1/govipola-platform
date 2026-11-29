<?php

namespace Modules\Advertising\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Advertising\Filament\Resources\Pages\ManageAdSlots;
use Modules\Advertising\Models\AdSlot;
use Modules\Advertising\Services\AdServer;
use Modules\Advertising\Support\AdFeature;

class AdSlotResource extends Resource
{
    protected static ?string $model = AdSlot::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return 'Ad Slots';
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
            TextInput::make('key')->required()->maxLength(80)->unique(ignoreRecord: true),
            Select::make('format')->options([
                'top_banner' => 'Top Banner',
                'side_card' => 'Side Card',
                'native_feed_card' => 'Native Feed Card',
                'sticky_bottom_bar' => 'Sticky Bottom Bar',
                'corner_popup' => 'Corner Popup',
                'sponsor_line' => 'Sponsor Line',
            ])->required(),
            TextInput::make('label_si')->required()->maxLength(120),
            TextInput::make('label_en')->required()->maxLength(120),
            TextInput::make('label_ta')->required()->maxLength(120),
            TextInput::make('width')->numeric()->required()->default(728),
            TextInput::make('height')->numeric()->required()->default(90),
            TextInput::make('max_concurrent_ads')->numeric()->required()->default(3),
            Select::make('rotation_mode')->options([
                'weighted_fair' => 'Weighted Fair',
                'even' => 'Even',
            ])->default('weighted_fair')->required(),
            TextInput::make('price_day_rs')->numeric()->required()->prefix('Rs.'),
            TextInput::make('price_week_rs')->numeric()->required()->prefix('Rs.'),
            TextInput::make('price_month_rs')->numeric()->required()->prefix('Rs.'),
            TextInput::make('min_days')->numeric()->required()->default(1),
            TextInput::make('max_days')->numeric()->required()->default(90),
            Select::make('page_types')->multiple()->options([
                'home_feed' => 'Home Feed',
                'crop_page' => 'Crop Page',
                'shop_page' => 'Shop Page',
                'listing_sidebar' => 'Listing Sidebar',
                'digest_sponsor' => 'Digest Sponsor Line',
            ])->required(),
            Select::make('device')->options([
                'both' => 'Mobile & Desktop',
                'mobile' => 'Mobile Only',
                'desktop' => 'Desktop Only',
            ])->default('both')->required(),
            TextInput::make('feed_interval_n')->numeric()->nullable()->label('Feed Interval (N)'),
            Toggle::make('is_enabled')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->searchable()->sortable(),
                TextColumn::make('label_en')->label('Label')->searchable(),
                TextColumn::make('format')->badge(),
                TextColumn::make('price_day_rs')->money('LKR')->label('Day'),
                TextColumn::make('price_week_rs')->money('LKR')->label('Week'),
                TextColumn::make('price_month_rs')->money('LKR')->label('Month'),
                TextColumn::make('device')->badge(),
                IconColumn::make('is_enabled')->boolean()->label('Active'),
            ])
            ->recordActions([
                EditAction::make()->after(fn () => app(AdServer::class)->flushSlotCaches()),
                DeleteAction::make()->after(fn () => app(AdServer::class)->flushSlotCaches()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAdSlots::route('/'),
        ];
    }
}
