<?php

namespace Modules\Advertising\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Advertising\Jobs\RecordAdEventJob;
use Modules\Advertising\Models\AdCampaign;
use Modules\Advertising\Models\AdClickDaily;
use Modules\Advertising\Models\AdEvent;
use Modules\Advertising\Models\AdImpressionDaily;

class AdTrackingService
{
    public function isLikelyBot(?string $userAgent): bool
    {
        $ua = strtolower((string) $userAgent);
        if ($ua === '') {
            return true;
        }

        return (bool) preg_match('/bot|crawl|spider|slurp|curl|wget|headless|lighthouse|pingdom|uptime/', $ua);
    }

    public function recordImpression(
        string $campaignId,
        int $slotId,
        ?string $creativeId,
        Request $request,
        ?string $district = null,
        ?string $device = null
    ): bool {
        if ($this->isLikelyBot($request->userAgent())) {
            return false;
        }

        if (! AdCampaign::where('id', $campaignId)->exists()) {
            return false;
        }

        $sessionId = $request->hasSession() ? $request->session()->getId() : ($request->ip() ?? 'anon');
        $sessionHash = hash_hmac('sha256', (string) $sessionId, (string) config('app.key'));
        $ipHash = hash_hmac('sha256', (string) ($request->ip() ?? ''), (string) config('app.key'));

        RecordAdEventJob::dispatch(
            campaignId: $campaignId,
            slotId: $slotId,
            creativeId: $creativeId,
            eventType: 'impression',
            sessionHash: $sessionHash,
            district: $district,
            device: $device ?: 'desktop',
            ipHash: $ipHash
        );

        return true;
    }

    public function recordClick(
        string $campaignId,
        int $slotId,
        ?string $creativeId,
        Request $request,
        ?string $district = null,
        ?string $device = null
    ): bool {
        if ($this->isLikelyBot($request->userAgent())) {
            return false;
        }

        $sessionId = $request->hasSession() ? $request->session()->getId() : ($request->ip() ?? 'anon');
        $sessionHash = hash_hmac('sha256', (string) $sessionId, (string) config('app.key'));
        $ipHash = hash_hmac('sha256', (string) ($request->ip() ?? ''), (string) config('app.key'));

        RecordAdEventJob::dispatch(
            campaignId: $campaignId,
            slotId: $slotId,
            creativeId: $creativeId,
            eventType: 'click',
            sessionHash: $sessionHash,
            district: $district,
            device: $device ?: 'desktop',
            ipHash: $ipHash
        );

        return true;
    }

    public function purgeRawEventsOlderThan30Days(): int
    {
        return AdEvent::where('created_at', '<', now()->subDays(30))->delete();
    }

    /**
     * Aggregated PDPA-safe campaign report (no personal user data ever exposed).
     *
     * @return array<string, mixed>
     */
    public function getCampaignReport(AdCampaign $campaign): array
    {
        $impressionsByDay = AdImpressionDaily::where('campaign_id', $campaign->id)
            ->select('date', DB::raw('SUM(impressions_count) as impressions'))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('impressions', 'date')
            ->all();

        $clicksByDay = AdClickDaily::where('campaign_id', $campaign->id)
            ->select('date', DB::raw('SUM(clicks_count) as clicks'))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('clicks', 'date')
            ->all();

        $dates = array_values(array_unique(array_merge(array_keys($impressionsByDay), array_keys($clicksByDay))));
        sort($dates);

        $dailyRows = [];
        $totalImp = 0;
        $totalClk = 0;
        foreach ($dates as $d) {
            $imp = (int) ($impressionsByDay[$d] ?? 0);
            $clk = (int) ($clicksByDay[$d] ?? 0);
            $totalImp += $imp;
            $totalClk += $clk;
            $dailyRows[] = [
                'date' => $d,
                'impressions' => $imp,
                'clicks' => $clk,
                'ctr_pct' => $imp > 0 ? round(($clk / $imp) * 100, 2) : 0.0,
            ];
        }

        $byDistrict = AdImpressionDaily::where('campaign_id', $campaign->id)
            ->select('district', DB::raw('SUM(impressions_count) as impressions'))
            ->groupBy('district')
            ->get()
            ->map(function ($row) use ($campaign) {
                $clicks = (int) AdClickDaily::where('campaign_id', $campaign->id)
                    ->where('district', $row->district)
                    ->sum('clicks_count');
                $imp = (int) $row->impressions;

                return [
                    'district' => $row->district ?: 'All / Unspecified',
                    'impressions' => $imp,
                    'clicks' => $clicks,
                    'ctr_pct' => $imp > 0 ? round(($clicks / $imp) * 100, 2) : 0.0,
                ];
            })
            ->all();

        return [
            'total_impressions' => $totalImp,
            'total_clicks' => $totalClk,
            'ctr_pct' => $totalImp > 0 ? round(($totalClk / $totalImp) * 100, 2) : 0.0,
            'daily' => $dailyRows,
            'by_district' => $byDistrict,
        ];
    }
}
