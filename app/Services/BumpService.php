<?php

namespace App\Services;

use App\Exceptions\BumpException;
use App\Models\Bid;
use App\Models\Listing;
use App\Models\ListingBump;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class BumpService
{
    public function __construct(
        protected SettingsService $settings,
        protected PointsService $pointsService
    ) {}

    /**
     * Free bump: allowed only if caller owns listing, open, not expired, not banned,
     * and cooldown has elapsed. Uses strict lock order: User -> Listing.
     */
    public function freeBump(
        Listing $listing,
        User $farmer,
        ?string $idempotencyKey = null,
        string $ip = '127.0.0.1',
        ?string $ua = null
    ): ListingBump {
        if ($farmer->id !== $listing->farmer_id) {
            throw new AuthorizationException('You do not own this listing.');
        }

        if ($farmer->is_banned) {
            throw new BumpException('banned_user', __('bump.errors.banned_user'), 403);
        }

        $bump = DB::transaction(function () use ($listing, $farmer, $idempotencyKey, $ip, $ua) {
            // Fixed lock order: User FIRST, then Listing
            $lockedFarmer = User::where('id', $farmer->id)->lockForUpdate()->firstOrFail();
            $lockedListing = Listing::where('id', $listing->id)->lockForUpdate()->firstOrFail();

            $this->assertBumpableListing($lockedListing, $lockedFarmer);

            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existing = ListingBump::where('idempotency_key', $idempotencyKey)->first();
                if ($existing && $existing->listing_id === $lockedListing->id && $existing->farmer_id === $lockedFarmer->id) {
                    return $existing;
                }
            }

            $cooldownHours = $this->settings->getFreeBumpCooldownHours();
            $now = now();

            if ($lockedListing->last_free_bump_at !== null) {
                $nextFreeAt = $lockedListing->last_free_bump_at->copy()->addHours($cooldownHours);
                if ($now->lt($nextFreeAt)) {
                    throw new BumpException(
                        'cooldown_active',
                        __('bump.errors.cooldown_active', [
                            'time' => $nextFreeAt->diffForHumans($now, ['parts' => 2, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]),
                        ]),
                        422
                    );
                }
            }

            $rankBefore = $lockedListing->rank_at;

            $lockedListing->rank_at = $now;
            $lockedListing->last_free_bump_at = $now;
            $lockedListing->bump_count = (int) $lockedListing->bump_count + 1;
            $lockedListing->save();

            $bumpRecord = ListingBump::create([
                'listing_id' => $lockedListing->id,
                'farmer_id' => $lockedFarmer->id,
                'type' => ListingBump::TYPE_FREE,
                'points_spent' => 0,
                'rank_at_before' => $rankBefore,
                'rank_at_after' => $now,
                'idempotency_key' => $idempotencyKey ?: Str::random(40),
                'ip' => $ip,
                'user_agent' => $ua ? substr($ua, 0, 500) : null,
                'created_at' => $now,
            ]);

            AuditLogger::log(
                action: 'listing.bumped',
                subject: $lockedListing,
                oldValues: [
                    'rank_at' => $rankBefore?->toIso8601String(),
                    'bump_count' => (int) $lockedListing->bump_count - 1,
                ],
                newValues: [
                    'type' => ListingBump::TYPE_FREE,
                    'points_spent' => 0,
                    'rank_at' => $now->toIso8601String(),
                    'bump_count' => (int) $lockedListing->bump_count,
                    'ip' => $ip,
                    'user_agent' => $ua ? substr($ua, 0, 255) : null,
                ],
                actor: $lockedFarmer
            );

            return $bumpRecord;
        }, 3);

        ListingRankingService::bumpCacheVersion();

        return $bump;
    }

    /**
     * Paid bump: allowed when free bump is on cooldown (or anytime open), costs paid_bump_cost_points,
     * respects hourly and daily caps, idempotency_key, and strict lock order User -> Listing.
     */
    public function paidBump(
        Listing $listing,
        User $farmer,
        ?string $idempotencyKey = null,
        string $ip = '127.0.0.1',
        ?string $ua = null
    ): ListingBump {
        if ($farmer->id !== $listing->farmer_id) {
            throw new AuthorizationException('You do not own this listing.');
        }

        if ($farmer->is_banned) {
            throw new BumpException('banned_user', __('bump.errors.banned_user'), 403);
        }

        $bump = DB::transaction(function () use ($listing, $farmer, $idempotencyKey, $ip, $ua) {
            // Fixed lock order: User FIRST, then Listing
            $lockedFarmer = User::where('id', $farmer->id)->lockForUpdate()->firstOrFail();
            $lockedListing = Listing::where('id', $listing->id)->lockForUpdate()->firstOrFail();

            $this->assertBumpableListing($lockedListing, $lockedFarmer);

            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existing = ListingBump::where('idempotency_key', $idempotencyKey)->first();
                if ($existing && $existing->listing_id === $lockedListing->id && $existing->farmer_id === $lockedFarmer->id) {
                    return $existing;
                }
            }

            $now = now();
            $maxPerHour = $this->settings->getMaxPaidBumpsPerListingPerHour();
            $maxPerDay = $this->settings->getMaxPaidBumpsPerListingPerDay();

            $hourCount = ListingBump::where('listing_id', $lockedListing->id)
                ->where('type', ListingBump::TYPE_PAID)
                ->where('created_at', '>=', $now->copy()->subHour())
                ->count();

            if ($hourCount >= $maxPerHour) {
                throw new BumpException(
                    'hourly_cap_reached',
                    __('bump.errors.hourly_cap_reached', ['max' => $maxPerHour]),
                    422
                );
            }

            $dayCount = ListingBump::where('listing_id', $lockedListing->id)
                ->where('type', ListingBump::TYPE_PAID)
                ->where('created_at', '>=', $now->copy()->subDay())
                ->count();

            if ($dayCount >= $maxPerDay) {
                throw new BumpException(
                    'daily_cap_reached',
                    __('bump.errors.daily_cap_reached', ['max' => $maxPerDay]),
                    422
                );
            }

            $cost = $this->settings->getPaidBumpCostPoints();

            if ((int) $lockedFarmer->points_balance < $cost) {
                throw new BumpException(
                    'insufficient_points',
                    __('bump.errors.insufficient_points', ['cost' => $cost, 'balance' => (int) $lockedFarmer->points_balance]),
                    422
                );
            }

            $this->pointsService->deductBumpPoints(
                lockedFarmer: $lockedFarmer,
                listingId: $lockedListing->id,
                costOverride: $cost,
                ip: $ip,
                ua: $ua
            );

            $rankBefore = $lockedListing->rank_at;

            $lockedListing->rank_at = $now;
            $lockedListing->bump_count = (int) $lockedListing->bump_count + 1;
            $lockedListing->save();

            $bumpRecord = ListingBump::create([
                'listing_id' => $lockedListing->id,
                'farmer_id' => $lockedFarmer->id,
                'type' => ListingBump::TYPE_PAID,
                'points_spent' => $cost,
                'rank_at_before' => $rankBefore,
                'rank_at_after' => $now,
                'idempotency_key' => $idempotencyKey ?: Str::random(40),
                'ip' => $ip,
                'user_agent' => $ua ? substr($ua, 0, 500) : null,
                'created_at' => $now,
            ]);

            AuditLogger::log(
                action: 'listing.bumped',
                subject: $lockedListing,
                oldValues: [
                    'rank_at' => $rankBefore?->toIso8601String(),
                    'bump_count' => (int) $lockedListing->bump_count - 1,
                ],
                newValues: [
                    'type' => ListingBump::TYPE_PAID,
                    'points_spent' => $cost,
                    'rank_at' => $now->toIso8601String(),
                    'bump_count' => (int) $lockedListing->bump_count,
                    'ip' => $ip,
                    'user_agent' => $ua ? substr($ua, 0, 255) : null,
                ],
                actor: $lockedFarmer
            );

            return $bumpRecord;
        }, 3);

        ListingRankingService::bumpCacheVersion();

        return $bump;
    }

    /**
     * Activity bump (only if activity_bump_enabled): triggered on a valid new bid
     * from a different, phone-verified buyer not sharing farmer device_hash or IP,
     * capped at once per activity_bump_min_interval_minutes per listing.
     */
    public function maybeTriggerActivityBump(
        Listing $lockedListing,
        Bid $bid,
        User $buyer,
        bool $isNewBid,
        string $buyerIp = '127.0.0.1',
        ?string $buyerUa = null
    ): ?ListingBump {
        if (! $isNewBid || ! $this->settings->isActivityBumpEnabled()) {
            return null;
        }

        if (! $lockedListing->isOpen() || $lockedListing->isExpired()) {
            return null;
        }

        if ($buyer->id === $lockedListing->farmer_id || $buyer->is_banned) {
            return null;
        }

        // Must be a phone-verified buyer
        if ($buyer->phone_verified_at === null) {
            return null;
        }

        $farmer = User::find($lockedListing->farmer_id);
        if (! $farmer || $farmer->is_banned) {
            return null;
        }

        // Ignore if sharing same device hash
        if (! empty($farmer->device_hash) && ! empty($buyer->device_hash) && hash_equals((string) $farmer->device_hash, (string) $buyer->device_hash)) {
            return null;
        }

        // Ignore if sharing farmer's recorded IP
        if ($buyerIp !== '' && (
            (! empty($farmer->last_login_ip) && $buyerIp === $farmer->last_login_ip)
            || (! empty($farmer->consent_ip) && $buyerIp === $farmer->consent_ip)
        )) {
            return null;
        }

        $now = now();
        $minInterval = $this->settings->getActivityBumpMinIntervalMinutes();

        $recentlyBumped = ListingBump::where('listing_id', $lockedListing->id)
            ->where('type', ListingBump::TYPE_ACTIVITY)
            ->where('created_at', '>=', $now->copy()->subMinutes($minInterval))
            ->exists();

        if ($recentlyBumped) {
            return null;
        }

        $rankBefore = $lockedListing->rank_at;
        $lockedListing->rank_at = $now;
        $lockedListing->bump_count = (int) $lockedListing->bump_count + 1;
        $lockedListing->save();

        $bumpRecord = ListingBump::create([
            'listing_id' => $lockedListing->id,
            'farmer_id' => $lockedListing->farmer_id,
            'type' => ListingBump::TYPE_ACTIVITY,
            'points_spent' => 0,
            'rank_at_before' => $rankBefore,
            'rank_at_after' => $now,
            'idempotency_key' => 'act_' . $bid->id . '_' . Str::random(12),
            'ip' => $buyerIp,
            'user_agent' => $buyerUa ? substr($buyerUa, 0, 500) : null,
            'created_at' => $now,
        ]);

        AuditLogger::log(
            action: 'listing.bumped',
            subject: $lockedListing,
            oldValues: ['rank_at' => $rankBefore?->toIso8601String()],
            newValues: [
                'type' => ListingBump::TYPE_ACTIVITY,
                'bid_id' => $bid->id,
                'buyer_id' => $buyer->id,
                'rank_at' => $now->toIso8601String(),
                'ip' => $buyerIp,
                'user_agent' => $buyerUa ? substr($buyerUa, 0, 255) : null,
            ],
            actor: $buyer
        );

        ListingRankingService::bumpCacheVersion();

        return $bumpRecord;
    }

    /**
     * Admin resets one listing's free-bump cooldown with mandatory reason and audit log.
     */
    public function adminResetCooldown(
        Listing $listing,
        User $admin,
        string $reason,
        string $ip = '127.0.0.1',
        ?string $ua = null
    ): ListingBump {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A reason is required to reset free-bump cooldown.');
        }

        $bump = DB::transaction(function () use ($listing, $admin, $reason, $ip, $ua) {
            $lockedListing = Listing::where('id', $listing->id)->lockForUpdate()->firstOrFail();

            $oldLastFree = $lockedListing->last_free_bump_at?->toIso8601String();
            $now = now();

            $lockedListing->last_free_bump_at = null;
            $lockedListing->save();

            $record = ListingBump::create([
                'listing_id' => $lockedListing->id,
                'farmer_id' => $lockedListing->farmer_id,
                'type' => ListingBump::TYPE_ADMIN_RESET,
                'points_spent' => 0,
                'rank_at_before' => $lockedListing->rank_at,
                'rank_at_after' => $lockedListing->rank_at,
                'idempotency_key' => null,
                'ip' => $ip,
                'user_agent' => $ua ? substr($ua, 0, 500) : null,
                'created_at' => $now,
            ]);

            AuditLogger::log(
                action: 'listing.free_bump_cooldown_reset',
                subject: $lockedListing,
                oldValues: ['last_free_bump_at' => $oldLastFree],
                newValues: [
                    'last_free_bump_at' => null,
                    'reason' => trim($reason),
                    'ip' => $ip,
                    'user_agent' => $ua ? substr($ua, 0, 255) : null,
                ],
                actor: $admin
            );

            return $record;
        }, 3);

        ListingRankingService::bumpCacheVersion();

        return $bump;
    }

    /**
     * Build server-authoritative bump state payload for UI rendering and JSON updates.
     *
     * @return array<string, mixed>
     */
    public function getBumpState(Listing $listing, ?User $farmer = null, ?ListingRankingService $ranking = null): array
    {
        $now = now();
        $cooldownHours = $this->settings->getFreeBumpCooldownHours();
        $nextFreeAt = $listing->nextFreeBumpAt($cooldownHours);
        $freeReady = $nextFreeAt === null || $now->greaterThanOrEqualTo($nextFreeAt);
        $remainingSeconds = $freeReady ? 0 : max(0, (int) $now->diffInSeconds($nextFreeAt, false));

        $paidCost = $this->settings->getPaidBumpCostPoints();
        $maxPerHour = $this->settings->getMaxPaidBumpsPerListingPerHour();
        $maxPerDay = $this->settings->getMaxPaidBumpsPerListingPerDay();

        $paidHourCount = ListingBump::where('listing_id', $listing->id)
            ->where('type', ListingBump::TYPE_PAID)
            ->where('created_at', '>=', $now->copy()->subHour())
            ->count();

        $paidDayCount = ListingBump::where('listing_id', $listing->id)
            ->where('type', ListingBump::TYPE_PAID)
            ->where('created_at', '>=', $now->copy()->subDay())
            ->count();

        $pointsBalance = $farmer ? (int) $farmer->points_balance : (int) ($listing->farmer?->points_balance ?? 0);
        $isBumpable = $listing->isOpen() && ! $listing->isExpired() && (! $farmer || ! $farmer->is_banned);

        $position = $ranking ? $ranking->getListingRankPosition($listing) : null;

        return [
            'listing_id' => $listing->id,
            'is_bumpable' => $isBumpable,
            'cooldown_hours' => $cooldownHours,
            'free_ready' => $freeReady && $isBumpable,
            'remaining_seconds' => $remainingSeconds,
            'server_now_ms' => $now->getTimestampMs(),
            'next_free_ms' => $nextFreeAt?->getTimestampMs(),
            'paid_cost' => $paidCost,
            'paid_hour_count' => $paidHourCount,
            'paid_hour_cap' => $maxPerHour,
            'paid_day_count' => $paidDayCount,
            'paid_day_cap' => $maxPerDay,
            'paid_cap_reached' => ($paidHourCount >= $maxPerHour) || ($paidDayCount >= $maxPerDay),
            'has_enough_points' => $pointsBalance >= $paidCost,
            'points_balance' => $pointsBalance,
            'bump_count' => (int) $listing->bump_count,
            'position' => $position,
        ];
    }

    protected function assertBumpableListing(Listing $lockedListing, User $lockedFarmer): void
    {
        if ($lockedFarmer->id !== $lockedListing->farmer_id) {
            throw new AuthorizationException('You do not own this listing.');
        }

        if ($lockedFarmer->is_banned) {
            throw new BumpException('banned_user', __('bump.errors.banned_user'), 403);
        }

        if (! $lockedListing->isOpen()) {
            throw new BumpException('listing_not_open', __('bump.errors.listing_not_open'), 422);
        }

        if ($lockedListing->isExpired()) {
            throw new BumpException('listing_expired', __('bump.errors.listing_expired'), 422);
        }
    }
}
