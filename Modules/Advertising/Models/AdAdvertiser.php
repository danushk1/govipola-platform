<?php

namespace Modules\Advertising\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class AdAdvertiser extends Authenticatable
{
    use HasUlids;

    protected $table = 'ad_advertisers';

    protected $fillable = [
        'user_id',
        'business_name',
        'contact_name',
        'contact_phone',
        'contact_email',
        'address',
        'br_number',
        'password',
        'phone_verified_at',
        'terms_version_accepted',
        'terms_accepted_at',
        'is_trusted_auto_approve',
        'payment_method_override',
        'custom_discount_pct',
        'custom_price_override_rs',
        'free_trial_days',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'phone_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'is_trusted_auto_approve' => 'boolean',
            'custom_discount_pct' => 'decimal:2',
            'custom_price_override_rs' => 'decimal:2',
            'free_trial_days' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(AdCampaign::class, 'advertiser_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(AdInvoice::class, 'advertiser_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(AdPayment::class, 'advertiser_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getIsBannedAttribute(): bool
    {
        return $this->status !== 'active';
    }

    public function getPhoneAttribute(): ?string
    {
        return $this->contact_phone;
    }
}
