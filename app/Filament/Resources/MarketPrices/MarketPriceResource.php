<?php

namespace App\Filament\Resources\MarketPrices;

use App\Filament\Resources\MarketPrices\Pages\ManageMarketPrices;
use App\Models\MarketPrice;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MarketPriceResource extends Resource
{
    protected static ?string $model = MarketPrice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public static function getNavigationGroup(): ?string
    {
        return 'Marketplace Management';
    }

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('crop_name')
                    ->required()
                    ->maxLength(100),
                Select::make('market_center')
                    ->options([
                        'Dambulla' => 'Dambulla Economic Centre',
                        'Meegoda' => 'Meegoda Economic Centre',
                        'Pettah' => 'Pettah Wholesale Market',
                        'Kandy' => 'Kandy Wholesale Market',
                        'Keppetipola' => 'Keppetipola Economic Centre',
                    ])
                    ->required(),
                TextInput::make('wholesale_price')
                    ->numeric()
                    ->required()
                    ->label('Wholesale Benchmark Price (Rs/kg)'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('crop_name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('market_center')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('wholesale_price')
                    ->numeric(decimalPlaces: 2)
                    ->prefix('රු. ')
                    ->weight('bold')
                    ->label('Wholesale (Rs/kg)')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime('Y-m-d')
                    ->sortable()
                    ->label('Date'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMarketPrices::route('/'),
        ];
    }
}
