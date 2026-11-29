<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bid extends Model
{
    use HasFactory, HasUlids;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_WON = 'won';
    public const STATUS_LOST = 'lost';
    public const STATUS_REJECTED_FAKE = 'rejected_fake';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'listing_id',
        'buyer_id',
        'requested_quantity_kg',
        'bid_amount_per_kg',
        'status',
        'idempotency_key',
        'reject_reason',
        'accepted_at',
        'rejected_at',
    ];

    /**
     * Strictly hide raw bid amount from accidental JSON/array serialization.
     * All client exposure must pass through authorized API Resources:
     * - PublicBidResource (masked)
     * - OwnBidResource (visible to own bidder)
     * - FarmerBidResource (unmasked to listing owner)
     */
    protected $hidden = [
        'bid_amount_per_kg',
    ];

    protected function casts(): array
    {
        return [
            'requested_quantity_kg' => 'decimal:2',
            'bid_amount_per_kg' => 'decimal:2',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isWon(): bool
    {
        return $this->status === self::STATUS_WON;
    }

    public function totalValue(): float
    {
        return (float) $this->bid_amount_per_kg * (float) $this->requested_quantity_kg;
    }
}
