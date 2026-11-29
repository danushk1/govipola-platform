<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Model;

class AdClickDaily extends Model
{
    public $timestamps = false;

    protected $table = 'ad_clicks_daily';

    protected $fillable = [
        'date',
        'campaign_id',
        'slot_id',
        'district',
        'clicks_count',
        'unique_sessions_count',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'clicks_count' => 'integer',
            'unique_sessions_count' => 'integer',
        ];
    }
}
