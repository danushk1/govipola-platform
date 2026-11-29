<?php

namespace Modules\Advertising\Filament;

use Filament\Contracts\Plugin;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Modules\Advertising\Filament\Pages\AdSettingsPage;
use Modules\Advertising\Filament\Pages\AdSlotPreviewPage;
use Modules\Advertising\Filament\Resources\AdAdvertiserResource;
use Modules\Advertising\Filament\Resources\AdCampaignResource;
use Modules\Advertising\Filament\Resources\AdInvoiceResource;
use Modules\Advertising\Filament\Resources\AdPaymentResource;
use Modules\Advertising\Filament\Resources\AdPolicyResource;
use Modules\Advertising\Filament\Resources\AdPriceRuleResource;
use Modules\Advertising\Filament\Resources\AdSlotResource;
use Modules\Advertising\Filament\Widgets\AdReportsOverviewWidget;
use Modules\Advertising\Support\AdFeature;

class AdvertisingFilamentPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'govipola-advertising';
    }

    public function register(Panel $panel): void
    {
        if (! AdFeature::isEnabled()) {
            return;
        }

        $panel
            ->resources([
                AdCampaignResource::class,
                AdSlotResource::class,
                AdPriceRuleResource::class,
                AdAdvertiserResource::class,
                AdInvoiceResource::class,
                AdPaymentResource::class,
                AdPolicyResource::class,
            ])
            ->pages([
                AdSettingsPage::class,
                AdSlotPreviewPage::class,
            ])
            ->widgets([
                AdReportsOverviewWidget::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        if (! AdFeature::isEnabled()) {
            return;
        }

        $panel->navigationGroups([
            NavigationGroup::make('Advertising')
                ->label('Advertising')
                ->collapsed(),
        ]);
    }
}
