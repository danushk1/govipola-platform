<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketPrice extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'market_location',
        'crop_name',
        'wholesale_price_min',
        'wholesale_price_max',
        'price_date',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'wholesale_price_min' => 'decimal:2',
            'wholesale_price_max' => 'decimal:2',
            'price_date' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function localizedCropName(?string $locale = null): string
    {
        return \App\Support\LocaleHelper::cropName($this->crop_name, $locale);
    }
}
