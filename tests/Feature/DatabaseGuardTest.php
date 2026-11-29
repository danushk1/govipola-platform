<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class DatabaseGuardTest extends TestCase
{
    /**
     * Section 13.1 Database Guard: MySQL 8.0.16+ only, never SQLite.
     */
    public function test_app_service_provider_throws_when_database_driver_is_not_mysql(): void
    {
        $this->assertEquals('mysql', config('database.default'));

        Config::set('database.default', 'sqlite');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Govipola platform requires MySQL 8.0.16\+/i');

        $provider = new AppServiceProvider($this->app);
        $provider->boot();
    }
}
