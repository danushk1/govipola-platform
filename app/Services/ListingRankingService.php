<?php

namespace App\Services;

use App\Models\Listing;
use App\Support\LocaleHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ListingRankingService
{
    public const CACHE_VERSION_KEY = 'listings_ranking_version';

    public function __construct(
        protected SettingsService $settings
    ) {}

    public static function cacheVersion(): int
    {
        return (int) Cache::get(self::CACHE_VERSION_KEY, 1);
    }

    public static function bumpCacheVersion(): void
    {
        Cache::forever(self::CACHE_VERSION_KEY, self::cacheVersion() + 1);
    }

    /**
     * Get ranked listings with Boost tier rotation, rank_at DESC ordering,
     * preferred_crop priority, max-2 consecutive farmer interleaving,
     * keyset DB scanning on (rank_at, id), and 60s filter-set caching.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getRankedListings(
        array $filters = [],
        int $perPage = 12,
        int $page = 1,
        ?string $sessionId = null
    ): LengthAwarePaginator {
        $sort = $filters['sort'] ?? 'recommended';
        $resolvedSession = $this->resolveSessionId($sessionId);
        $rotationBucket = $this->currentRotationBucket();
        $rotationSeed = hash('sha256', $resolvedSession . '|' . $rotationBucket);

        $orderedIds = $this->getCachedRankedIds($filters, $perPage, $sort, $rotationSeed);

        $total = count($orderedIds);
        $offset = max(0, ($page - 1) * $perPage);
        $pageIds = array_slice($orderedIds, $offset, $perPage);

        if (empty($pageIds)) {
            $items = new Collection();
        } else {
            $models = Listing::with(['farmer:id,name,shop_slug,district,city', 'images', 'crop'])
                ->whereIn('id', $pageIds)
                ->get()
                ->keyBy('id');

            $items = collect($pageIds)
                ->map(fn ($id) => $models->get($id))
                ->filter()
                ->values();
        }

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }

    /**
     * Keyset cursor pagination helper for direct cursor-based callers on (rank_at, id).
     *
     * @param  array<string, mixed>  $filters
     * @return array{items: Collection<int, Listing>, next_cursor: ?string, has_more: bool}
     */
    public function getKeysetCursorListings(
        array $filters = [],
        int $perPage = 12,
        ?string $cursor = null
    ): array {
        $query = $this->buildBaseOpenQuery($filters);
        $decoded = self::decodeCursor($cursor);

        if ($decoded !== null) {
            [$cursorRankAt, $cursorId] = $decoded;
            $query->where(function (Builder $sub) use ($cursorRankAt, $cursorId) {
                $sub->where('rank_at', '<', $cursorRankAt)
                    ->orWhere(function (Builder $tie) use ($cursorRankAt, $cursorId) {
                        $tie->where('rank_at', '=', $cursorRankAt)
                            ->where('id', '<', $cursorId);
                    });
            });
        }

        $rows = $query
            ->with(['farmer:id,name,shop_slug,district,city', 'images', 'crop'])
            ->orderByDesc('rank_at')
            ->orderByDesc('id')
            ->limit($perPage + 1)
            ->get();

        $hasMore = $rows->count() > $perPage;
        $items = $hasMore ? $rows->take($perPage)->values() : $rows->values();

        $nextCursor = null;
        if ($hasMore && $items->isNotEmpty()) {
            $last = $items->last();
            $nextCursor = self::encodeCursor(
                $last->rank_at?->format('Y-m-d H:i:s') ?? now()->format('Y-m-d H:i:s'),
                (string) $last->id
            );
        }

        return [
            'items' => $items,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
        ];
    }

    /**
     * Approximate 1-based rank position for an open listing in default recommended order (cached 60s).
     */
    public function getListingRankPosition(Listing $listing, ?string $sessionId = null, int $perPage = 12): ?int
    {
        if (! $listing->isOpen()) {
            return null;
        }

        $resolvedSession = $this->resolveSessionId($sessionId);
        $rotationBucket = $this->currentRotationBucket();
        $rotationSeed = hash('sha256', $resolvedSession . '|' . $rotationBucket);

        $orderedIds = $this->getCachedRankedIds(['sort' => 'recommended'], $perPage, 'recommended', $rotationSeed);
        $idx = array_search((string) $listing->id, $orderedIds, true);

        return $idx === false ? null : ($idx + 1);
    }

    public static function encodeCursor(string $rankAt, string $id): string
    {
        return rtrim(strtr(base64_encode($rankAt . '|' . $id), '+/', '-_'), '=');
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    public static function decodeCursor(?string $cursor): ?array
    {
        if (empty($cursor)) {
            return null;
        }

        $padded = str_pad(strtr($cursor, '-_', '+/'), strlen($cursor) % 4 === 0 ? strlen($cursor) : strlen($cursor) + (4 - strlen($cursor) % 4), '=');
        $raw = base64_decode($padded, true);
        if ($raw === false || ! str_contains($raw, '|')) {
            return null;
        }

        [$rankAt, $id] = explode('|', $raw, 2);
        if ($rankAt === '' || $id === '') {
            return null;
        }

        return [$rankAt, $id];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    protected function getCachedRankedIds(array $filters, int $perPage, string $sort, string $rotationSeed): array
    {
        $normalizedFilters = $filters;
        ksort($normalizedFilters);

        $cacheKey = 'marketplace_ranked_ids_v' . self::cacheVersion() . '_' . md5((string) json_encode([
            'filters' => $normalizedFilters,
            'sort' => $sort,
            'per_page' => $perPage,
            'seed' => $sort === 'recommended' ? $rotationSeed : 'static',
        ]));

        return Cache::remember($cacheKey, 60, function () use ($filters, $perPage, $sort, $rotationSeed) {
            return $this->computeRankedListingIds($filters, $perPage, $sort, $rotationSeed);
        });
    }

    protected function resolveSessionId(?string $sessionId = null): string
    {
        if (! empty($sessionId)) {
            return $sessionId;
        }

        try {
            if (request()->hasSession()) {
                return (string) request()->session()->getId();
            }
        } catch (\Throwable) {
            // Fall through to deterministic fallback in CLI/headless contexts
        }

        return (string) (request()->ip() ?? 'cli');
    }

    protected function currentRotationBucket(): int
    {
        $minutes = $this->settings->getBoostRotationMinutes();
        return (int) floor(now()->timestamp / max(60, $minutes * 60));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function buildBaseOpenQuery(array $filters): Builder
    {
        $query = Listing::query()->where('status', 'open');

        if (! empty($filters['q'])) {
            $q = '%' . trim((string) $filters['q']) . '%';
            $query->where(function (Builder $b) use ($q) {
                $b->where('crop_name', 'like', $q)
                    ->orWhere('title', 'like', $q)
                    ->orWhere('city', 'like', $q)
                    ->orWhere('district', 'like', $q)
                    ->orWhere('description', 'like', $q);
            });
        }

        if (! empty($filters['vertical']) && in_array($filters['vertical'], ['produce', 'vehicles'], true)) {
            $query->where('vertical', $filters['vertical']);
        }

        if (! empty($filters['category_slug'])) {
            $slug = (string) $filters['category_slug'];
            $query->where(function (Builder $b) use ($slug) {
                $b->where('category_slug', $slug);

                $cropCategoryMap = [
                    'vegetables' => ['vegetables'],
                    'fruits' => ['fruits'],
                    'paddy' => ['paddy', 'grains'],
                    'other-crops' => ['other', 'other-crops', 'spices', 'grains'],
                ];

                if (isset($cropCategoryMap[$slug])) {
                    $mapped = $cropCategoryMap[$slug];
                    $b->orWhereHas('crop', fn (Builder $c) => $c->whereIn('category', $mapped));
                }
            });
        }

        if (! empty($filters['district'])) {
            $query->where('district', $filters['district']);
        }

        if (! empty($filters['crop'])) {
            $query->where('crop_name', $filters['crop']);
        }

        if (! empty($filters['selling_mode'])) {
            $query->where('selling_mode', $filters['selling_mode']);
        }

        if (! empty($filters['quality_grade'])) {
            $query->where('quality_grade', $filters['quality_grade']);
        }

        return $query;
    }

    /**
     * Compute ranked listing IDs according to the rank_at + Bump + Boost rotation rules.
     *
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    protected function computeRankedListingIds(array $filters, int $perPage, string $sort, string $rotationSeed): array
    {
        $baseQuery = $this->buildBaseOpenQuery($filters);

        if ($sort === 'newest') {
            return (clone $baseQuery)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
        }

        if ($sort === 'ending_soon') {
            return (clone $baseQuery)
                ->orderByRaw('CASE WHEN ends_at IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('ends_at', 'asc')
                ->orderByDesc('rank_at')
                ->orderByDesc('id')
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
        }

        if ($sort === 'most_bids') {
            return (clone $baseQuery)
                ->orderByDesc('bids_count')
                ->orderByDesc('rank_at')
                ->orderByDesc('id')
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
        }

        if ($sort === 'nearest' && ! empty($filters['user_district'])) {
            return (clone $baseQuery)
                ->orderByRaw('CASE WHEN district = ? THEN 0 ELSE 1 END ASC', [$filters['user_district']])
                ->orderByDesc('rank_at')
                ->orderByDesc('id')
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
        }

        if ($sort === 'rank') {
            return $this->fetchKeysetOrderedListings($baseQuery, false)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
        }

        /* ---------------------------------------------------------------------- */
        /* Default Recommended Sort:                                              */
        /* Tier 1 = Active Boost (hash rotation per session + rotation window)    */
        /* Tier 2 = Other open listings via keyset (rank_at DESC, id DESC)        */
        /*          (with preferred_crop matches prioritized inside Tier 2)       */
        /* ---------------------------------------------------------------------- */
        $now = now();

        $tier1Boosted = (clone $baseQuery)
            ->whereNotNull('boost_ends_at')
            ->where('boost_ends_at', '>', $now)
            ->get(['id', 'farmer_id', 'crop_id', 'crop_name', 'rank_at', 'boost_ends_at']);

        // Order Tier 1 strictly by rotation seed hash(session_id + floor(now / boost_rotation_minutes))
        $tier1Ordered = $tier1Boosted
            ->sort(function (Listing $a, Listing $b) use ($rotationSeed) {
                $hashA = hash('sha256', $rotationSeed . ':' . $a->id);
                $hashB = hash('sha256', $rotationSeed . ':' . $b->id);
                return $hashA <=> $hashB ?: ((string) $a->id <=> (string) $b->id);
            })
            ->values()
            ->all();

        // Fetch Tier 2 via keyset pagination on (rank_at DESC, id DESC)
        $tier2Query = (clone $baseQuery)->where(function (Builder $q) use ($now) {
            $q->whereNull('boost_ends_at')
                ->orWhere('boost_ends_at', '<=', $now);
        });

        $tier2Listings = $this->fetchKeysetOrderedListings($tier2Query, true);

        // Preferred crop personalization inside Tier 2 (still ordered by rank_at DESC, id DESC)
        $preferredCrop = trim((string) ($filters['preferred_crop'] ?? $filters['interest'] ?? ''));
        if ($preferredCrop !== '' && $tier2Listings->isNotEmpty()) {
            $tier2Listings->loadMissing('crop:id,slug,name_en,name_si,name_ta');
            $preferredEn = LocaleHelper::cropName($preferredCrop, 'en');

            [$matching, $nonMatching] = $tier2Listings->partition(function (Listing $listing) use ($preferredCrop, $preferredEn) {
                if (strcasecmp((string) $listing->crop_name, $preferredCrop) === 0) {
                    return true;
                }
                if (strcasecmp(LocaleHelper::cropName($listing->crop_name, 'en', $listing->crop), $preferredEn) === 0) {
                    return true;
                }
                if ($listing->crop) {
                    return strcasecmp((string) $listing->crop->slug, $preferredCrop) === 0
                        || strcasecmp((string) $listing->crop->name_en, $preferredCrop) === 0
                        || strcasecmp((string) $listing->crop->name_si, $preferredCrop) === 0
                        || strcasecmp((string) $listing->crop->name_ta, $preferredCrop) === 0;
                }
                return false;
            });

            $tier2Ordered = $matching->concat($nonMatching)->values()->all();
        } else {
            $tier2Ordered = $tier2Listings->values()->all();
        }

        if (empty($tier1Ordered) && empty($tier2Ordered)) {
            return [];
        }

        $merged = $this->mergeWithCapAndFarmerInterleave($tier1Ordered, $tier2Ordered, max(1, $perPage));

        return array_map(fn (Listing $item) => (string) $item->id, $merged);
    }

    /**
     * Stream open listings using keyset pagination on (rank_at DESC, id DESC) to avoid OFFSET scans.
     *
     * @return Collection<int, Listing>
     */
    protected function fetchKeysetOrderedListings(Builder $baseQuery, bool $withCropRelation = false): EloquentCollection
    {
        $chunkSize = 200;
        $collected = new EloquentCollection();
        $cursorRankAt = null;
        $cursorId = null;

        do {
            $chunkQuery = clone $baseQuery;
            if ($cursorRankAt !== null && $cursorId !== null) {
                $chunkQuery->where(function (Builder $sub) use ($cursorRankAt, $cursorId) {
                    $sub->where('rank_at', '<', $cursorRankAt)
                        ->orWhere(function (Builder $tie) use ($cursorRankAt, $cursorId) {
                            $tie->where('rank_at', '=', $cursorRankAt)
                                ->where('id', '<', $cursorId);
                        });
                });
            }

            $chunk = $chunkQuery
                ->orderByDesc('rank_at')
                ->orderByDesc('id')
                ->limit($chunkSize)
                ->get(['id', 'farmer_id', 'crop_id', 'crop_name', 'rank_at', 'boost_ends_at']);

            if ($chunk->isEmpty()) {
                break;
            }

            foreach ($chunk as $row) {
                $collected->push($row);
            }

            $last = $chunk->last();
            $cursorRankAt = $last->rank_at?->format('Y-m-d H:i:s');
            $cursorId = (string) $last->id;
        } while ($chunk->count() === $chunkSize && $cursorRankAt !== null);

        return $collected;
    }

    /**
     * Merge Tier 1 (boosted) and Tier 2 (rank_at DESC) page-by-page:
     * - Boosted share never exceeds 40% of each page while Tier 2 items remain.
     * - No farmer appears more than 2 consecutive times anywhere in the stream.
     *
     * @param  list<Listing>  $tier1
     * @param  list<Listing>  $tier2
     * @return list<Listing>
     */
    protected function mergeWithCapAndFarmerInterleave(array $tier1, array $tier2, int $perPage): array
    {
        $maxBoostPerPage = (int) floor($perPage * 0.4);
        $total = count($tier1) + count($tier2);
        $result = [];

        while (count($result) < $total) {
            $pageBoostUsed = 0;
            $pageItemsAdded = 0;

            while ($pageItemsAdded < $perPage && (count($tier1) > 0 || count($tier2) > 0)) {
                $picked = null;

                // Try Tier 1 first if under the 40% cap for this page
                if ($maxBoostPerPage > 0 && $pageBoostUsed < $maxBoostPerPage && count($tier1) > 0) {
                    $pickedIndex = $this->findFirstSafeFarmerIndex($tier1, $result);
                    if ($pickedIndex !== null) {
                        $picked = $tier1[$pickedIndex];
                        array_splice($tier1, $pickedIndex, 1);
                        $pageBoostUsed++;
                    }
                }

                // Otherwise pick from Tier 2 preserving rank_at order while respecting farmer <= 2 cap
                if ($picked === null && count($tier2) > 0) {
                    $pickedIndex = $this->findFirstSafeFarmerIndex($tier2, $result);
                    if ($pickedIndex !== null) {
                        $picked = $tier2[$pickedIndex];
                        array_splice($tier2, $pickedIndex, 1);
                    }
                }

                // If Tier 2 had no valid non-repeating farmer item, try Tier 1 only if Tier 2 is empty (or still under cap)
                if ($picked === null && count($tier2) === 0 && count($tier1) > 0) {
                    $pickedIndex = $this->findFirstSafeFarmerIndex($tier1, $result);
                    if ($pickedIndex !== null) {
                        $picked = $tier1[$pickedIndex];
                        array_splice($tier1, $pickedIndex, 1);
                        $pageBoostUsed++;
                    }
                }

                // Fallback when one farmer owns all remaining listings: shift next item and backfill safely
                if ($picked === null) {
                    if (count($tier2) > 0) {
                        $picked = array_shift($tier2);
                    } elseif (count($tier1) > 0) {
                        $picked = array_shift($tier1);
                        $pageBoostUsed++;
                    }
                    if ($picked !== null) {
                        $this->insertAtValidBackSlot($result, $picked);
                        $pageItemsAdded++;
                        continue;
                    }
                    break;
                }

                $result[] = $picked;
                $pageItemsAdded++;
            }
        }

        return $result;
    }

    /**
     * Find the index of the first item in $pool that will not create 3 consecutive listings from the same farmer.
     *
     * @param  list<Listing>  $pool
     * @param  list<Listing>  $result
     */
    protected function findFirstSafeFarmerIndex(array $pool, array $result): ?int
    {
        $len = count($result);
        if ($len < 2) {
            return 0;
        }

        $prev1 = $result[$len - 1]->farmer_id;
        $prev2 = $result[$len - 2]->farmer_id;

        foreach ($pool as $idx => $item) {
            if (! ($prev1 === $prev2 && $item->farmer_id === $prev1)) {
                return $idx;
            }
        }

        return null;
    }

    /**
     * Backfill a listing into the latest index where it does not violate max-2 consecutive farmer rule.
     *
     * @param  list<Listing>  $result
     */
    protected function insertAtValidBackSlot(array &$result, Listing $candidate): void
    {
        $len = count($result);
        for ($i = $len; $i >= 0; $i--) {
            $left1 = $i > 0 ? $result[$i - 1]->farmer_id : null;
            $left2 = $i > 1 ? $result[$i - 2]->farmer_id : null;
            $right1 = $i < $len ? $result[$i]->farmer_id : null;
            $right2 = $i + 1 < $len ? $result[$i + 1]->farmer_id : null;

            $c = $candidate->farmer_id;
            $okLeft = ! ($left1 === $c && $left2 === $c);
            $okMid = ! ($left1 === $c && $right1 === $c);
            $okRight = ! ($right1 === $c && $right2 === $c);

            if ($okLeft && $okMid && $okRight) {
                array_splice($result, $i, 0, [$candidate]);
                return;
            }
        }

        $result[] = $candidate;
    }
}
