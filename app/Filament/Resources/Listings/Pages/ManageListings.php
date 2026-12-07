<?php

namespace App\Filament\Resources\Listings\Pages;

use App\Filament\Resources\Listings\ListingResource;
use App\Models\Listing;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageListings extends ManageRecords
{
    protected static string $resource = ListingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Active (Live)')
                ->badge(fn (): int => Listing::activePublic()->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->activePublic()),

            'ended_sold' => Tab::make('Ended & Sold')
                ->badge(fn (): int => Listing::endedOrSold()->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->endedOrSold()),

            'all' => Tab::make('All Listings')
                ->badge(fn (): int => Listing::count())
                ->badgeColor('gray'),
        ];
    }
}
