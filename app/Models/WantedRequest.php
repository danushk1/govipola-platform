<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WantedRequest extends Model
{
    use HasFactory, HasUlids;

    public const STATUS_OPEN = 'open';
    public const STATUS_FULFILLED = 'fulfilled';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'buyer_id',
        'crop_name',
        'district',
        'quantity_kg',
        'target_price_per_kg',
        'needed_by',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'quantity_kg' => 'decimal:2',
            'target_price_per_kg' => 'decimal:2',
            'needed_by' => 'date',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(WantedOffer::class, 'wanted_request_id')->with('farmer');
    }

    public function localizedCropName(?string $locale = null): string
    {
        return \App\Support\LocaleHelper::cropName($this->crop_name, $locale);
    }
}
