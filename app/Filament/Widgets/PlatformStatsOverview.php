<?php

namespace App\Filament\Widgets;

use App\Models\BannedIdentifier;
use App\Models\Bid;
use App\Models\Listing;
use App\Models\PointPurchase;
use App\Models\Report;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Govipola Live Platform Overview';

    protected ?string $description = 'Real-time marketplace, bidding, points ledger, and moderation metrics';

    protected function getStats(): array
    {
        $openListings = Listing::where('status', 'open')->count();
        $totalListings = Listing::count();
        $openKg = (float) Listing::where('status', 'open')->sum('available_quantity_kg');

        $totalBids = Bid::count();
        $activeBids = Bid::where('status', 'active')->count();
        $wonBids = Bid::where('status', 'won')->count();

        $farmersCount = User::where('role', User::ROLE_FARMER)->count();
        $buyersCount = User::where('role', User::ROLE_BUYER)->count();

        $pointsSupply = (int) User::sum('points_balance');
        $pendingSlips = PointPurchase::where('status', PointPurchase::STATUS_PENDING)
            ->where('gateway', PointPurchase::GATEWAY_BANK_SLIP)
            ->count();

        $pendingReports = Report::where('status', 'pending')->count();
        $bannedCount = BannedIdentifier::count();

        return [
            Stat::make('Active Harvest Listings', number_format($openListings))
                ->description(number_format($openKg, 0) . " kg open · {$totalListings} total listings")
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('success')
                ->chart([3, 5, 4, 7, 8, max(1, $openListings)]),

            Stat::make('Bids & Deals', number_format($totalBids))
                ->description("{$activeBids} active · {$wonBids} accepted deals")
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary')
                ->chart([2, 6, 4, 9, 7, max(1, $totalBids)]),

            Stat::make('Farmers & Buyers', number_format($farmersCount + $buyersCount))
                ->description("{$farmersCount} farmers · {$buyersCount} buyers")
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            Stat::make('Points & Governance', number_format($pointsSupply) . ' pts')
                ->description("{$pendingSlips} pending slips · {$pendingReports} reports · {$bannedCount} bans")
                ->descriptionIcon('heroicon-m-shield-check')
                ->color($pendingReports > 0 || $pendingSlips > 0 ? 'warning' : 'success'),
        ];
    }
}
