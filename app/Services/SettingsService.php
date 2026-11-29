<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    public const DEFAULTS = [
        'point_value_rs' => 10,
        'bid_cost_points' => 1,
        'extra_slot_cost_points' => 20,
        'boost_price_6h' => 15,
        'boost_price_24h' => 30,
        'boost_price_48h' => 50,
        'featured_price_points' => 25,
        'urgent_price_points' => 15,
        'free_slots' => 2,
        'free_trial_points' => 3,
        'new_listing_window_hours' => 6,
        'featured_max_slots' => 5,
        'max_price_per_kg' => 10000.00,
        'free_bump_cooldown_hours' => 12,
        'paid_bump_cost_points' => 3,
        'max_paid_bumps_per_listing_per_hour' => 1,
        'max_paid_bumps_per_listing_per_day' => 6,
        'boost_rotation_minutes' => 60,
        'activity_bump_enabled' => 0,
        'activity_bump_min_interval_minutes' => 30,
    ];

    /**
     * Get a setting by key, with default fallback and 60-second cache.
     */
    public function get(string $key, mixed $overrideDefault = null): mixed
    {
        $default = $overrideDefault ?? (self::DEFAULTS[$key] ?? null);

        return Cache::remember('platform_setting_' . $key, 60, function () use ($key, $default) {
            $row = PlatformSetting::find($key);
            if (! $row) {
                return $default;
            }

            $val = $row->value;
            if (is_numeric($val)) {
                return str_contains($val, '.') ? (float) $val : (int) $val;
            }

            return $val;
        });
    }

    /**
     * Set a setting and record an audit log.
     */
    public function set(string $key, mixed $value, ?User $actor = null): PlatformSetting
    {
        $oldVal = $this->get($key);

        $setting = PlatformSetting::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'updated_by' => $actor?->id,
            ]
        );

        Cache::forget('platform_setting_' . $key);
        Cache::forget(PlatformSetting::CACHE_PREFIX . $key);

        if (in_array($key, ['boost_rotation_minutes', 'free_bump_cooldown_hours'], true)) {
            ListingRankingService::bumpCacheVersion();
        }

        AuditLogger::log(
            action: 'platform_setting.updated',
            subject: $setting,
            oldValues: [$key => $oldVal],
            newValues: [$key => $value],
            actor: $actor
        );

        return $setting;
    }

    /**
     * Convenience getters
     */
    public function getPointValueRs(): float
    {
        return (float) $this->get('point_value_rs', 10);
    }

    public function getBidCostPoints(): int
    {
        return (int) $this->get('bid_cost_points', 1);
    }

    public function getExtraSlotCostPoints(): int
    {
        return (int) $this->get('extra_slot_cost_points', 20);
    }

    public function getFreeSlots(): int
    {
        return (int) $this->get('free_slots', 2);
    }

    public function getFreeTrialPoints(): int
    {
        return (int) $this->get('free_trial_points', 3);
    }

    public function getNewListingWindowHours(): int
    {
        return (int) $this->get('new_listing_window_hours', 6);
    }

    public function getFeaturedMaxSlots(): int
    {
        return (int) $this->get('featured_max_slots', 5);
    }

    public function getMaxPricePerKg(): float
    {
        return (float) $this->get('max_price_per_kg', 10000.00);
    }

    public function getBoostPrice(string $tier): int
    {
        return match ($tier) {
            '6h' => (int) $this->get('boost_price_6h', 15),
            '24h' => (int) $this->get('boost_price_24h', 30),
            '48h' => (int) $this->get('boost_price_48h', 50),
            default => 30,
        };
    }

    public function getFeaturedPricePoints(): int
    {
        return (int) $this->get('featured_price_points', 25);
    }

    public function getUrgentPricePoints(): int
    {
        return (int) $this->get('urgent_price_points', 15);
    }

    public function getFreeBumpCooldownHours(): int
    {
        return max(1, min(168, (int) $this->get('free_bump_cooldown_hours', 12)));
    }

    public function getPaidBumpCostPoints(): int
    {
        return max(1, (int) $this->get('paid_bump_cost_points', 3));
    }

    public function getMaxPaidBumpsPerListingPerHour(): int
    {
        return max(1, (int) $this->get('max_paid_bumps_per_listing_per_hour', 1));
    }

    public function getMaxPaidBumpsPerListingPerDay(): int
    {
        return max(1, (int) $this->get('max_paid_bumps_per_listing_per_day', 6));
    }

    public function getBoostRotationMinutes(): int
    {
        return max(1, (int) $this->get('boost_rotation_minutes', 60));
    }

    public function isActivityBumpEnabled(): bool
    {
        return filter_var($this->get('activity_bump_enabled', 0), FILTER_VALIDATE_BOOLEAN);
    }

    public function getActivityBumpMinIntervalMinutes(): int
    {
        return max(1, (int) $this->get('activity_bump_min_interval_minutes', 30));
    }
}
