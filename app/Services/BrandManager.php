<?php

namespace App\Services;

use App\Models\BrandSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BrandManager
{
    public const CACHE_VERSION_KEY = 'brand_settings_version';
    public const CACHE_TTL_SECONDS = 60;

    public const DEFAULTS = [
        'wordmark' => [
            'all' => 'Govipola',
            'en' => 'Govipola',
            'si' => 'Govipola',
            'ta' => 'Govipola',
        ],
        'badge' => [
            'en' => 'Semi-blind price offers · Sri Lanka',
            'si' => 'අර්ධ-රහස්‍ය මිල යෝජනා · ශ්‍රී ලංකාව',
            'ta' => 'அரை-மறைமுக விலை முன்மொழிவு · இலங்கை',
        ],
        'slogan' => [
            'en' => 'Your Market. Your Move.',
            'si' => 'ඔබේ වෙළඳපොළ. ඔබේ තීරණය.',
            'ta' => 'உங்கள் சந்தை. உங்கள் முடிவு.',
        ],
        'subline' => [
            'en' => 'Discover opportunities. Make offers with confidence. Trade on your terms.',
            'si' => 'නව අවස්ථා සොයාගන්න. විශ්වාසයෙන් ඔබේ මිල යොමු කරන්න. ඔබේ කොන්දේසි මත ගනුදෙනු කරන්න.',
            'ta' => 'புதிய வாய்ப்புகளைக் கண்டறியுங்கள். நம்பிக்கையுடன் உங்கள் விலையை முன்மொழியுங்கள். உங்கள் நிபந்தனைகளில் வர்த்தகம் செய்யுங்கள்.',
        ],
        'cta_sell' => [
            'en' => 'Start selling',
            'si' => 'විකිණීම අරඹන්න',
            'ta' => 'விற்பனையைத் தொடங்குக',
        ],
        'cta_buy' => [
            'en' => 'Start buying',
            'si' => 'මිලදී ගැනීම අරඹන්න',
            'ta' => 'வாங்குவதைத் தொடங்குக',
        ],
        'seo_title' => [
            'en' => 'Govipola | Your Market. Your Move. — Direct Price Offer Marketplace',
            'si' => 'Govipola | ඔබේ වෙළඳපොළ. ඔබේ තීරණය. — ශ්‍රී ලංකාවේ අර්ධ-රහස්‍ය මිල යෝජනා වේදිකාව',
            'ta' => 'Govipola | உங்கள் சந்தை. உங்கள் முடிவு. — இலங்கை நேரடி விலைச் சந்தை',
        ],
        'seo_description' => [
            'en' => 'Discover opportunities across produce, farm vehicles and more in Sri Lanka. Submit price offers with confidence and trade on your terms.',
            'si' => 'ශ්‍රී ලංකාවේ අස්වනු, ගොවි වාහන සහ තවත් බොහෝ දේ සඳහා විශ්වාසයෙන් ඔබේ මිල යොමු කරන්න.',
            'ta' => 'இலங்கையில் விளைபொருட்கள், வாகனங்கள் மற்றும் பலவற்றிற்கு நம்பிக்கையுடன் உங்கள் விலையை முன்மொழியுங்கள்.',
        ],
        'tile_produce_label' => [
            'en' => 'Vegetables & Fruits',
            'si' => 'එළවළු සහ පළතුරු',
            'ta' => 'காய்கறிகள் & பழங்கள்',
        ],
        'tile_vehicles_label' => [
            'en' => 'Vehicles',
            'si' => 'වාහන',
            'ta' => 'வாகனங்கள்',
        ],
        'category_produce_desc' => [
            'en' => 'Fresh farm harvests, grains, vegetables and fruits sorted directly from Sri Lankan growers.',
            'si' => 'ශ්‍රී ලංකාවේ ගොවිපොළවල් වලින් සෘජුවම ලැබෙන නැවුම් එළවළු, පළතුරු සහ ධාන්‍ය.',
            'ta' => 'இலங்கை விவசாயிகளிடமிருந்து நேரடியாக வரும் புதிய காய்கறிகள், பழங்கள் மற்றும் தானியங்கள்.',
        ],
        'category_vehicles_desc' => [
            'en' => 'Inspected tractors, lorries, pickups and three-wheelers with transparent price offers and direct deals.',
            'si' => 'පරීක්ෂා කළ ට්‍රැක්ටර්, ලොරි, පිකප් රථ සහ ත්‍රීවීලර් සඳහා විශ්වාසනීය මිල යෝජනා ක්‍රමය.',
            'ta' => 'சரிபார்க்கப்பட்ட டிராக்டர்கள், லாரிகள், பிக்கப் மற்றும் முச்சக்கர வண்டிகள்.',
        ],
        'tile_produce_alt' => [
            'en' => 'Fresh vegetables and fruits ready for wholesale price offers',
            'si' => 'තොග මිල යෝජනා සඳහා සූදානම් නැවුම් එළවළු සහ පළතුරු',
            'ta' => 'மொத்த விலை முன்மொழிவுகளுக்கு தயாரான புதிய காய்கறிகள் மற்றும் பழங்கள்',
        ],
        'tile_vehicles_alt' => [
            'en' => 'Commercial farm tractors and transport vehicles',
            'si' => 'කෘෂිකාර්මික ට්‍රැක්ටර් සහ ප්‍රවාහන වාහන',
            'ta' => 'விவசாய டிராக்டர்கள் மற்றும் போக்குவரத்து வாகனங்கள்',
        ],
        'logo_path' => ['all' => ''],
        'og_image' => ['all' => ''],
        'tile_produce_image' => ['all' => ''],
        'tile_vehicles_image' => ['all' => ''],
        'max_image_kb' => ['all' => '2048'],
        'social_facebook_url' => ['all' => 'https://www.facebook.com'],
        'social_youtube_url' => ['all' => 'https://www.youtube.com'],
        'social_whatsapp_url' => ['all' => 'https://wa.me/94770000000'],
        'contact_email' => ['all' => 'support@govipola.lk'],
        'contact_phone' => ['all' => '+94 11 200 0000'],
    ];

    public static function flushCache(): void
    {
        $ver = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        Cache::forever(self::CACHE_VERSION_KEY, $ver + 1);
    }

    public function get(string $key, ?string $locale = null, string $fallback = ''): string
    {
        $loc = $locale ?? app()->getLocale();
        $map = $this->allCached();

        if (isset($map[$key][$loc]) && $map[$key][$loc] !== '') {
            return (string) $map[$key][$loc];
        }

        if (isset($map[$key]['all']) && $map[$key]['all'] !== '') {
            return (string) $map[$key]['all'];
        }

        if (isset(self::DEFAULTS[$key][$loc])) {
            return self::DEFAULTS[$key][$loc];
        }

        if (isset(self::DEFAULTS[$key]['all'])) {
            return self::DEFAULTS[$key]['all'];
        }

        if (isset(self::DEFAULTS[$key]['en'])) {
            return self::DEFAULTS[$key]['en'];
        }

        return $fallback;
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function allCached(): array
    {
        $ver = (int) Cache::get(self::CACHE_VERSION_KEY, 1);

        return Cache::remember("brand_settings_map_v{$ver}", self::CACHE_TTL_SECONDS, function () {
            $result = self::DEFAULTS;

            try {
                if (! Schema::hasTable('brand_settings')) {
                    return $result;
                }

                $rows = BrandSetting::all();
                foreach ($rows as $row) {
                    $result[$row->key][$row->locale] = (string) ($row->value ?? '');
                }
            } catch (\Throwable) {
                return $result;
            }

            return $result;
        });
    }

    public function set(string $key, string $locale, ?string $value, ?User $actor = null): void
    {
        $old = BrandSetting::where('key', $key)->where('locale', $locale)->value('value');

        BrandSetting::updateOrCreate(
            ['key' => $key, 'locale' => $locale],
            [
                'value' => $value ?? '',
                'updated_by' => $actor?->id,
            ]
        );

        self::flushCache();

        AuditLogger::log(
            action: 'brand.setting_updated',
            subject: null,
            oldValues: ["{$key}.{$locale}" => $old],
            newValues: ["{$key}.{$locale}" => $value],
            actor: $actor
        );
    }

    public function wordmark(?string $locale = null): string
    {
        return $this->get('wordmark', $locale, 'Govipola');
    }

    public function logoUrl(): ?string
    {
        $path = $this->get('logo_path', 'all');

        return $path !== '' ? asset('storage/' . ltrim($path, '/')) : null;
    }

    public function tileImageUrl(string $vertical): string
    {
        $key = $vertical === 'vehicles' ? 'tile_vehicles_image' : 'tile_produce_image';
        $path = $this->get($key, 'all');

        if ($path !== '') {
            return asset('storage/' . ltrim($path, '/'));
        }

        return $vertical === 'vehicles'
            ? asset('images/tiles/vehicles-tile.webp')
            : asset('images/tiles/produce-tile.webp');
    }

    public function tileAlt(string $vertical, ?string $locale = null): string
    {
        $key = $vertical === 'vehicles' ? 'tile_vehicles_alt' : 'tile_produce_alt';

        return $this->get($key, $locale);
    }

    public function ogImageUrl(): string
    {
        $path = $this->get('og_image', 'all');
        if ($path !== '') {
            return asset('storage/' . ltrim($path, '/'));
        }

        return asset('images/icons/icon-512.png');
    }

    public function maxImageKb(): int
    {
        $val = (int) $this->get('max_image_kb', 'all', '2048');

        return max(128, min(10240, $val));
    }

    /**
     * Store uploaded brand/tile image safely as WebP within configurable size limit using GD.
     */
    public function storeWebpAsset(UploadedFile $file, string $subDir = 'brand', int $maxWidth = 960, int $maxHeight = 640): string
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw new \InvalidArgumentException('Invalid image upload.');
        }

        $maxKb = $this->maxImageKb();
        if ($file->getSize() > ($maxKb * 1024)) {
            throw new \InvalidArgumentException("Brand image must be {$maxKb}KB or smaller.");
        }

        $bytes = file_get_contents($realPath);
        if ($bytes === false || strlen($bytes) < 12) {
            throw new \InvalidArgumentException('Unreadable image file.');
        }

        $filename = trim($subDir, '/') . '/' . Str::uuid()->toString() . '.webp';

        if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
            $img = @imagecreatefromstring($bytes);
            if ($img === false) {
                throw new \InvalidArgumentException('Unsupported or corrupted image file.');
            }

            $origW = imagesx($img);
            $origH = imagesy($img);
            $ratio = min($maxWidth / max(1, $origW), $maxHeight / max(1, $origH), 1.0);
            $newW = max(1, (int) round($origW * $ratio));
            $newH = max(1, (int) round($origH * $ratio));

            $canvas = imagecreatetruecolor($newW, $newH);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $newW, $newH, $transparent);
            imagecopyresampled($canvas, $img, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

            ob_start();
            imagewebp($canvas, null, 85);
            $webpBytes = ob_get_clean();

            imagedestroy($canvas);
            imagedestroy($img);

            if (is_string($webpBytes) && $webpBytes !== '') {
                Storage::disk('public')->put($filename, $webpBytes);

                return $filename;
            }
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
        $fallbackName = trim($subDir, '/') . '/' . Str::uuid()->toString() . '.' . $ext;
        Storage::disk('public')->put($fallbackName, $bytes);

        return $fallbackName;
    }

    /**
     * Organization JSON-LD strictly free of any bid or private listing price data.
     *
     * @return array<string, mixed>
     */
    public function organizationStructuredData(?string $locale = null): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $this->wordmark($locale),
            'url' => url('/'),
            'logo' => $this->logoUrl() ?? asset('images/icons/icon-512.png'),
            'description' => $this->get('seo_description', $locale),
            'areaServed' => 'LK',
        ];
    }
}
