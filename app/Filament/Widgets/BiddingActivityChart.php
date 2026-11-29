<?php

namespace App\Filament\Widgets;

use App\Models\Bid;
use App\Models\Listing;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class BiddingActivityChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = '7-Day Marketplace Activity (Listings vs Bids)';

    protected ?string $maxHeight = '280px';

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $labels = [];
        $listingCounts = [];
        $bidCounts = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $labels[] = $day->format('M d');
            $listingCounts[] = Listing::whereDate('created_at', $day)->count();
            $bidCounts[] = Bid::whereDate('created_at', $day)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Harvest Listings Posted',
                    'data' => $listingCounts,
                    'backgroundColor' => '#10b981',
                    'borderColor' => '#059669',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Bids Placed',
                    'data' => $bidCounts,
                    'backgroundColor' => '#f59e0b',
                    'borderColor' => '#d97706',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
