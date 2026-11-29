<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdCreative extends Model
{
    use HasUlids;

    protected $table = 'ad_creatives';

    protected $fillable = [
        'campaign_id',
        'image_path',
        'width',
        'height',
        'title_si',
        'title_en',
        'title_ta',
        'body_si',
        'body_en',
        'body_ta',
        'cta_type',
        'cta_label_si',
        'cta_label_en',
        'cta_label_ta',
        'target_url',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class, 'campaign_id');
    }

    public function imageUrl(): ?string
    {
        if (empty($this->image_path)) {
            return null;
        }
        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://') || str_starts_with($this->image_path, '/')) {
            return $this->image_path;
        }

        return asset('storage/' . $this->image_path);
    }

    public function localizedTitle(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'si' => $this->title_si ?: $this->title_en,
            'ta' => $this->title_ta ?: $this->title_en,
            default => $this->title_en ?: $this->title_si,
        };
    }

    public function localizedBody(?string $locale = null): string
    {
        return (string) match ($locale ?? app()->getLocale()) {
            'si' => $this->body_si ?: ($this->body_en ?: ''),
            'ta' => $this->body_ta ?: ($this->body_en ?: ''),
            default => $this->body_en ?: ($this->body_si ?: ''),
        };
    }

    public function localizedCtaLabel(?string $locale = null): string
    {
        $fallback = match ($this->cta_type) {
            'whatsapp' => 'WhatsApp',
            'call' => 'Call Now',
            default => 'Learn More',
        };

        return match ($locale ?? app()->getLocale()) {
            'si' => $this->cta_label_si ?: ($this->cta_label_en ?: $fallback),
            'ta' => $this->cta_label_ta ?: ($this->cta_label_en ?: $fallback),
            default => $this->cta_label_en ?: $fallback,
        };
    }
}
