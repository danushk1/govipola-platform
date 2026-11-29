<?php

namespace Modules\Advertising\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Advertising\Models\AdSetting;
use Modules\Advertising\Services\AdServer;
use Modules\Advertising\Services\AdSettingsService;

class UninstallAdvertisingCommand extends Command
{
    protected $signature = 'ads:uninstall {--force : Actually drop all ad_* tables and delete advertising storage assets}';

    protected $description = 'Safely inspect (dry run by default) or uninstall all Advertising module ad_* tables without touching core tables.';

    /**
     * Strict whitelist of ONLY ad_* tables created by Modules/Advertising.
     *
     * @var list<string>
     */
    public const AD_TABLES = [
        'ad_clicks_daily',
        'ad_impressions_daily',
        'ad_events',
        'ad_payments',
        'ad_invoices',
        'ad_targets',
        'ad_campaign_slots',
        'ad_creatives',
        'ad_campaigns',
        'ad_price_rules',
        'ad_advertisers',
        'ad_slots',
        'ad_policies',
        'ad_settings',
        'ad_role_permissions',
    ];

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $existingTables = array_values(array_filter(
            self::AD_TABLES,
            fn (string $table) => Schema::hasTable($table)
        ));

        $files = [];
        try {
            $files = Storage::disk('public')->allFiles('ads');
        } catch (\Throwable) {
            $files = [];
        }

        if (! $force) {
            $this->warn('DRY RUN — No database tables or files were modified.');
            $this->info('Tables that would be dropped (only ad_* prefix):');
            foreach ($existingTables as $table) {
                $this->line('  - ' . $table);
            }
            $this->info('Storage files under public/ads that would be deleted: ' . count($files));
            $this->info('Run with --force to execute cleanup, and set MODULE_ADVERTISING_ENABLED=false.');

            return self::SUCCESS;
        }

        foreach (self::AD_TABLES as $table) {
            if (Schema::hasTable($table)) {
                Schema::dropIfExists($table);
                $this->line('Dropped table: ' . $table);
            }
        }

        try {
            if (Storage::disk('public')->exists('ads')) {
                Storage::disk('public')->deleteDirectory('ads');
                $this->line('Deleted storage/app/public/ads directory.');
            }
        } catch (\Throwable $e) {
            $this->warn('Storage cleanup notice: ' . $e->getMessage());
        }

        foreach (array_keys(AdSettingsService::DEFAULTS) as $key) {
            Cache::forget(AdSetting::CACHE_PREFIX . $key);
        }
        Cache::forget(AdServer::CACHE_VERSION_KEY);
        Cache::forget(AdServer::CIRCUIT_OPEN_KEY);
        Cache::forget(AdServer::CIRCUIT_ERRORS_KEY);
        $this->info('Advertising module uninstalled cleanly. Core tables and data were not touched.');

        return self::SUCCESS;
    }
}
