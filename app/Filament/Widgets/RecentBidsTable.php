<?php

namespace App\Filament\Widgets;

use App\Models\Bid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentBidsTable extends TableWidget
{
    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent Bidding Activity')
            ->query(
                Bid::query()->with(['listing', 'buyer'])->latest()->limit(6)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('listing.crop_name')
                    ->label('Harvest')
                    ->weight('bold')
                    ->default('—'),
                TextColumn::make('buyer.name')
                    ->label('Buyer')
                    ->default('—'),
                TextColumn::make('requested_quantity_kg')
                    ->label('Qty')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0) . ' kg'),
                TextColumn::make('bid_amount_per_kg')
                    ->label('Bid Rate')
                    ->formatStateUsing(fn ($state) => 'LKR ' . number_format((float) $state, 2) . '/kg'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'won' => 'success',
                        'active' => 'info',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Placed')
                    ->since(),
            ]);
    }
}
