<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Listing extends Model
{
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = [
        'farmer_id',
        'vertical',
        'category_slug',
        'crop_id',
        'crop_name',
        'title',
        'district',
        'city',
        'selling_mode',
        'total_quantity_kg',
        'available_quantity_kg',
        'min_order_kg',
        'quality_grade',
        'base_price_per_kg',
        'asking_price_rs',
        'is_negotiable',
        'description',
        'vehicle_specs',
        'ends_at',
        'harvest_date',
        'harvested_at',
        'is_organic',
        'organic_verified_at',
        'status',
        'boost_ends_at',
        'rank_at',
        'last_free_bump_at',
        'bump_count',
        'is_featured',
        'featured_until',
        'urgent_until',
        'bids_count',
        'used_paid_slot',
    ];

    protected function casts(): array
    {
        return [
            'total_quantity_kg' => 'decimal:2',
            'available_quantity_kg' => 'decimal:2',
            'min_order_kg' => 'decimal:2',
            'base_price_per_kg' => 'decimal:2',
            'asking_price_rs' => 'decimal:2',
            'is_negotiable' => 'boolean',
            'vehicle_specs' => 'array',
            'is_featured' => 'boolean',
            'is_organic' => 'boolean',
            'used_paid_slot' => 'boolean',
            'ends_at' => 'datetime',
            'harvest_date' => 'date',
            'harvested_at' => 'datetime',
            'organic_verified_at' => 'datetime',
            'boost_ends_at' => 'datetime',
            'rank_at' => 'datetime',
            'last_free_bump_at' => 'datetime',
            'bump_count' => 'integer',
            'featured_until' => 'datetime',
            'urgent_until' => 'datetime',
            'bids_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Listing $listing) {
            if ($listing->rank_at === null) {
                $listing->rank_at = now();
            }
            if ($listing->bump_count === null) {
                $listing->bump_count = 0;
            }
        });
    }

    /**
     * Scope to listings that are truly active, not expired, and not sold out
     * (used for homepage and public marketplace feeds).
     */
    public function scopeActivePublic(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query
            ->where('status', 'open')
            ->where(function ($q) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->where(function ($q) {
                $q->where('vertical', 'vehicles')
                    ->orWhere('available_quantity_kg', '>', 0);
            });
    }

    /**
     * Scope to listings that have ended/expired or been sold/closed
     * (shown in a dedicated Admin tab for review, editing, or deletion).
     */
    public function scopeEndedOrSold(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where(function ($q) {
            $q->where('status', '!=', 'open')
                ->orWhere(function ($expired) {
                    $expired->whereNotNull('ends_at')
                        ->where('ends_at', '<=', now());
                })
                ->orWhere(function ($soldOut) {
                    $soldOut->where('vertical', '!=', 'vehicles')
                        ->where('available_quantity_kg', '<=', 0);
                });
        });
    }

    public function isUpcomingHarvest(): bool
    {
        return $this->harvest_date !== null && $this->harvest_date->isFuture();
    }

    public function isHarvestedToday(): bool
    {
        return $this->harvested_at !== null && $this->harvested_at->greaterThanOrEqualTo(now()->subHours(24));
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ListingComment::class, 'listing_id')->whereNull('parent_id')->with(['user', 'replies.user']);
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }

    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class, 'crop_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class, 'listing_id')->orderBy('sort');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'listing_id');
    }

    public function activeBids(): HasMany
    {
        return $this->bids()
            ->where('status', 'active')
            ->orderByDesc('bid_amount_per_kg')
            ->orderByDesc('requested_quantity_kg')
            ->orderBy('created_at');
    }

    public function boosts(): HasMany
    {
        return $this->hasMany(ListingBoost::class, 'listing_id');
    }

    public function bumps(): HasMany
    {
        return $this->hasMany(ListingBump::class, 'listing_id');
    }

    public function isExpired(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    public function nextFreeBumpAt(int $cooldownHours = 12): ?Carbon
    {
        if ($this->last_free_bump_at === null) {
            return null;
        }

        return $this->last_free_bump_at->copy()->addHours(max(1, min(168, $cooldownHours)));
    }

    public function isVehicle(): bool
    {
        return ($this->vertical ?? 'produce') === 'vehicles';
    }

    public function localizedListingTitle(?string $locale = null): string
    {
        if ($this->isVehicle() && ! empty($this->title)) {
            return (string) $this->title;
        }

        return $this->localizedCropName($locale);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFullOnly(): bool
    {
        return $this->selling_mode === 'full_only';
    }

    public function isPartialAllowed(): bool
    {
        return $this->selling_mode === 'partial_allowed';
    }

    public function primaryImagePath(): ?string
    {
        return $this->images->first()?->path;
    }

    public static function resolveImageUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }
        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }
        return asset('storage/' . $path);
    }

    /**
     * Return all displayable gallery image URLs for multi-photo products.
     *
     * @return list<string>
     */
    public function galleryImageUrls(): array
    {
        $urls = $this->images
            ->pluck('path')
            ->filter()
            ->map(fn (string $path) => self::resolveImageUrl($path))
            ->values()
            ->all();

        if (! empty($urls)) {
            return $urls;
        }

        return [$this->displayImageUrl()];
    }

    /**
     * Resolve localized crop name when English, Sinhala, or Tamil is selected.
     */
    public function localizedCropName(?string $locale = null): string
    {
        $crop = $this->relationLoaded('crop') ? $this->crop : null;

        return \App\Support\LocaleHelper::cropName($this->crop_name, $locale, $crop);
    }

    /**
     * Resolves displayable primary image URL with intelligent SVG fallback.
     */
    public function displayImageUrl(): string
    {
        $primary = $this->images->first()?->path;
        if (! empty($primary)) {
            return self::resolveImageUrl($primary);
        }

        if ($this->isVehicle()) {
            return match ($this->category_slug) {
                'tractors' => asset('images/vehicles/tractor-mf240.webp'),
                'lorries' => asset('images/vehicles/lorry-isuzu.webp'),
                'pickups' => asset('images/vehicles/pickup-bolero.webp'),
                'three-wheelers' => asset('images/vehicles/threewheeler-bajaj.webp'),
                default => asset('images/tiles/vehicles-tile.webp'),
            };
        }

        $crop = mb_strtolower(trim($this->crop_name ?? ''));

        if (str_contains($crop, 'carrot') || str_contains($crop, 'කැරට්') || str_contains($crop, 'கேරට්') || str_contains($crop, 'கேரட்')) {
            return asset('images/crops/carrot.webp');
        }
        if (str_contains($crop, 'cabbage') || str_contains($crop, 'ගෝවා') || str_contains($crop, 'முட்டைக்கோஸ்')) {
            return asset('images/crops/cabbage.webp');
        }
        if (str_contains($crop, 'tomato') || str_contains($crop, 'තක්කාලි') || str_contains($crop, 'தக்காளி')) {
            return asset('images/crops/tomato.webp');
        }
        if (str_contains($crop, 'potato') || str_contains($crop, 'අල') || str_contains($crop, 'உருளைக்கிழங்கு')) {
            return asset('images/crops/harvest-default.webp');
        }
        if (str_contains($crop, 'leek') || str_contains($crop, 'ලීක්ස්') || str_contains($crop, 'லீக்ஸ்')) {
            return asset('images/crops/cabbage.webp');
        }
        if (str_contains($crop, 'pumpkin') || str_contains($crop, 'වට්ටක්කා') || str_contains($crop, 'பூசணிக்காய்')) {
            return asset('images/crops/harvest-default.webp');
        }
        if (str_contains($crop, 'brinjal') || str_contains($crop, 'eggplant') || str_contains($crop, 'වම්බටු') || str_contains($crop, 'கத்தரிக்காய்')) {
            return asset('images/crops/harvest-default.webp');
        }
        if (str_contains($crop, 'onion') || str_contains($crop, 'ළූණු') || str_contains($crop, 'ලොකු ළූණු') || str_contains($crop, 'வெங்காயம்')) {
            return asset('images/crops/onion.webp');
        }
        if (str_contains($crop, 'chilli') || str_contains($crop, 'chili') || str_contains($crop, 'මිරිස්') || str_contains($crop, 'මිளகாய்')) {
            return asset('images/crops/chilli.webp');
        }

        return asset('images/crops/harvest-default.webp');
    }

    public function isNew(): bool
    {
        return $this->created_at !== null && $this->created_at->diffInHours(now()) < 6;
    }

    public function isFeatured(): bool
    {
        return (bool) $this->is_featured || ($this->featured_until !== null && $this->featured_until->isFuture());
    }

    public function isBoosted(): bool
    {
        return $this->boost_ends_at !== null && $this->boost_ends_at->isFuture();
    }

    public function getTitleAttribute(?string $value = null): string
    {
        if (! empty($value)) {
            return $value;
        }

        return $this->crop_name ?? 'Harvest Listing';
    }

    public function isUrgent(): bool
    {
        return ($this->urgent_until !== null && $this->urgent_until->isFuture())
            || ($this->ends_at !== null && $this->ends_at->isFuture() && $this->ends_at->diffInHours(now()) <= 24);
    }
}
