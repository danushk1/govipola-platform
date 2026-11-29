<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_en',
        'name_si',
        'name_ta',
        'province',
        'lat',
        'lng',
        'nearby',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'nearby' => 'array',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
        ];
    }
}
