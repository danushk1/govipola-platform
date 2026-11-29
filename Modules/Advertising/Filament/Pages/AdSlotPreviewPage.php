<?php

namespace Modules\Advertising\Filament\Pages;

use Filament\Pages\Page;
use Modules\Advertising\Models\AdSlot;
use Modules\Advertising\Services\AdSettingsService;
use Modules\Advertising\Support\AdFeature;

class AdSlotPreviewPage extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-eye';

    protected static \UnitEnum|string|null $navigationGroup = 'Advertising';

    protected static ?string $navigationLabel = 'Slot Test Preview';

    protected static ?string $title = 'Ad Slot Layout & Test Mode Preview';

    protected static ?int $navigationSort = 9;

    protected string $view = 'ad::filament.pages.preview';

    public bool $testMode = false;

    public static function canAccess(): bool
    {
        return AdFeature::isEnabled() && AdFeature::userHasPermission(auth()->user(), 'ads.manage');
    }

    public function mount(AdSettingsService $settings): void
    {
        $this->testMode = $settings->bool('test_mode_enabled', false);
    }

    public function toggleTestMode(AdSettingsService $settings): void
    {
        $this->testMode = ! $this->testMode;
        $settings->set('test_mode_enabled', $this->testMode ? 1 : 0, auth()->user());
    }

    public function getSlots(): \Illuminate\Support\Collection
    {
        return AdSlot::orderBy('id')->get();
    }
}
