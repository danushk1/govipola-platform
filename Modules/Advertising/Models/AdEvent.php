<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Model;

class AdEvent extends Model
{
    public $timestamps = false;

    protected $table = 'ad_events';

    protected $fillable = [
        'campaign_id',
        'slot_id',
        'creative_id',
        'event_type',
        'session_hash',
        'district',
        'device',
        'ip_hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
