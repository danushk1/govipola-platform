<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PlatformSetting extends Model
{
    use HasFactory;

    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'description',
        'updated_by',
    ];

    public const CACHE_PREFIX = 'govipola_setting_';

    protected static function booted(): void
    {
        $flush = static function (PlatformSetting $setting): void {
            Cache::forget(self::CACHE_PREFIX . $setting->key);
            Cache::forget('platform_setting_' . $setting->key);
        };

        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * Retrieve a setting by key, with caching and fallback default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember(self::CACHE_PREFIX . $key, 300, function () use ($key, $default) {
            $setting = self::find($key);
            return $setting ? $setting->value : $default;
        });
    }

    /**
     * Store or update a setting and clear cache.
     */
    public static function set(string $key, mixed $value, ?string $updatedBy = null): self
    {
        $setting = self::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'updated_by' => $updatedBy,
            ]
        );

        Cache::forget(self::CACHE_PREFIX . $key);

        return $setting;
    }
}
