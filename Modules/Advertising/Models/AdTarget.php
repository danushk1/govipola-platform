<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdTarget extends Model
{
    protected $table = 'ad_targets';

    protected $fillable = [
        'campaign_id',
        'districts',
        'crops',
        'user_roles',
        'languages',
    ];

    protected function casts(): array
    {
        return [
            'districts' => 'array',
            'crops' => 'array',
            'user_roles' => 'array',
            'languages' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class, 'campaign_id');
    }
}
