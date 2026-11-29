<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AdCampaign extends Model
{
    use HasUlids;

    protected $table = 'ad_campaigns';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const MOD_PENDING = 'pending_review';
    public const MOD_APPROVED = 'approved';
    public const MOD_REJECTED = 'rejected';

    protected $fillable = [
        'advertiser_id',
        'category',
        'category_registration_no',
        'status',
        'moderation_status',
        'rejection_reason',
        'moderated_by',
        'moderated_at',
        'starts_at',
        'ends_at',
        'weight',
        'frequency_cap_per_session',
        'total_quoted_rs',
        'discount_rs',
        'vat_rs',
        'net_amount_rs',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'moderated_at' => 'datetime',
            'weight' => 'integer',
            'frequency_cap_per_session' => 'integer',
            'total_quoted_rs' => 'decimal:2',
            'discount_rs' => 'decimal:2',
            'vat_rs' => 'decimal:2',
            'net_amount_rs' => 'decimal:2',
        ];
    }

    public function advertiser(): BelongsTo
    {
        return $this->belongsTo(AdAdvertiser::class, 'advertiser_id');
    }

    public function creatives(): HasMany
    {
        return $this->hasMany(AdCreative::class, 'campaign_id');
    }

    public function primaryCreative(): HasOne
    {
        return $this->hasOne(AdCreative::class, 'campaign_id')->latestOfMany('id');
    }

    public function campaignSlots(): HasMany
    {
        return $this->hasMany(AdCampaignSlot::class, 'campaign_id');
    }

    public function slots(): BelongsToMany
    {
        return $this->belongsToMany(AdSlot::class, 'ad_campaign_slots', 'campaign_id', 'slot_id')
            ->withPivot(['status', 'starts_at', 'ends_at']);
    }

    public function target(): HasOne
    {
        return $this->hasOne(AdTarget::class, 'campaign_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(AdInvoice::class, 'campaign_id');
    }

    public function isLiveNow(): bool
    {
        $now = now();

        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_APPROVED], true)
            && $this->moderation_status === self::MOD_APPROVED
            && $this->starts_at !== null && $this->starts_at->lte($now)
            && $this->ends_at !== null && $this->ends_at->gte($now);
    }
}
