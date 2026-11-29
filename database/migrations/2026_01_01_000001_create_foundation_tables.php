<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banned_identifiers', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['phone', 'nic', 'ip', 'device']);
            $table->string('hash', 64)->index();
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['type', 'hash']);
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value');
            $table->string('description', 255)->nullable();
            $table->string('updated_by', 36)->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor_id', 36)->nullable()->index();
            $table->string('actor_role', 30)->nullable();
            $table->string('action', 100)->index();
            $table->string('subject_type', 100)->nullable();
            $table->string('subject_id', 36)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['action', 'created_at']);
            $table->index(['actor_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->index();
            $table->string('hashed_code', 64);
            $table->string('purpose', 30)->default('auth');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts_count')->default(0);
            $table->boolean('is_used')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name_en', 60);
            $table->string('name_si', 60);
            $table->string('name_ta', 60);
            $table->string('province', 60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crops', function (Blueprint $table) {
            $table->id();
            $table->string('name_en', 60);
            $table->string('name_si', 60);
            $table->string('name_ta', 60);
            $table->string('category', 60)->default('vegetables');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crops');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('banned_identifiers');
    }
};
