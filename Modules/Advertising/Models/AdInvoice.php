<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdInvoice extends Model
{
    use HasUlids;

    protected $table = 'ad_invoices';

    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PAYMENT_REVIEW = 'payment_review';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'invoice_number',
        'campaign_id',
        'advertiser_id',
        'subtotal_rs',
        'discount_rs',
        'vat_rate_pct',
        'vat_rs',
        'total_rs',
        'currency',
        'status',
        'line_items',
        'issued_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_rs' => 'decimal:2',
            'discount_rs' => 'decimal:2',
            'vat_rate_pct' => 'decimal:2',
            'vat_rs' => 'decimal:2',
            'total_rs' => 'decimal:2',
            'line_items' => 'array',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class, 'campaign_id');
    }

    public function advertiser(): BelongsTo
    {
        return $this->belongsTo(AdAdvertiser::class, 'advertiser_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(AdPayment::class, 'invoice_id');
    }
}
