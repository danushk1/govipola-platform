<?php

namespace Modules\Advertising\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdPayment extends Model
{
    use HasUlids;

    protected $table = 'ad_payments';

    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_PAYHERE = 'payhere';

    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PAYMENT_REVIEW = 'payment_review';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'invoice_id',
        'advertiser_id',
        'method',
        'reference',
        'amount_rs',
        'slip_path',
        'gateway_ref',
        'idempotency_key',
        'status',
        'rejection_reason',
        'approved_by',
        'approved_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount_rs' => 'decimal:2',
            'approved_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(AdInvoice::class, 'invoice_id');
    }

    public function advertiser(): BelongsTo
    {
        return $this->belongsTo(AdAdvertiser::class, 'advertiser_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
