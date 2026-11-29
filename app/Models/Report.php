<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED_BAN = 'confirmed_ban';
    public const STATUS_DISMISSED = 'dismissed';

    public const REASON_FAKE_DETAILS = 'fake_details';
    public const REASON_NON_RESPONSIVE = 'non_responsive';
    public const REASON_REFUSING_PAYMENT = 'refusing_payment';
    public const REASON_OTHER = 'other';

    protected $fillable = [
        'bid_id',
        'farmer_id',
        'buyer_id',
        'reason',
        'details',
        'status',
        'moderator_id',
        'decided_at',
        'moderator_notes',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    public function bid(): BelongsTo
    {
        return $this->belongsTo(Bid::class, 'bid_id');
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }
}
