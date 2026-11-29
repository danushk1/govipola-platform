<?php

namespace Modules\Advertising\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Modules\Advertising\Models\AdClickDaily;
use Modules\Advertising\Models\AdEvent;
use Modules\Advertising\Models\AdImpressionDaily;

class RecordAdEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly string $campaignId,
        public readonly int $slotId,
        public readonly ?string $creativeId,
        public readonly string $eventType, // impression | click
        public readonly string $sessionHash,
        public readonly ?string $district,
        public readonly ?string $device,
        public readonly ?string $ipHash
    ) {
        $this->onQueue((string) config('advertising.queue', 'ads'));
    }

    public function handle(): void
    {
        $now = now();
        $hourStart = $now->copy()->startOfHour();
        $date = $now->toDateString();
        $districtKey = substr((string) ($this->district ?? ''), 0, 60);

        // Deduplicate per (session_hash, campaign_id, event_type, hour)
        $alreadySeenThisHour = AdEvent::where('session_hash', $this->sessionHash)
            ->where('campaign_id', $this->campaignId)
            ->where('event_type', $this->eventType)
            ->where('created_at', '>=', $hourStart)
            ->exists();

        if ($alreadySeenThisHour) {
            return;
        }

        $seenToday = AdEvent::where('session_hash', $this->sessionHash)
            ->where('campaign_id', $this->campaignId)
            ->where('event_type', $this->eventType)
            ->whereDate('created_at', $date)
            ->exists();

        AdEvent::create([
            'campaign_id' => $this->campaignId,
            'slot_id' => $this->slotId,
            'creative_id' => $this->creativeId,
            'event_type' => $this->eventType,
            'session_hash' => $this->sessionHash,
            'district' => $districtKey !== '' ? $districtKey : null,
            'device' => $this->device,
            'ip_hash' => $this->ipHash,
            'created_at' => $now,
        ]);

        if ($this->eventType === 'impression') {
            $row = AdImpressionDaily::firstOrCreate(
                [
                    'date' => $date,
                    'campaign_id' => $this->campaignId,
                    'slot_id' => $this->slotId,
                    'district' => $districtKey,
                ],
                ['impressions_count' => 0, 'unique_sessions_count' => 0]
            );

            AdImpressionDaily::where('id', $row->id)->update([
                'impressions_count' => DB::raw('impressions_count + 1'),
                'unique_sessions_count' => DB::raw('unique_sessions_count + ' . ($seenToday ? 0 : 1)),
            ]);
        } else {
            $row = AdClickDaily::firstOrCreate(
                [
                    'date' => $date,
                    'campaign_id' => $this->campaignId,
                    'slot_id' => $this->slotId,
                    'district' => $districtKey,
                ],
                ['clicks_count' => 0, 'unique_sessions_count' => 0]
            );

            AdClickDaily::where('id', $row->id)->update([
                'clicks_count' => DB::raw('clicks_count + 1'),
                'unique_sessions_count' => DB::raw('unique_sessions_count + ' . ($seenToday ? 0 : 1)),
            ]);
        }
    }
}
