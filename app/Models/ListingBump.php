<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class ListingBump extends Model
{
    use HasFactory;

    public $timestamps = false;

    public const TYPE_FREE = 'free';
    public const TYPE_PAID = 'paid';
    public const TYPE_ACTIVITY = 'activity';
    public const TYPE_ADMIN_RESET = 'admin_reset';

    protected $fillable = [
        'listing_id',
        'farmer_id',
        'type',
        'points_spent',
        'rank_at_before',
        'rank_at_after',
        'idempotency_key',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'points_spent' => 'integer',
            'rank_at_before' => 'datetime',
            'rank_at_after' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Strictly append-only bump audit ledger.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('Security violation: ListingBump records are append-only and immutable.');
        });

        static::deleting(function () {
            throw new RuntimeException('Security violation: ListingBump records are append-only and immutable.');
        });
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }
}
