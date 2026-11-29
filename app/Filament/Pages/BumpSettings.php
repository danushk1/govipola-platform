<?php

namespace App\Filament\Pages;

use App\Services\SettingsService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class BumpSettings extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-arrow-trending-up';
    protected static \UnitEnum|string|null $navigationGroup = 'Platform Management';
    protected static ?string $navigationLabel = 'Listing Ranking & Bump Settings';
    protected static ?string $title = 'Listing Ordering & Bump Configuration';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.pages.bump-settings';

    public int|string $freeBumpCooldownHours = 12;
    public int|string $paidBumpCostPoints = 3;
    public int|string $maxPaidBumpsPerHour = 1;
    public int|string $maxPaidBumpsPerDay = 6;
    public int|string $boostRotationMinutes = 60;
    public bool $activityBumpEnabled = false;
    public int|string $activityBumpMinIntervalMinutes = 30;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && $user->isSuperAdmin();
    }

    public function mount(SettingsService $settings): void
    {
        $this->freeBumpCooldownHours = $settings->getFreeBumpCooldownHours();
        $this->paidBumpCostPoints = $settings->getPaidBumpCostPoints();
        $this->maxPaidBumpsPerHour = $settings->getMaxPaidBumpsPerListingPerHour();
        $this->maxPaidBumpsPerDay = $settings->getMaxPaidBumpsPerListingPerDay();
        $this->boostRotationMinutes = $settings->getBoostRotationMinutes();
        $this->activityBumpEnabled = $settings->isActivityBumpEnabled();
        $this->activityBumpMinIntervalMinutes = $settings->getActivityBumpMinIntervalMinutes();
    }

    public function saveSettings(SettingsService $settings): void
    {
        $validated = $this->validate([
            'freeBumpCooldownHours' => ['required', 'integer', 'min:1', 'max:168'],
            'paidBumpCostPoints' => ['required', 'integer', 'min:1', 'max:1000'],
            'maxPaidBumpsPerHour' => ['required', 'integer', 'min:1', 'max:50'],
            'maxPaidBumpsPerDay' => ['required', 'integer', 'min:1', 'max:200', 'gte:maxPaidBumpsPerHour'],
            'boostRotationMinutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'activityBumpEnabled' => ['boolean'],
            'activityBumpMinIntervalMinutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        $actor = auth()->user();

        $pairs = [
            'free_bump_cooldown_hours' => (int) $validated['freeBumpCooldownHours'],
            'paid_bump_cost_points' => (int) $validated['paidBumpCostPoints'],
            'max_paid_bumps_per_listing_per_hour' => (int) $validated['maxPaidBumpsPerHour'],
            'max_paid_bumps_per_listing_per_day' => (int) $validated['maxPaidBumpsPerDay'],
            'boost_rotation_minutes' => (int) $validated['boostRotationMinutes'],
            'activity_bump_enabled' => $validated['activityBumpEnabled'] ? '1' : '0',
            'activity_bump_min_interval_minutes' => (int) $validated['activityBumpMinIntervalMinutes'],
        ];

        foreach ($pairs as $key => $newValue) {
            $current = $settings->get($key);
            if ((string) $current !== (string) $newValue) {
                $settings->set($key, $newValue, $actor);
            }
        }

        Notification::make()
            ->title('Bump & Ranking Settings Saved')
            ->body("Free bump cooldown is set to {$pairs['free_bump_cooldown_hours']} hours.")
            ->success()
            ->send();
    }
}
