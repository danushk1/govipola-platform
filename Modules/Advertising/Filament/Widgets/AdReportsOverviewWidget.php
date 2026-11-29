<?php

namespace Modules\Advertising\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Advertising\Models\AdCampaign;
use Modules\Advertising\Models\AdClickDaily;
use Modules\Advertising\Models\AdImpressionDaily;
use Modules\Advertising\Models\AdInvoice;
use Modules\Advertising\Models\AdPayment;
use Modules\Advertising\Support\AdFeature;

class AdReportsOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 9;

    protected ?string $heading = 'Advertising Module Summary';

    public static function canView(): bool
    {
        return AdFeature::isEnabled() && (
            AdFeature::userHasPermission(auth()->user(), 'ads.manage')
            || AdFeature::userHasPermission(auth()->user(), 'ads.finance')
            || AdFeature::userHasPermission(auth()->user(), 'ads.moderate')
        );
    }

    protected function getStats(): array
    {
        if (! AdFeature::isEnabled() || ! \Illuminate\Support\Facades\Schema::hasTable('ad_campaigns')) {
            return [];
        }

        $revenue = (float) AdInvoice::where('status', AdInvoice::STATUS_PAID)->sum('total_rs');
        $activeCampaigns = AdCampaign::where('status', AdCampaign::STATUS_ACTIVE)
            ->where('moderation_status', AdCampaign::MOD_APPROVED)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->count();
        $pendingReview = AdCampaign::where('moderation_status', AdCampaign::MOD_PENDING)->count();
        $pendingSlips = AdPayment::where('status', AdPayment::STATUS_PAYMENT_REVIEW)->count();

        $impressions = (int) AdImpressionDaily::sum('impressions_count');
        $clicks = (int) AdClickDaily::sum('clicks_count');
        $ctr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0;

        return [
            Stat::make('Ad Revenue (Paid)', 'Rs. ' . number_format($revenue, 2))
                ->description("{$activeCampaigns} live campaigns")
                ->color('success'),
            Stat::make('Ad Impressions & CTR', number_format($impressions))
                ->description("{$clicks} clicks · {$ctr}% CTR")
                ->color('info'),
            Stat::make('Moderation & Slips Queue', (string) ($pendingReview + $pendingSlips))
                ->description("{$pendingReview} pending approval · {$pendingSlips} bank slips")
                ->color($pendingReview + $pendingSlips > 0 ? 'warning' : 'gray'),
        ];
    }
}
