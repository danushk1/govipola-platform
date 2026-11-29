<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Model;

class AdPolicy extends Model
{
    protected $table = 'ad_policies';

    protected $fillable = [
        'slug',
        'version',
        'title_si',
        'title_en',
        'title_ta',
        'terms_body_si',
        'terms_body_en',
        'terms_body_ta',
        'prohibited_categories',
        'category_required_fields',
        'domain_blocklist',
        'max_active_ads_per_advertiser',
        'default_frequency_cap_per_session',
        'ad_label_si',
        'ad_label_en',
        'ad_label_ta',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'prohibited_categories' => 'array',
            'category_required_fields' => 'array',
            'domain_blocklist' => 'array',
            'max_active_ads_per_advertiser' => 'integer',
            'default_frequency_cap_per_session' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function labelForLocale(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'si' => $this->ad_label_si ?: 'දැන්වීම',
            'ta' => $this->ad_label_ta ?: 'விளம்பரம்',
            default => $this->ad_label_en ?: 'Ad',
        };
    }

    public function termsBodyForLocale(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'si' => $this->terms_body_si ?: $this->terms_body_en,
            'ta' => $this->terms_body_ta ?: $this->terms_body_en,
            default => $this->terms_body_en,
        };
    }
}
