<?php

namespace App\Support;

use App\Models\Crop;

class LocaleHelper
{
    /**
     * Canonical crop translation table keyed by English name.
     *
     * @var array<string, array{si: string, ta: string, aliases?: list<string>}>
     */
    private const CROPS = [
        'Tomato' => ['si' => 'තක්කාලි', 'ta' => 'தக்காளி'],
        'Carrot' => ['si' => 'කැරට්', 'ta' => 'கேரட்'],
        'Beans' => ['si' => 'බෝංචි', 'ta' => 'பீன்ஸ்'],
        'Cabbage' => ['si' => 'ගෝවා', 'ta' => 'முட்டைக்கோஸ்'],
        'Leeks' => ['si' => 'ලීක්ස්', 'ta' => 'லீக்ஸ்'],
        'Potato' => ['si' => 'අල', 'ta' => 'உருளைக்கிழங்கு', 'aliases' => ['අර්තාපල්']],
        'Big Onion' => ['si' => 'ලොකු ළූණු', 'ta' => 'பெரிய வெங்காயம்'],
        'Red Onion' => ['si' => 'රතු ළූණු', 'ta' => 'சின்ன வெங்காயம்'],
        'Green Chilli' => ['si' => 'අමු මිරිස්', 'ta' => 'பச்சை மிளகாய்'],
        'Chilli' => ['si' => 'මිරිස්', 'ta' => 'மிளகாய்'],
        'Pumpkin' => ['si' => 'වට්ටක්කා', 'ta' => 'பூசணிக்காய்'],
        'Brinjal' => ['si' => 'වම්බටු', 'ta' => 'கத்தரிக்காய்'],
        'Okra' => ['si' => 'බණ්ඩක්කා', 'ta' => 'வெண்டைக்காய்'],
        'Beetroot' => ['si' => 'බීට්රූට්', 'ta' => 'பீட்ரூட்'],
    ];

    public static function cropName(?string $rawName, ?string $locale = null, ?Crop $crop = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $raw = trim((string) ($rawName ?? ''));

        if ($crop) {
            return match ($locale) {
                'en' => $crop->name_en ?: $raw,
                'ta' => $crop->name_ta ?: ($crop->name_en ?: $raw),
                default => $crop->name_si ?: $raw,
            };
        }

        if ($raw === '') {
            return $locale === 'si' ? 'අස්වැන්න' : ($locale === 'ta' ? 'அறுவடை' : 'Harvest Listing');
        }

        $lowerRaw = mb_strtolower($raw);

        foreach (self::CROPS as $en => $forms) {
            $replacement = match ($locale) {
                'si' => $forms['si'],
                'ta' => $forms['ta'],
                default => $en,
            };

            $candidates = array_merge([$en, $forms['si'], $forms['ta']], $forms['aliases'] ?? []);
            foreach ($candidates as $candidate) {
                if ($raw === $candidate || $lowerRaw === mb_strtolower($candidate)) {
                    return $replacement;
                }

                $pattern = '/(?<![\p{L}\p{M}])' . preg_quote($candidate, '/') . '(?![\p{L}\p{M}])/iu';
                if (preg_match($pattern, $raw)) {
                    return (string) preg_replace($pattern, $replacement, $raw, 1);
                }
            }
        }

        return $raw;
    }

    public static function currency(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'si' => 'රු.',
            'ta' => 'ரூ.',
            default => 'Rs.',
        };
    }

    public static function district(?string $district, ?string $locale = null): string
    {
        $raw = trim((string) $district);
        if ($raw === '') {
            return '';
        }

        $key = 'common.districts.' . $raw;
        $translated = __($key, [], $locale ?? app()->getLocale());

        return $translated !== $key ? $translated : $raw;
    }
}
