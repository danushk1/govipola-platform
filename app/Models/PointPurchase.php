<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointPurchase extends Model
{
    use HasFactory, HasUlids;

    public const GATEWAY_PAYHERE = 'payhere';
    public const GATEWAY_BANK_SLIP = 'bank_slip';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'pack_id',
        'gateway',
        'status',
        'amount_rs',
        'points',
        'gateway_ref',
        'slip_path',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'amount_rs' => 'decimal:2',
            'points' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pack(): BelongsTo
    {
        return $this->belongsTo(PointPack::class, 'pack_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function hasActiveSlipFile(): bool
    {
        return ! empty($this->slip_path);
    }

    public function isPdfSlip(): bool
    {
        return $this->slip_path && str_ends_with(strtolower($this->slip_path), '.pdf');
    }

    public function slipPublicUrl(): ?string
    {
        if (empty($this->slip_path)) {
            return null;
        }
        return asset('storage/' . ltrim($this->slip_path, '/'));
    }
}
