<?php

namespace Modules\Advertising\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Modules\Advertising\Services\AdDefaultSeeder;
use Modules\Advertising\Services\AdServer;
use Modules\Advertising\Services\AdSettingsService;
use Modules\Advertising\Support\AdFeature;

class AdSettingsPage extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static \UnitEnum|string|null $navigationGroup = 'Advertising';

    protected static ?string $navigationLabel = 'Advertising Settings';

    protected static ?string $title = 'Advertising Module Configuration';

    protected static ?int $navigationSort = 8;

    protected string $view = 'ad::filament.pages.settings';

    public array $form = [];

    public static function canAccess(): bool
    {
        return AdFeature::isEnabled() && AdFeature::userHasPermission(auth()->user(), 'ads.manage');
    }

    public function mount(AdSettingsService $settings): void
    {
        foreach (array_keys(AdSettingsService::DEFAULTS) as $key) {
            $this->form[$key] = $settings->get($key);
        }
    }

    public function save(AdSettingsService $settings, AdServer $adServer): void
    {
        $actor = auth()->user();

        $boolKeys = [
            'format_top_banner_enabled',
            'format_side_card_enabled',
            'format_native_feed_card_enabled',
            'format_sticky_bottom_bar_enabled',
            'format_corner_popup_enabled',
            'format_sponsor_line_enabled',
            'popup_once_per_session',
            'vat_enabled',
            'target_district_enabled',
            'target_crop_enabled',
            'target_role_enabled',
            'target_language_enabled',
            'payhere_enabled',
            'bank_transfer_enabled',
            'auto_approve_trusted',
            'test_mode_enabled',
        ];

        foreach ($this->form as $key => $val) {
            if (in_array($key, $boolKeys, true)) {
                $val = $val ? 1 : 0;
            }
            $settings->set((string) $key, $val, $actor);
        }

        $adServer->flushSlotCaches();

        Notification::make()
            ->title('Advertising settings saved & audit logged')
            ->success()
            ->send();
    }

    public function seedDefaults(AdDefaultSeeder $seeder, AdServer $adServer): void
    {
        $seeder->seedDefaults();
        $adServer->flushSlotCaches();

        Notification::make()
            ->title('Default slots, pricing rules, and v1.0 policy seeded')
            ->success()
            ->send();
    }
}
