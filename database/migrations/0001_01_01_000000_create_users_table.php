<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name', 120);
            $table->string('email', 191)->nullable()->unique();
            $table->string('phone', 20)->unique();
            $table->timestamp('phone_verified_at')->nullable();
            $table->text('nic_encrypted')->nullable();
            $table->string('nic_hash', 64)->nullable()->index();
            $table->string('district', 60);
            $table->string('city', 100);
            $table->string('role', 30)->default('buyer');
            $table->string('shop_name', 150)->nullable();
            $table->string('shop_slug', 150)->nullable()->unique();
            $table->unsignedInteger('points_balance')->default(0);
            $table->unsignedInteger('extra_listing_slots')->default(0);
            $table->unsignedTinyInteger('complaint_strikes')->default(0);
            $table->boolean('is_banned')->default(false);
            $table->string('banned_reason', 255)->nullable();
            $table->timestamp('banned_at')->nullable();
            $table->string('device_hash', 64)->nullable()->index();
            $table->string('consent_version', 20)->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->string('consent_ip', 45)->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();

            $table->index(['role', 'is_banned']);
            $table->index('district');
        });

        // Add CHECK constraint for points_balance >= 0 where supported
        try {
            DB::statement('ALTER TABLE users ADD CONSTRAINT check_points_balance_positive CHECK (points_balance >= 0)');
        } catch (\Throwable $e) {
            // SQLite in memory or older environments handle unsignedInteger natively
        }

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email', 191)->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('user_id', 36)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
