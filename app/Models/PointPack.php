<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PointPack extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'points',
        'price_rs',
        'is_active',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'price_rs' => 'decimal:2',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }
}
