<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdSlot extends Model
{
    protected $table = 'ad_slots';

    protected $fillable = [
        'key',
        'label_si',
        'label_en',
        'label_ta',
        'format',
        'width',
        'height',
        'max_concurrent_ads',
        'rotation_mode',
        'price_day_rs',
        'price_week_rs',
        'price_month_rs',
        'min_days',
        'max_days',
        'page_types',
        'device',
        'feed_interval_n',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'max_concurrent_ads' => 'integer',
            'price_day_rs' => 'decimal:2',
            'price_week_rs' => 'decimal:2',
            'price_month_rs' => 'decimal:2',
            'min_days' => 'integer',
            'max_days' => 'integer',
            'page_types' => 'array',
            'feed_interval_n' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    public function campaignSlots(): HasMany
    {
        return $this->hasMany(AdCampaignSlot::class, 'slot_id');
    }

    public function labelForLocale(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'si' => $this->label_si ?: $this->label_en,
            'ta' => $this->label_ta ?: $this->label_en,
            default => $this->label_en,
        };
    }
}
