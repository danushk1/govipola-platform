<?php

namespace Modules\Advertising\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Modules\Advertising\Models\AdCampaign;
use Modules\Advertising\Models\AdPolicy;
use Modules\Advertising\Models\AdSlot;
use Modules\Advertising\Support\AdFeature;

class AdServer
{
    public const CACHE_VERSION_KEY = 'ads_server_cache_version';
    public const CIRCUIT_OPEN_KEY = 'ads_circuit_breaker_open';
    public const CIRCUIT_ERRORS_KEY = 'ads_circuit_breaker_errors';

    public function __construct(
        protected AdSettingsService $settings
    ) {}

    public function flushSlotCaches(): void
    {
        $ver = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        Cache::forever(self::CACHE_VERSION_KEY, $ver + 1);
    }

    /**
     * Pick an eligible ad for a slot with 60s caching, 50ms hard timeout budget,
     * weighted fair rotation, targeting, frequency cap, and 5-minute circuit breaker.
     *
     * @param  array{crop?: ?string, district?: ?string, index?: int}  $context
     * @return array<string, mixed>|null
     */
    public function resolveForSlot(
        string $slotKey,
        string $pageType,
        Request $request,
        array $context = []
    ): ?array {
        if (! AdFeature::isEnabled()) {
            return null;
        }

        if (Cache::has(self::CIRCUIT_OPEN_KEY)) {
            return null;
        }

        $startNs = hrtime(true);
        $timeoutMs = (int) config('advertising.serve_timeout_ms', 50);

        try {
            $slot = $this->getCachedSlot($slotKey);
            if (! $slot || ! $slot->is_enabled) {
                return null;
            }

            if (! $this->settings->isFormatEnabled($slot->format)) {
                return null;
            }

            // Native feed interval gate (N configurable)
            if ($slot->format === 'native_feed_card' && isset($context['index'])) {
                $intervalN = max(1, (int) ($slot->feed_interval_n ?: $this->settings->int('native_feed_interval_n', 6)));
                if ((int) $context['index'] <= 0 || ((int) $context['index'] % $intervalN) !== 0) {
                    return null;
                }
            }

            // Page type gate
            $allowedPages = (array) ($slot->page_types ?? []);
            if (! empty($allowedPages) && ! in_array($pageType, $allowedPages, true)) {
                return null;
            }

            // Device gate
            $device = $this->detectDevice($request);
            if ($slot->device !== 'both' && $slot->device !== $device) {
                return null;
            }

            // Admin test mode preview sample ad
            if ($this->settings->bool('test_mode_enabled', false)
                && ($request->user()?->isSuperAdmin() || $request->boolean('ad_preview'))) {
                return $this->buildSampleTestAd($slot);
            }

            // 50ms timeout guard before heavier selection
            if (((hrtime(true) - $startNs) / 1_000_000) > $timeoutMs) {
                return null;
            }

            $candidates = $this->getCachedCandidates($slot);
            if (empty($candidates)) {
                return null;
            }

            $policy = AdPolicy::where('is_active', true)->first();
            $defaultCap = (int) ($policy?->default_frequency_cap_per_session ?? 3);
            $locale = app()->getLocale();
            $viewer = $request->user();
            $viewerRole = $viewer?->isFarmer() ? 'farmer' : ($viewer?->isBuyer() ? 'buyer' : null);
            $district = $context['district'] ?: $viewer?->district;
            $crop = $context['crop'] ?? null;

            $freqMap = $this->readFrequencyCookie($request);

            // Popup once-per-session & dismissal enforcement
            if ($slot->format === 'corner_popup') {
                $dismissKey = 'popup_dismissed_' . $slot->id;
                if (! empty($freqMap[$dismissKey]) && (int) $freqMap[$dismissKey] > time()) {
                    return null;
                }
                if ($this->settings->bool('popup_once_per_session', true) && ! empty($freqMap['popup_seen'])) {
                    return null;
                }
            }

            $eligible = [];
            foreach ($candidates as $cand) {
                if (((hrtime(true) - $startNs) / 1_000_000) > $timeoutMs) {
                    break;
                }

                // Target matching
                if (! $this->matchesTargets($cand['targets'], $district, $crop, $viewerRole, $locale)) {
                    continue;
                }

                // Frequency cap per session cookie
                $cap = (int) ($cand['frequency_cap'] ?: $defaultCap);
                $seenCount = (int) ($freqMap['c_' . $cand['campaign_id']] ?? 0);
                if ($cap > 0 && $seenCount >= $cap) {
                    continue;
                }

                $eligible[] = $cand;
            }

            if (empty($eligible)) {
                return null;
            }

            $chosen = $this->pickWeightedFair($eligible);
            if (! $chosen) {
                return null;
            }

            $adLabel = match ($locale) {
                'si' => $this->settings->string('ad_label_si', $policy?->ad_label_si ?? 'දැන්වීම'),
                'ta' => $this->settings->string('ad_label_ta', $policy?->ad_label_ta ?? 'விளம்பரம்'),
                default => $this->settings->string('ad_label_en', $policy?->ad_label_en ?? 'Ad'),
            };

            $signedClickUrl = URL::signedRoute('ads.go', [
                'campaign' => $chosen['campaign_id'],
                'slot' => $slot->id,
                'creative' => $chosen['creative_id'],
            ]);

            $title = match ($locale) {
                'si' => $chosen['title_si'] ?: $chosen['title_en'],
                'ta' => $chosen['title_ta'] ?: $chosen['title_en'],
                default => $chosen['title_en'] ?: $chosen['title_si'],
            };

            $body = match ($locale) {
                'si' => $chosen['body_si'] ?: $chosen['body_en'],
                'ta' => $chosen['body_ta'] ?: $chosen['body_en'],
                default => $chosen['body_en'] ?: $chosen['body_si'],
            };

            $ctaLabel = match ($locale) {
                'si' => $chosen['cta_label_si'] ?: ($chosen['cta_label_en'] ?: 'වැඩි විස්තර'),
                'ta' => $chosen['cta_label_ta'] ?: ($chosen['cta_label_en'] ?: 'மேலும் அறிய'),
                default => $chosen['cta_label_en'] ?: 'Learn More',
            };

            return [
                'campaign_id' => $chosen['campaign_id'],
                'slot_id' => $slot->id,
                'slot_key' => $slot->key,
                'format' => $slot->format,
                'width' => $slot->width,
                'height' => $slot->height,
                'creative_id' => $chosen['creative_id'],
                'image_url' => $chosen['image_url'],
                'title' => $title,
                'body' => $body,
                'cta_type' => $chosen['cta_type'],
                'cta_label' => $ctaLabel,
                'click_url' => $signedClickUrl,
                'impression_url' => route('ads.impression'),
                'ad_label' => $adLabel,
                'district' => $district,
                'device' => $device,
                'popup_delay_seconds' => $this->settings->int('popup_delay_seconds', 5),
                'popup_max_screen_share_pct' => $this->settings->int('popup_max_screen_share_pct', 20),
                'popup_dismiss_days' => $this->settings->int('popup_dismiss_days', 7),
                'is_test' => false,
            ];
        } catch (\Throwable $e) {
            $this->tripCircuitBreakerOnThreshold($e);

            return null;
        }
    }

    protected function getCachedSlot(string $slotKey): ?AdSlot
    {
        $ver = (int) Cache::get(self::CACHE_VERSION_KEY, 1);

        return Cache::remember("ads_slot_v{$ver}_{$slotKey}", 60, fn () => AdSlot::where('key', $slotKey)->first());
    }

    /**
     * Cache eligible candidate payload list per slot for 60 seconds.
     *
     * @return list<array<string, mixed>>
     */
    protected function getCachedCandidates(AdSlot $slot): array
    {
        $ver = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        $ttl = (int) config('advertising.candidate_cache_ttl_seconds', 60);

        return Cache::remember("ads_candidates_v{$ver}_slot_{$slot->id}", $ttl, function () use ($slot) {
            $now = now();

            $campaigns = AdCampaign::query()
                ->whereHas('campaignSlots', function ($q) use ($slot, $now) {
                    $q->where('slot_id', $slot->id)
                        ->whereIn('status', [AdCampaign::STATUS_ACTIVE, AdCampaign::STATUS_APPROVED])
                        ->where('starts_at', '<=', $now)
                        ->where('ends_at', '>=', $now);
                })
                ->whereIn('status', [AdCampaign::STATUS_ACTIVE, AdCampaign::STATUS_APPROVED])
                ->where('moderation_status', AdCampaign::MOD_APPROVED)
                ->where('starts_at', '<=', $now)
                ->where('ends_at', '>=', $now)
                ->with(['creatives', 'target', 'advertiser:id,status'])
                ->limit(max(1, (int) $slot->max_concurrent_ads * 2))
                ->get();

            $list = [];
            foreach ($campaigns as $campaign) {
                if (! $campaign->advertiser || $campaign->advertiser->status !== 'active') {
                    continue;
                }
                $creative = $campaign->creatives->first();
                if (! $creative) {
                    continue;
                }

                $list[] = [
                    'campaign_id' => $campaign->id,
                    'weight' => max(1, (int) $campaign->weight),
                    'frequency_cap' => $campaign->frequency_cap_per_session,
                    'creative_id' => $creative->id,
                    'image_url' => $creative->imageUrl(),
                    'title_si' => $creative->title_si,
                    'title_en' => $creative->title_en,
                    'title_ta' => $creative->title_ta,
                    'body_si' => $creative->body_si,
                    'body_en' => $creative->body_en,
                    'body_ta' => $creative->body_ta,
                    'cta_type' => $creative->cta_type,
                    'cta_label_si' => $creative->cta_label_si,
                    'cta_label_en' => $creative->cta_label_en,
                    'cta_label_ta' => $creative->cta_label_ta,
                    'targets' => [
                        'districts' => $campaign->target?->districts ?? [],
                        'crops' => $campaign->target?->crops ?? [],
                        'user_roles' => $campaign->target?->user_roles ?? [],
                        'languages' => $campaign->target?->languages ?? [],
                    ],
                ];
            }

            return $list;
        });
    }

    /**
     * @param  array{districts: array<int, string>, crops: array<int, string>, user_roles: array<int, string>, languages: array<int, string>}  $targets
     */
    protected function matchesTargets(array $targets, ?string $district, ?string $crop, ?string $userRole, string $locale): bool
    {
        if (! empty($targets['districts']) && $this->settings->bool('target_district_enabled', true)) {
            if (! $district || ! in_array($district, $targets['districts'], true)) {
                return false;
            }
        }

        if (! empty($targets['crops']) && $this->settings->bool('target_crop_enabled', true)) {
            if (! $crop) {
                return false;
            }
            $matchedCrop = false;
            foreach ($targets['crops'] as $tCrop) {
                if (strcasecmp((string) $tCrop, $crop) === 0) {
                    $matchedCrop = true;
                    break;
                }
            }
            if (! $matchedCrop) {
                return false;
            }
        }

        if (! empty($targets['user_roles']) && $this->settings->bool('target_role_enabled', true)) {
            if (! $userRole || ! in_array($userRole, $targets['user_roles'], true)) {
                return false;
            }
        }

        if (! empty($targets['languages']) && $this->settings->bool('target_language_enabled', true)) {
            if (! in_array($locale, $targets['languages'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Weighted fair rotation: picks proportional to campaign weight (equal share when weights equal).
     *
     * @param  list<array<string, mixed>>  $eligible
     * @return array<string, mixed>|null
     */
    protected function pickWeightedFair(array $eligible): ?array
    {
        $totalWeight = array_sum(array_map(fn ($c) => max(1, (int) ($c['weight'] ?? 1)), $eligible));
        if ($totalWeight <= 0) {
            return $eligible[0] ?? null;
        }

        $rand = random_int(1, $totalWeight);
        $running = 0;
        foreach ($eligible as $item) {
            $running += max(1, (int) ($item['weight'] ?? 1));
            if ($rand <= $running) {
                return $item;
            }
        }

        return $eligible[0] ?? null;
    }

    protected function detectDevice(Request $request): string
    {
        $ua = strtolower((string) $request->userAgent());
        if ($ua === '') {
            return 'desktop';
        }

        return preg_match('/mobile|android|iphone|ipad|ipod/', $ua) ? 'mobile' : 'desktop';
    }

    /**
     * @return array<string, int>
     */
    protected function readFrequencyCookie(Request $request): array
    {
        $raw = $request->cookie((string) config('advertising.cookie_name', 'govipola_ad_freq'));
        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function tripCircuitBreakerOnThreshold(\Throwable $e): void
    {
        Log::error('AdServer isolated exception: ' . $e->getMessage());

        $errors = (int) Cache::increment(self::CIRCUIT_ERRORS_KEY);
        Cache::put(self::CIRCUIT_ERRORS_KEY, $errors, now()->addMinutes(2));

        $threshold = (int) config('advertising.circuit_breaker_threshold', 5);
        if ($errors >= $threshold) {
            $minutes = (int) config('advertising.circuit_breaker_minutes', 5);
            Cache::put(self::CIRCUIT_OPEN_KEY, true, now()->addMinutes($minutes));
            Log::warning("Advertising AdServer circuit breaker tripped for {$minutes} minutes.");
        }
    }

    protected function buildSampleTestAd(AdSlot $slot): array
    {
        return [
            'campaign_id' => 'SAMPLE_PREVIEW',
            'slot_id' => $slot->id,
            'slot_key' => $slot->key,
            'format' => $slot->format,
            'width' => $slot->width,
            'height' => $slot->height,
            'creative_id' => 'SAMPLE',
            'image_url' => null,
            'title' => 'Sample Sponsor Banner — ' . $slot->label_en,
            'body' => 'Test Mode Preview: Quality Agro Inputs & Farm Solutions across Sri Lanka.',
            'cta_type' => 'link',
            'cta_label' => 'Preview CTA',
            'click_url' => '#ad-preview',
            'impression_url' => null,
            'ad_label' => 'Ad (Test Mode)',
            'district' => null,
            'device' => 'both',
            'popup_delay_seconds' => 1,
            'popup_max_screen_share_pct' => 20,
            'popup_dismiss_days' => 7,
            'is_test' => true,
        ];
    }
}
