<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(\App\Filament\Pages\Auth\CustomLogin::class)
            ->brandName('Govipola Governance')
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString('
                    <style>
                        /* Ensure admin main content container is always visible */
                        .fi-main-ctn {
                            opacity: 1 !important;
                            display: flex !important;
                            visibility: visible !important;
                        }
                        /* Ensure loading spinner on buttons is hidden when not loading */
                        button:not(.fi-loading):not(.fi-processing) > .fi-loading-indicator,
                        button:not(.fi-loading):not(.fi-processing) > svg.fi-loading-indicator {
                            display: none !important;
                        }
                        button.fi-processing > .fi-loading-indicator,
                        button.fi-loading > .fi-loading-indicator {
                            display: inline-block !important;
                        }
                        /* Solid, high-contrast admin login submit button */
                        .fi-ac-btn-action[type="submit"] {
                            background-color: #047857 !important;
                            color: #ffffff !important;
                            font-weight: 700 !important;
                            border-radius: 0.75rem !important;
                            padding: 0.625rem 1.25rem !important;
                            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1) !important;
                            cursor: pointer !important;
                        }
                        .fi-ac-btn-action[type="submit"]:hover {
                            background-color: #065f46 !important;
                        }
                    </style>
                ')
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->plugins(\Modules\Advertising\Support\AdFeature::isEnabled() ? [\Modules\Advertising\Filament\AdvertisingFilamentPlugin::make()] : [])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
