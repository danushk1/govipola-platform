<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Model;

class AdPriceRule extends Model
{
    protected $table = 'ad_price_rules';

    protected $fillable = [
        'name',
        'rule_type',
        'dimension',
        'min_days',
        'discount_pct',
        'multiplier',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_days' => 'integer',
            'discount_pct' => 'decimal:2',
            'multiplier' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }
}
