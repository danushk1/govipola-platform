<?php

namespace Modules\Advertising\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Modules\Advertising\Services\AdServer;
use Modules\Advertising\Support\AdFeature;
use Tests\TestCase;

class AdvertisingArchitectureAndSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_never_writes_to_core_tables(): void
    {
        $files = File::allFiles(base_path('Modules/Advertising'));

        $forbiddenWritePatterns = [
            '/\bPointTransaction\b\s*::\s*(create|insert|update|upsert|where|query|destroy|delete)/i',
            '/\bListing\b\s*::\s*(create|insert|update|upsert|where.*->\s*(update|delete)|destroy|delete)/i',
            '/\bBid\b\s*::\s*(create|insert|update|upsert|where.*->\s*(update|delete)|destroy|delete)/i',
            '/\bUser\b\s*::\s*(create|insert|update|upsert|destroy|delete)/i',
            '/DB::table\(\s*[\'"](users|listings|bids|point_transactions)[\'"]\s*\)\s*->\s*(insert|update|upsert|delete|increment|decrement)/i',
            '/->\s*(increment|decrement)\(\s*[\'"]points_balance[\'"]\s*\)/i',
            '/points_balance\s*=/i',
        ];

        foreach ($files as $file) {
            if (str_contains($file->getPathname(), DIRECTORY_SEPARATOR . 'Tests' . DIRECTORY_SEPARATOR)) {
                continue;
            }
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $contents = File::get($file->getPathname());
            foreach ($forbiddenWritePatterns as $pattern) {
                $this->assertDoesNotMatchRegularExpression(
                    $pattern,
                    $contents,
                    "Forbidden core write pattern {$pattern} found in {$file->getPathname()}"
                );
            }
        }
    }

    public function test_core_files_only_reference_advertising_at_allowed_touch_points(): void
    {
        $allowedFiles = [
            str_replace('\\', '/', base_path('bootstrap/providers.php')),
            str_replace('\\', '/', base_path('app/Providers/Filament/AdminPanelProvider.php')),
        ];

        $scanDirs = [
            base_path('app'),
            base_path('bootstrap'),
            base_path('config'),
            base_path('database'),
            base_path('routes'),
            base_path('resources'),
        ];

        foreach ($scanDirs as $dir) {
            if (! File::isDirectory($dir)) {
                continue;
            }

            foreach (File::allFiles($dir) as $file) {
                if (! in_array($file->getExtension(), ['php', 'blade'], true) && ! str_ends_with($file->getFilename(), '.blade.php')) {
                    continue;
                }

                $path = str_replace('\\', '/', $file->getPathname());
                if (in_array($path, $allowedFiles, true)) {
                    continue;
                }

                $contents = File::get($path);
                $this->assertStringNotContainsString(
                    'Modules\\Advertising',
                    $contents,
                    "Disallowed reference to Modules\\Advertising found in {$path}"
                );
            }
        }
    }

    public function test_disabled_flag_and_kill_switch_render_nothing(): void
    {
        config(['modules.advertising.enabled' => false]);
        config(['advertising.kill_switch' => false]);
        $this->assertFalse(AdFeature::isEnabled());

        $rendered = Blade::render('<x-ad-slot slot-key="home_top_banner" page-type="home_feed" />');
        $this->assertSame('', trim($rendered));

        config(['modules.advertising.enabled' => true]);
        config(['advertising.kill_switch' => true]);
        $this->assertFalse(AdFeature::isEnabled());

        $renderedKillSwitch = Blade::render('<x-ad-slot slot-key="home_top_banner" page-type="home_feed" />');
        $this->assertSame('', trim($renderedKillSwitch));
    }

    public function test_slot_component_catches_exceptions_and_returns_empty_string(): void
    {
        config(['modules.advertising.enabled' => true]);
        config(['advertising.kill_switch' => false]);

        $mockServer = $this->createMock(AdServer::class);
        $mockServer->method('resolveForSlot')->willThrowException(new \RuntimeException('Simulated ad failure'));
        app()->instance(AdServer::class, $mockServer);

        $rendered = Blade::render('<x-ad-slot slot-key="home_top_banner" page-type="home_feed" />');
        $this->assertSame('', trim($rendered));
    }

    public function test_core_marketplace_renders_zero_ad_markup_when_disabled(): void
    {
        config(['modules.advertising.enabled' => false]);
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertDontSee('gv-ad-wrap');
        $response->assertDontSee('gv-ad-sticky');
        $response->assertDontSee('/ads/impression');
    }
}
