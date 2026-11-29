<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Model;

class AdImpressionDaily extends Model
{
    public $timestamps = false;

    protected $table = 'ad_impressions_daily';

    protected $fillable = [
        'date',
        'campaign_id',
        'slot_id',
        'district',
        'impressions_count',
        'unique_sessions_count',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'impressions_count' => 'integer',
            'unique_sessions_count' => 'integer',
        ];
    }
}
