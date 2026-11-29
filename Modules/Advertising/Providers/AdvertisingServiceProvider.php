<?php

namespace Modules\Advertising\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modules\Advertising\Console\UninstallAdvertisingCommand;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Models\AdSlot;
use Modules\Advertising\Services\AdDefaultSeeder;
use Modules\Advertising\Support\AdFeature;
use Modules\Advertising\View\Components\AdSlotComponent;

class AdvertisingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../Config/advertising.php', 'advertising');
    }

    public function boot(): void
    {
        // Always load module migrations & uninstall command safely so rollback/uninstall & tests work
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                UninstallAdvertisingCommand::class,
            ]);
        }

        // Always register <x-ad-slot> so core views never throw if module disabled (renders empty string '')
        Blade::component('ad-slot', AdSlotComponent::class);

        if (! AdFeature::isEnabled()) {
            return;
        }

        // Register module-isolated views & multi-lingual translations (si, en, ta)
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'ad');
        $this->loadTranslationsFrom(__DIR__ . '/../Resources/lang', 'ads');

        // Configure dedicated 'advertiser' auth guard dynamically without altering config/auth.php
        config([
            'auth.guards.advertiser' => [
                'driver' => 'session',
                'provider' => 'ad_advertisers',
            ],
            'auth.providers.ad_advertisers' => [
                'driver' => 'eloquent',
                'model' => AdAdvertiser::class,
            ],
        ]);

        // Load isolated routes (only when module is enabled)
        $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');

        // Seed default ad slots & policy automatically on first enable when DB tables exist
        try {
            if (! $this->app->runningUnitTests() && Schema::hasTable('ad_slots') && AdSlot::count() === 0) {
                app(AdDefaultSeeder::class)->seedDefaults();
            }
        } catch (\Throwable) {
            // Ignore if DB is migrating
        }

        // Register ads.* Gates without modifying User or core Policies
        foreach (['ads.manage', 'ads.moderate', 'ads.finance', 'ads.advertiser'] as $ability) {
            Gate::define($ability, fn (User $user) => AdFeature::userHasPermission($user, $ability));
        }

        // Rate limiters strictly scoped to advertising endpoints
        RateLimiter::for('ads-login', fn (Request $request) => Limit::perMinute(6)->by(($request->input('phone', '') ?: '') . '|' . $request->ip()));
        RateLimiter::for('ads-campaign', fn (Request $request) => Limit::perHour(20)->by($request->ip()));
        RateLimiter::for('ads-slip', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
        RateLimiter::for('ads-click', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
    }
}
