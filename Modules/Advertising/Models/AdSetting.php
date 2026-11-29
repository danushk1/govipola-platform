<?php

namespace Modules\Advertising\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AdSetting extends Model
{
    protected $table = 'ad_settings';

    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    public const CACHE_PREFIX = 'ad_setting_';

    protected static function booted(): void
    {
        $flush = static function (AdSetting $setting): void {
            Cache::forget(self::CACHE_PREFIX . $setting->key);
        };

        static::saved($flush);
        static::deleted($flush);
    }
}
