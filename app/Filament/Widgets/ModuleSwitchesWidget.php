<?php

namespace App\Filament\Widgets;

use App\Models\PlatformSetting;
use App\Services\AuditLogger;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class ModuleSwitchesWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.module-switches-widget';

    public bool $advertisingEnabled = false;

    public bool $killSwitchActive = false;

    public bool $adTablesReady = false;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->isSuperAdmin();
    }

    public function mount(): void
    {
        $this->refreshState();
    }

    public function refreshState(): void
    {
        $this->advertisingEnabled = $this->readEffectiveFlag('module_advertising_enabled', 'modules.advertising.enabled');
        $this->killSwitchActive = $this->readEffectiveFlag('ads_kill_switch', 'advertising.kill_switch');
        $this->adTablesReady = Schema::hasTable('ad_slots') && Schema::hasTable('ad_campaigns');
    }

    public function toggleAdvertising(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $old = $this->readEffectiveFlag('module_advertising_enabled', 'modules.advertising.enabled');
        $new = ! $old;

        $this->persistRuntimeFlag('module_advertising_enabled', 'modules.advertising.enabled', $new);

        if ($new && ! Schema::hasTable('ad_slots')) {
            Artisan::call('migrate', ['--force' => true]);
        }

        if (app()->configurationIsCached()) {
            Artisan::call('config:clear');
        }

        AuditLogger::log(
            action: 'platform.module_advertising_toggled',
            subject: null,
            oldValues: ['MODULE_ADVERTISING_ENABLED' => $old ? 'true' : 'false'],
            newValues: ['MODULE_ADVERTISING_ENABLED' => $new ? 'true' : 'false'],
            actor: auth()->user()
        );

        $this->refreshState();

        $body = null;
        if ($new && $this->killSwitchActive) {
            $body = 'ADS_KILL_SWITCH is currently active. Click "Clear Kill Switch" to activate ads.';
        }

        Notification::make()
            ->title($new
                ? 'Advertising module enabled (ON)'
                : 'Advertising module disabled (OFF)')
            ->body($body)
            ->success()
            ->send();

        $this->redirect(request()->header('Referer') ?: '/admin');
    }

    public function toggleKillSwitch(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $old = $this->readEffectiveFlag('ads_kill_switch', 'advertising.kill_switch');
        $new = ! $old;

        $this->persistRuntimeFlag('ads_kill_switch', 'advertising.kill_switch', $new);

        if (app()->configurationIsCached()) {
            Artisan::call('config:clear');
        }

        AuditLogger::log(
            action: 'platform.ads_kill_switch_toggled',
            subject: null,
            oldValues: ['ADS_KILL_SWITCH' => $old ? 'true' : 'false'],
            newValues: ['ADS_KILL_SWITCH' => $new ? 'true' : 'false'],
            actor: auth()->user()
        );

        $this->refreshState();

        Notification::make()
            ->title($new ? 'Emergency Kill Switch activated (Ads paused)' : 'Kill Switch cleared')
            ->warning()
            ->send();

        $this->redirect(request()->header('Referer') ?: '/admin');
    }

    protected function readEffectiveFlag(string $settingKey, string $configKey): bool
    {
        try {
            if (Schema::hasTable('platform_settings')) {
                $row = PlatformSetting::find($settingKey);
                if ($row !== null) {
                    return filter_var($row->value, FILTER_VALIDATE_BOOLEAN);
                }
            }
        } catch (\Throwable) {
            // Fall through to config
        }

        return (bool) config($configKey, false);
    }

    protected function persistRuntimeFlag(string $settingKey, string $configKey, bool $value): void
    {
        $str = $value ? 'true' : 'false';

        if (Schema::hasTable('platform_settings')) {
            PlatformSetting::updateOrCreate(
                ['key' => $settingKey],
                [
                    'value' => $str,
                    'updated_by' => auth()->id(),
                ]
            );
            Cache::forget(PlatformSetting::CACHE_PREFIX . $settingKey);
            Cache::forget('platform_setting_' . $settingKey);
        }

        config([$configKey => $value]);
    }

    /**
     * Safely update an allow-listed boolean flag inside the target .env file (CLI / tests).
     */
    public static function writeEnvFlag(string $key, string $value, ?string $envPath = null): void
    {
        if (! in_array($key, ['MODULE_ADVERTISING_ENABLED', 'ADS_KILL_SWITCH'], true)) {
            throw new \InvalidArgumentException('Disallowed environment flag.');
        }

        $normalizedValue = ($value === 'true') ? 'true' : 'false';
        $path = $envPath ?: base_path('.env');

        if (! File::exists($path)) {
            return;
        }

        $contents = File::get($path);
        $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

        if (preg_match($pattern, $contents)) {
            $updated = preg_replace($pattern, "{$key}={$normalizedValue}", $contents);
        } else {
            $separator = str_ends_with($contents, "\n") ? '' : "\n";
            $updated = $contents . $separator . "{$key}={$normalizedValue}\n";
        }

        if (is_string($updated)) {
            File::put($path, $updated);
        }

        $_ENV[$key] = $normalizedValue;
        $_SERVER[$key] = $normalizedValue;
    }
}
