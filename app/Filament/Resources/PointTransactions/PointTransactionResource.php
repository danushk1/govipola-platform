<?php

namespace App\Filament\Resources\PointTransactions;

use App\Filament\Resources\PointTransactions\Pages\ManagePointTransactions;
use App\Models\PointTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PointTransactionResource extends Resource
{
    protected static ?string $model = PointTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    public static function getNavigationGroup(): ?string
    {
        return 'Points & Finance';
    }

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false; // Immutable ledger
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable()
                    ->label('Timestamp'),
                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        PointTransaction::TYPE_PURCHASE => 'success',
                        PointTransaction::TYPE_FREE_TRIAL => 'info',
                        PointTransaction::TYPE_BID => 'danger',
                        PointTransaction::TYPE_SLOT => 'warning',
                        PointTransaction::TYPE_BOOST => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('points_delta')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "+{$state}" : (string) $state)
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger')
                    ->weight('bold')
                    ->label('Delta'),
                TextColumn::make('balance_before')
                    ->numeric()
                    ->label('Before'),
                TextColumn::make('balance_after')
                    ->numeric()
                    ->weight('bold')
                    ->label('After'),
                TextColumn::make('reference_type')
                    ->label('Ref Type')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reason')
                    ->limit(40)
                    ->searchable(),
                TextColumn::make('ip')
                    ->fontFamily('mono')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePointTransactions::route('/'),
        ];
    }
}
