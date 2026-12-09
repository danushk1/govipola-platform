<?php

namespace App\Providers;

use App\Models\Bid;
use App\Models\Listing;
use App\Policies\BidPolicy;
use App\Policies\ListingPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(\App\Services\WhatsAppGatewayClient::class);
    }

    public function boot(): void
    {
        // Section 13.1 Database Guard: MySQL 8.0.16+ only, never SQLite
        if (config('database.default') !== 'mysql') {
            throw new \RuntimeException('Govipola platform requires MySQL 8.0.16+ as the default database connection. SQLite is strictly forbidden.');
        }

        \Illuminate\Support\Facades\Schema::defaultStringLength(191);

        // Apply admin-toggled runtime feature switches stored in platform_settings before module providers boot
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('platform_settings')) {
                $advEnabled = \App\Models\PlatformSetting::find('module_advertising_enabled');
                if ($advEnabled !== null) {
                    config(['modules.advertising.enabled' => filter_var($advEnabled->value, FILTER_VALIDATE_BOOLEAN)]);
                }

                $killSwitch = \App\Models\PlatformSetting::find('ads_kill_switch');
                if ($killSwitch !== null) {
                    config(['advertising.kill_switch' => filter_var($killSwitch->value, FILTER_VALIDATE_BOOLEAN)]);
                }
            }
        } catch (\Throwable) {
            // Skip during initial installation before database is ready
        }

        // Strict Model integrity outside production (catches lazy loading & unguard violations)
        Model::shouldBeStrict(! $this->app->isProduction());

        // Policies
        Gate::policy(Listing::class, ListingPolicy::class);
        Gate::policy(Bid::class, BidPolicy::class);

        // UI Pagination
        Paginator::useTailwind();

        /* -------------------------------------------------------------------------- */
        /*                           Rate Limiters (Section 4.7)                      */
        /* -------------------------------------------------------------------------- */

        // 1. Bidding: 10 per minute per user or IP
        RateLimiter::for('bidding', function (Request $request) {
            $identifier = $request->user()?->id ?: $request->ip();
            return Limit::perMinute(10)->by($identifier);
        });

        // 2. Guest creation: 3 per hour per IP
        RateLimiter::for('guest-creation', function (Request $request) {
            return Limit::perHour(3)->by($request->ip());
        });

        // 3. OTP send: 3 per 10 minutes per normalized phone, 25 per 10 minutes per IP (handles shared NAT/Wi-Fi)
        RateLimiter::for('otp-send', function (Request $request) {
            $rawPhone = (string) $request->input('phone', '');
            $normalizedPhone = $rawPhone !== '' ? \App\Models\User::normalizePhone($rawPhone) : '';

            return [
                Limit::perMinutes(10, 3)->by('phone:' . $normalizedPhone),
                Limit::perMinutes(10, 25)->by('ip:' . $request->ip()),
            ];
        });

        // 4. Login: 5 per minute with lockout
        RateLimiter::for('login', function (Request $request) {
            $phone = (string) $request->input('phone');
            return Limit::perMinute(5)->by($phone . '|' . $request->ip());
        });

        // 5. Purchases: 10 per hour per user or IP
        RateLimiter::for('purchases', function (Request $request) {
            $identifier = $request->user()?->id ?: $request->ip();
            return Limit::perHour(10)->by($identifier);
        });

        // 6. Reports: 5 per hour per user or IP
        RateLimiter::for('reports', function (Request $request) {
            $identifier = $request->user()?->id ?: $request->ip();
            return Limit::perHour(5)->by($identifier);
        });

        // 7. Listing Bump: 10 per hour per user or IP
        RateLimiter::for('bump', function (Request $request) {
            $identifier = $request->user()?->id ?: $request->ip();
            return Limit::perHour(10)->by($identifier);
        });
    }
}
