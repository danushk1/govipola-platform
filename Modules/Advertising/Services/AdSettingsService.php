<?php

namespace Modules\Advertising\Services;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Cache;
use Modules\Advertising\Models\AdSetting;

class AdSettingsService
{
    public const DEFAULTS = [
        // Formats
        'format_top_banner_enabled' => 1,
        'format_side_card_enabled' => 1,
        'format_native_feed_card_enabled' => 1,
        'format_sticky_bottom_bar_enabled' => 1,
        'format_corner_popup_enabled' => 1,
        'format_sponsor_line_enabled' => 1,
        'native_feed_interval_n' => 6,

        // Popup behavior
        'popup_delay_seconds' => 5,
        'popup_once_per_session' => 1,
        'popup_max_screen_share_pct' => 20,
        'popup_dismiss_days' => 7,

        // Pricing & VAT
        'vat_enabled' => 0,
        'vat_rate_pct' => 18.0,
        'currency' => 'Rs.',

        // Targeting dimensions & multipliers
        'target_district_enabled' => 1,
        'target_district_multiplier' => 1.15,
        'target_crop_enabled' => 1,
        'target_crop_multiplier' => 1.15,
        'target_role_enabled' => 1,
        'target_role_multiplier' => 1.10,
        'target_language_enabled' => 1,
        'target_language_multiplier' => 1.05,

        // Payment gateways
        'bank_transfer_enabled' => 1,
        'payhere_enabled' => 1,
        'bank_account_details' => "Bank of Ceylon (Dambulla Branch)\nAccount: 008912345678\nAccount Name: Govipola Agri Tech (Pvt) Ltd",
        'bank_reference_prefix' => 'AD-',

        // Invoice & notification templates
        'invoice_prefix' => 'INV-AD-',
        'invoice_issuer_name' => 'Govipola Agri Tech (Pvt) Ltd',
        'invoice_issuer_address' => 'No. 45, Market Road, Dambulla, Sri Lanka',
        'invoice_tax_id' => '',
        'notification_template_approved' => 'Your ad campaign "{campaign}" has been approved and will serve from {starts_at} to {ends_at}.',
        'notification_template_rejected' => 'Your ad campaign "{campaign}" was rejected: {reason}. You may edit and resubmit.',
        'notification_template_paid' => 'Payment received for invoice {invoice_number} ({total}). Thank you for advertising on Govipola.',

        // Moderation & serving
        'auto_approve_trusted' => 1,
        'ad_label_si' => 'දැන්වීම',
        'ad_label_en' => 'Ad',
        'ad_label_ta' => 'விளம்பரம்',
        'test_mode_enabled' => 0,
    ];

    public function get(string $key, mixed $overrideDefault = null): mixed
    {
        $default = $overrideDefault ?? (self::DEFAULTS[$key] ?? null);

        return Cache::remember(AdSetting::CACHE_PREFIX . $key, 60, function () use ($key, $default) {
            $row = AdSetting::find($key);
            if (! $row) {
                return $default;
            }

            $val = $row->value;
            if (is_numeric($val)) {
                return str_contains((string) $val, '.') ? (float) $val : (int) $val;
            }

            return $val;
        });
    }

    public function set(string $key, mixed $value, ?User $actor = null): AdSetting
    {
        $oldVal = $this->get($key);

        $setting = AdSetting::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'updated_by' => $actor?->id,
            ]
        );

        Cache::forget(AdSetting::CACHE_PREFIX . $key);

        AuditLogger::log(
            action: 'ads.setting_updated',
            subject: $setting,
            oldValues: [$key => $oldVal],
            newValues: [$key => $value],
            actor: $actor
        );

        return $setting;
    }

    public function bool(string $key, bool $default = false): bool
    {
        return filter_var($this->get($key, $default ? 1 : 0), FILTER_VALIDATE_BOOLEAN);
    }

    public function int(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    public function float(string $key, float $default = 0.0): float
    {
        return (float) $this->get($key, $default);
    }

    public function string(string $key, string $default = ''): string
    {
        return (string) $this->get($key, $default);
    }

    public function isFormatEnabled(string $format): bool
    {
        return $this->bool("format_{$format}_enabled", true);
    }
}
