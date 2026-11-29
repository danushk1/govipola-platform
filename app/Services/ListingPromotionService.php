<?php

namespace App\Services;

use App\Models\Bid;
use App\Models\Listing;
use App\Models\ListingBoost;
use App\Models\PointTransaction;
use App\Models\User;
use App\Notifications\ListingSoldToHigherBidNotification;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ListingPromotionService
{
    public function __construct(
        protected SettingsService $settings
    ) {}

    /**
     * Apply a Boost tier (6h, 24h, 48h) to an open listing using Points.
     */
    public function applyBoost(Listing $listing, User $farmer, string $tier, string $ip, ?string $ua): ListingBoost
    {
        $boost = DB::transaction(function () use ($listing, $farmer, $tier, $ip, $ua) {
            $hours = match ($tier) {
                '6h' => 6,
                '24h' => 24,
                '48h' => 48,
                default => throw new RuntimeException("Invalid boost tier: {$tier}. Allowed tiers are 6h, 24h, 48h."),
            };

            $cost = $this->settings->getBoostPrice($tier);

            $lockedFarmer = User::where('id', $farmer->id)->lockForUpdate()->firstOrFail();
            $lockedListing = Listing::where('id', $listing->id)->lockForUpdate()->firstOrFail();

            if ($lockedListing->farmer_id !== $lockedFarmer->id) {
                throw new RuntimeException('You can only boost your own listings.');
            }

            if (! $lockedListing->isOpen()) {
                throw new RuntimeException('Only open listings can be boosted.');
            }

            $currentBalance = (int) $lockedFarmer->points_balance;
            if ($currentBalance < $cost) {
                throw new RuntimeException("Insufficient Points balance. Boosting ({$tier}) requires {$cost} Points, but you currently hold {$currentBalance} Points.");
            }

            // Deduct Points
            $newBalance = $currentBalance - $cost;
            $lockedFarmer->points_balance = $newBalance;
            $lockedFarmer->save();

            PointTransaction::create([
                'user_id' => $lockedFarmer->id,
                'type' => PointTransaction::TYPE_BOOST,
                'points_delta' => -$cost,
                'balance_before' => $currentBalance,
                'balance_after' => $newBalance,
                'reference_type' => 'listing',
                'reference_id' => $lockedListing->id,
                'reason' => "Applied Boost ({$tier}) to listing: {$lockedListing->crop_name}",
                'ip' => $ip,
                'user_agent' => $ua,
                'created_at' => now(),
            ]);

            // Calculate new boost expiration (extend if already boosted into future)
            $startsAt = now();
            $baseTime = ($lockedListing->boost_ends_at && $lockedListing->boost_ends_at->isFuture())
                ? $lockedListing->boost_ends_at
                : now();
            $newEndsAt = $baseTime->copy()->addHours($hours);

            $lockedListing->boost_ends_at = $newEndsAt;
            $lockedListing->save();

            $boost = ListingBoost::create([
                'listing_id' => $lockedListing->id,
                'user_id' => $lockedFarmer->id,
                'type' => 'boost_' . $tier,
                'starts_at' => $startsAt,
                'ends_at' => $newEndsAt,
                'points_spent' => $cost,
                'created_at' => now(),
            ]);

            AuditLogger::log(
                action: 'listing.boosted',
                subject: $boost,
                oldValues: ['boost_ends_at' => $baseTime->toIso8601String()],
                newValues: [
                    'tier' => $tier,
                    'cost' => $cost,
                    'boost_ends_at' => $newEndsAt->toIso8601String(),
                ],
                actor: $lockedFarmer
            );

            return $boost;
        }, 3);

        ListingRankingService::bumpCacheVersion();

        return $boost;
    }

    /**
     * Apply Featured badge to an open listing (7 days by default).
     */
    public function applyFeatured(Listing $listing, User $farmer, int $days = 7, string $ip = '127.0.0.1', ?string $ua = null): ListingBoost
    {
        $boost = DB::transaction(function () use ($listing, $farmer, $days, $ip, $ua) {
            $cost = $this->settings->getFeaturedPricePoints();

            $lockedFarmer = User::where('id', $farmer->id)->lockForUpdate()->firstOrFail();
            $lockedListing = Listing::where('id', $listing->id)->lockForUpdate()->firstOrFail();

            if ($lockedListing->farmer_id !== $lockedFarmer->id) {
                throw new RuntimeException('You can only feature your own listings.');
            }

            if (! $lockedListing->isOpen()) {
                throw new RuntimeException('Only open listings can be featured.');
            }

            $currentBalance = (int) $lockedFarmer->points_balance;
            if ($currentBalance < $cost) {
                throw new RuntimeException("Insufficient Points. Featuring requires {$cost} Points, but you hold {$currentBalance} Points.");
            }

            // Deduct Points
            $newBalance = $currentBalance - $cost;
            $lockedFarmer->points_balance = $newBalance;
            $lockedFarmer->save();

            PointTransaction::create([
                'user_id' => $lockedFarmer->id,
                'type' => PointTransaction::TYPE_FEATURED,
                'points_delta' => -$cost,
                'balance_before' => $currentBalance,
                'balance_after' => $newBalance,
                'reference_type' => 'listing',
                'reference_id' => $lockedListing->id,
                'reason' => "Applied Featured badge ({$days} days) to listing: {$lockedListing->crop_name}",
                'ip' => $ip,
                'user_agent' => $ua,
                'created_at' => now(),
            ]);

            $startsAt = now();
            $baseTime = ($lockedListing->featured_until && $lockedListing->featured_until->isFuture())
                ? $lockedListing->featured_until
                : now();
            $newEndsAt = $baseTime->copy()->addDays($days);

            $lockedListing->is_featured = true;
            $lockedListing->featured_until = $newEndsAt;
            $lockedListing->save();

            $boost = ListingBoost::create([
                'listing_id' => $lockedListing->id,
                'user_id' => $lockedFarmer->id,
                'type' => 'featured',
                'starts_at' => $startsAt,
                'ends_at' => $newEndsAt,
                'points_spent' => $cost,
                'created_at' => now(),
            ]);

            AuditLogger::log(
                action: 'listing.featured',
                subject: $boost,
                oldValues: ['is_featured' => false],
                newValues: [
                    'cost' => $cost,
                    'featured_until' => $newEndsAt->toIso8601String(),
                ],
                actor: $lockedFarmer
            );

            return $boost;
        }, 3);

        ListingRankingService::bumpCacheVersion();

        return $boost;
    }

    /**
     * Apply Urgent badge to an open listing (48 hours by default).
     */
    public function applyUrgent(Listing $listing, User $farmer, int $hours = 48, string $ip = '127.0.0.1', ?string $ua = null): ListingBoost
    {
        $boost = DB::transaction(function () use ($listing, $farmer, $hours, $ip, $ua) {
            $cost = $this->settings->getUrgentPricePoints();

            $lockedFarmer = User::where('id', $farmer->id)->lockForUpdate()->firstOrFail();
            $lockedListing = Listing::where('id', $listing->id)->lockForUpdate()->firstOrFail();

            if ($lockedListing->farmer_id !== $lockedFarmer->id) {
                throw new RuntimeException('You can only mark your own listings as urgent.');
            }

            if (! $lockedListing->isOpen()) {
                throw new RuntimeException('Only open listings can be marked as urgent.');
            }

            $currentBalance = (int) $lockedFarmer->points_balance;
            if ($currentBalance < $cost) {
                throw new RuntimeException("Insufficient Points. Urgent badge requires {$cost} Points, but you hold {$currentBalance} Points.");
            }

            // Deduct Points
            $newBalance = $currentBalance - $cost;
            $lockedFarmer->points_balance = $newBalance;
            $lockedFarmer->save();

            PointTransaction::create([
                'user_id' => $lockedFarmer->id,
                'type' => PointTransaction::TYPE_URGENT,
                'points_delta' => -$cost,
                'balance_before' => $currentBalance,
                'balance_after' => $newBalance,
                'reference_type' => 'listing',
                'reference_id' => $lockedListing->id,
                'reason' => "Applied Urgent badge ({$hours}h) to listing: {$lockedListing->crop_name}",
                'ip' => $ip,
                'user_agent' => $ua,
                'created_at' => now(),
            ]);

            $startsAt = now();
            $baseTime = ($lockedListing->urgent_until && $lockedListing->urgent_until->isFuture())
                ? $lockedListing->urgent_until
                : now();
            $newEndsAt = $baseTime->copy()->addHours($hours);

            $lockedListing->urgent_until = $newEndsAt;
            $lockedListing->save();

            $boost = ListingBoost::create([
                'listing_id' => $lockedListing->id,
                'user_id' => $lockedFarmer->id,
                'type' => 'urgent',
                'starts_at' => $startsAt,
                'ends_at' => $newEndsAt,
                'points_spent' => $cost,
                'created_at' => now(),
            ]);

            AuditLogger::log(
                action: 'listing.urgent',
                subject: $boost,
                oldValues: ['urgent_until' => null],
                newValues: [
                    'cost' => $cost,
                    'urgent_until' => $newEndsAt->toIso8601String(),
                ],
                actor: $lockedFarmer
            );

            return $boost;
        }, 3);

        ListingRankingService::bumpCacheVersion();

        return $boost;
    }

    /**
     * Automatic scheduler task: Expire open listings past their deadline (`ends_at <= now()`).
     * Active bids become lost without revealing winning price.
     */
    public function expireDeadlines(): int
    {
        $expiredCount = 0;

        $expiredListings = Listing::where('status', 'open')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->get();

        foreach ($expiredListings as $listing) {
            DB::transaction(function () use ($listing, &$expiredCount) {
                $locked = Listing::where('id', $listing->id)->lockForUpdate()->first();
                if (! $locked || ! $locked->isOpen()) {
                    return;
                }

                $locked->status = 'completed';
                $locked->save();

                $losingBids = Bid::where('listing_id', $locked->id)
                    ->where('status', Bid::STATUS_ACTIVE)
                    ->lockForUpdate()
                    ->get();

                $alternatives = Listing::where('status', 'open')
                    ->where('id', '!=', $locked->id)
                    ->latest()
                    ->take(6)
                    ->get();

                foreach ($losingBids as $bid) {
                    $bid->status = Bid::STATUS_LOST;
                    $bid->save();

                    $buyer = User::find($bid->buyer_id);
                    if ($buyer) {
                        $buyer->notify(new ListingSoldToHigherBidNotification($locked->fresh(), $alternatives));
                    }
                }

                AuditLogger::log(
                    action: 'listing.deadline_expired',
                    subject: $locked,
                    oldValues: ['status' => 'open'],
                    newValues: ['status' => 'completed', 'bids_closed' => $losingBids->count()]
                );

                $expiredCount++;
            });
        }

        return $expiredCount;
    }

    /**
     * Automatic scheduler task: Cleanup expired promotions (Boosts, Featured, Urgent).
     *
     * @return array{boosts_cleared: int, featured_cleared: int, urgent_cleared: int}
     */
    public function cleanupPromotions(): array
    {
        $now = now();

        // 1. Expired Boosts
        $boostsCleared = Listing::whereNotNull('boost_ends_at')
            ->where('boost_ends_at', '<=', $now)
            ->update(['boost_ends_at' => null]);

        // 2. Expired Featured
        $featuredCleared = Listing::where(function ($q) use ($now) {
            $q->where('is_featured', true)
              ->whereNotNull('featured_until')
              ->where('featured_until', '<=', $now);
        })->update([
            'is_featured' => false,
            'featured_until' => null,
        ]);

        // 3. Expired Urgent
        $urgentCleared = Listing::whereNotNull('urgent_until')
            ->where('urgent_until', '<=', $now)
            ->update(['urgent_until' => null]);

        return [
            'boosts_cleared' => $boostsCleared,
            'featured_cleared' => $featuredCleared,
            'urgent_cleared' => $urgentCleared,
        ];
    }
}
