<?php

namespace App\Filament\Widgets;

use App\Models\Listing;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentListingsTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent Harvest Listings')
            ->query(
                Listing::query()->with('farmer')->latest()->limit(6)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('crop_name')
                    ->label('Crop')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('farmer.name')
                    ->label('Farmer')
                    ->default('—'),
                TextColumn::make('district')
                    ->label('Location')
                    ->formatStateUsing(fn ($state, Listing $record) => "{$record->district} · {$record->city}"),
                TextColumn::make('available_quantity_kg')
                    ->label('Available')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0) . ' kg'),
                TextColumn::make('quality_grade')
                    ->label('Grade')
                    ->badge()
                    ->color('info'),
                TextColumn::make('bids_count')
                    ->label('Bids')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'success',
                        'completed' => 'primary',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Posted')
                    ->since(),
            ]);
    }
}
