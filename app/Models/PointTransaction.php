<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class PointTransaction extends Model
{
    use HasFactory;

    public $timestamps = false;

    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_FREE_TRIAL = 'free_trial';
    public const TYPE_BID = 'bid';
    public const TYPE_SLOT = 'slot';
    public const TYPE_BOOST = 'boost';
    public const TYPE_BUMP = 'bump';
    public const TYPE_FEATURED = 'featured';
    public const TYPE_URGENT = 'urgent';
    public const TYPE_ADMIN_ADJUST = 'admin_adjust';
    public const TYPE_REFERRAL_BONUS = 'referral_bonus';
    public const TYPE_WANTED_POST = 'wanted_post';
    public const TYPE_RELIST = 'relist';

    protected $fillable = [
        'user_id',
        'type',
        'points_delta',
        'balance_before',
        'balance_after',
        'reference_type',
        'reference_id',
        'reason',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'points_delta' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The model is strictly append-only.
     * Blocks updates and deletes at the ORM level.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('Security violation: Point ledger is immutable. Update forbidden.');
        });

        static::deleting(function () {
            throw new RuntimeException('Security violation: Point ledger is immutable. Delete forbidden.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
