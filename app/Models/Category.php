<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = 'categories';

    protected $fillable = [
        'slug',
        'parent_slug',
        'vertical',
        'name_en',
        'name_si',
        'name_ta',
        'icon_name',
        'image_path',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function localizedName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return match ($locale) {
            'si' => $this->name_si ?: $this->name_en,
            'ta' => $this->name_ta ?: $this->name_en,
            default => $this->name_en,
        };
    }
}
