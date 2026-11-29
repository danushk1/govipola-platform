<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Crop extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_en',
        'name_si',
        'name_ta',
        'slug',
        'category',
        'seo_title',
        'seo_description',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::creating(function ($crop) {
            if (empty($crop->slug) && !empty($crop->name_en)) {
                $crop->slug = \Illuminate\Support\Str::slug($crop->name_en);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
