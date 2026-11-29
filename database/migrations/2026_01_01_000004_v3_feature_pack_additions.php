<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update listings table with v3 fields
        Schema::table('listings', function (Blueprint $table) {
            $table->decimal('base_price_per_kg', 10, 2)->nullable()->after('quality_grade');
            $table->date('harvest_date')->nullable()->after('ends_at');
            $table->timestamp('harvested_at')->nullable()->after('harvest_date');
            $table->boolean('is_organic')->default(false)->after('harvested_at');
            $table->timestamp('organic_verified_at')->nullable()->after('is_organic');
            $table->softDeletes()->after('bids_count');
        });

        // 2. Update users table with referral and preference fields
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 8)->nullable()->unique()->after('shop_slug');
            $table->string('referred_by', 36)->nullable()->index()->after('referral_code');
            $table->string('preferred_crop', 60)->nullable()->after('referred_by');
        });

        // 3. Update crops table with SEO fields and slug
        Schema::table('crops', function (Blueprint $table) {
            $table->string('slug', 100)->nullable()->unique()->after('name_ta');
            $table->string('seo_title', 255)->nullable()->after('category');
            $table->text('seo_description')->nullable()->after('seo_title');
        });

        // 4. Update districts table with centroid geo & nearby
        Schema::table('districts', function (Blueprint $table) {
            $table->decimal('lat', 10, 7)->nullable()->after('province');
            $table->decimal('lng', 10, 7)->nullable()->after('lat');
            $table->json('nearby')->nullable()->after('lng');
        });

        // 4b. Expand point_transactions type column for v3 transaction types (referral_bonus, wanted_post, relist)
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE `point_transactions` MODIFY COLUMN `type` VARCHAR(32) NOT NULL");

        // 5. Listing Q&A Comments
        Schema::create('listing_comments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('listing_id', 36)->index();
            $table->string('user_id', 36)->index();
            $table->string('parent_id', 36)->nullable()->index();
            $table->text('comment');
            $table->boolean('is_pending_moderation')->default(false)->index();
            $table->timestamps();
        });

        // 6. Wanted Board Requests & Offers
        Schema::create('wanted_requests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('buyer_id', 36)->index();
            $table->string('crop_name', 100)->index();
            $table->string('district', 60)->index();
            $table->decimal('quantity_kg', 12, 2);
            $table->decimal('target_price_per_kg', 10, 2)->nullable();
            $table->date('needed_by')->index();
            $table->text('notes')->nullable();
            $table->enum('status', ['open', 'fulfilled', 'expired', 'cancelled'])->default('open')->index();
            $table->timestamps();
        });

        Schema::create('wanted_offers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('wanted_request_id', 36)->index();
            $table->string('farmer_id', 36)->index();
            $table->decimal('offered_quantity_kg', 12, 2);
            $table->decimal('offered_price_per_kg', 10, 2);
            $table->text('message')->nullable();
            $table->enum('status', ['pending', 'accepted', 'rejected'])->default('pending')->index();
            $table->timestamps();
        });

        // 7. Referrals tracking
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->string('referrer_id', 36)->index();
            $table->string('referee_id', 36)->unique();
            $table->timestamp('rewarded_at')->nullable()->index();
            $table->timestamps();
        });

        // 8. Ads management
        Schema::create('ads', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title', 150);
            $table->string('image_path', 255);
            $table->string('target_url', 255);
            $table->string('slot', 32)->default('banner')->index();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // 9. WhatsApp Gateway State (Single session management)
        Schema::create('wa_gateway_state', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->enum('status', ['disconnected', 'waiting_qr', 'connecting', 'connected'])->default('disconnected');
            $table->string('connected_phone', 20)->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_gateway_state');
        Schema::dropIfExists('ads');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('wanted_offers');
        Schema::dropIfExists('wanted_requests');
        Schema::dropIfExists('listing_comments');

        Schema::table('districts', function (Blueprint $table) {
            $table->dropColumn(['lat', 'lng', 'nearby']);
        });

        Schema::table('crops', function (Blueprint $table) {
            $table->dropColumn(['slug', 'seo_title', 'seo_description']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['referral_code', 'referred_by', 'preferred_crop']);
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['base_price_per_kg', 'harvest_date', 'harvested_at', 'is_organic', 'organic_verified_at']);
        });
    }
};
