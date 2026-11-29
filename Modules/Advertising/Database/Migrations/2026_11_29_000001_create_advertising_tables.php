<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 36)->index();
            $table->string('role', 40)->index(); // advertiser, ads_admin, ads_moderator, ads_finance
            $table->string('permission', 60)->index(); // ads.manage, ads.moderate, ads.finance, ads.advertiser
            $table->string('granted_by', 36)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'role', 'permission'], 'ad_role_perm_unique');
        });

        Schema::create('ad_settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->string('updated_by', 36)->nullable();
            $table->timestamps();
        });

        Schema::create('ad_policies', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('version', 24)->default('v1.0');
            $table->string('title_si', 160);
            $table->string('title_en', 160);
            $table->string('title_ta', 160);
            $table->longText('terms_body_si');
            $table->longText('terms_body_en');
            $table->longText('terms_body_ta');
            $table->json('prohibited_categories')->nullable();
            $table->json('category_required_fields')->nullable();
            $table->json('domain_blocklist')->nullable();
            $table->unsignedSmallInteger('max_active_ads_per_advertiser')->default(5);
            $table->unsignedSmallInteger('default_frequency_cap_per_session')->default(3);
            $table->string('ad_label_si', 40)->default('දැන්වීම');
            $table->string('ad_label_en', 40)->default('Ad');
            $table->string('ad_label_ta', 40)->default('விளம்பரம்');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('ad_slots', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('label_si', 120);
            $table->string('label_en', 120);
            $table->string('label_ta', 120);
            $table->string('format', 40)->index(); // top_banner, side_card, native_feed_card, sticky_bottom_bar, corner_popup, sponsor_line
            $table->unsignedSmallInteger('width')->default(728);
            $table->unsignedSmallInteger('height')->default(90);
            $table->unsignedSmallInteger('max_concurrent_ads')->default(5);
            $table->string('rotation_mode', 32)->default('weighted_fair');
            $table->decimal('price_day_rs', 10, 2)->default(500.00);
            $table->decimal('price_week_rs', 10, 2)->default(3000.00);
            $table->decimal('price_month_rs', 10, 2)->default(10000.00);
            $table->unsignedSmallInteger('min_days')->default(1);
            $table->unsignedSmallInteger('max_days')->default(90);
            $table->json('page_types')->nullable(); // home_feed, crop_page, shop_page, listing_sidebar, digest_sponsor
            $table->string('device', 16)->default('both'); // mobile, desktop, both
            $table->unsignedSmallInteger('feed_interval_n')->default(6);
            $table->boolean('is_enabled')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('ad_advertisers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('user_id', 36)->nullable()->unique();
            $table->string('business_name', 160);
            $table->string('contact_name', 120);
            $table->string('contact_phone', 20)->unique();
            $table->string('contact_email', 160)->nullable();
            $table->text('address')->nullable();
            $table->string('br_number', 64)->nullable();
            $table->string('password')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('terms_version_accepted', 24)->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->boolean('is_trusted_auto_approve')->default(false);
            $table->string('payment_method_override', 24)->nullable(); // both, bank_transfer, payhere
            $table->decimal('custom_discount_pct', 5, 2)->nullable();
            $table->decimal('custom_price_override_rs', 10, 2)->nullable();
            $table->unsignedSmallInteger('free_trial_days')->default(0);
            $table->string('status', 20)->default('active')->index(); // active, suspended
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('ad_price_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('rule_type', 32)->index(); // duration_discount, target_multiplier, category_surcharge
            $table->string('dimension', 40)->nullable(); // district, crop, user_role, language
            $table->unsignedSmallInteger('min_days')->nullable();
            $table->decimal('discount_pct', 5, 2)->default(0.00);
            $table->decimal('multiplier', 6, 3)->default(1.000);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('ad_campaigns', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('advertiser_id', 36)->index();
            $table->string('category', 60)->default('services');
            $table->string('category_registration_no', 100)->nullable();
            $table->string('status', 24)->default('pending_payment')->index(); // draft, pending_payment, pending_review, approved, active, paused, rejected, completed, cancelled
            $table->string('moderation_status', 24)->default('pending_review')->index(); // pending_review, approved, rejected
            $table->text('rejection_reason')->nullable();
            $table->string('moderated_by', 36)->nullable();
            $table->timestamp('moderated_at')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('weight')->default(1);
            $table->unsignedSmallInteger('frequency_cap_per_session')->nullable();
            $table->decimal('total_quoted_rs', 12, 2)->default(0.00);
            $table->decimal('discount_rs', 12, 2)->default(0.00);
            $table->decimal('vat_rs', 12, 2)->default(0.00);
            $table->decimal('net_amount_rs', 12, 2)->default(0.00);
            $table->timestamps();

            $table->index(['status', 'starts_at', 'ends_at'], 'ad_campaigns_serve_idx');
        });

        Schema::create('ad_creatives', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('campaign_id', 36)->index();
            $table->string('image_path', 255)->nullable();
            $table->unsignedSmallInteger('width')->default(728);
            $table->unsignedSmallInteger('height')->default(90);
            $table->string('title_si', 120);
            $table->string('title_en', 120);
            $table->string('title_ta', 120);
            $table->string('body_si', 260)->nullable();
            $table->string('body_en', 260)->nullable();
            $table->string('body_ta', 260)->nullable();
            $table->string('cta_type', 20)->default('link'); // link, whatsapp, call
            $table->string('cta_label_si', 60)->nullable();
            $table->string('cta_label_en', 60)->nullable();
            $table->string('cta_label_ta', 60)->nullable();
            $table->string('target_url', 500);
            $table->timestamps();
        });

        Schema::create('ad_campaign_slots', function (Blueprint $table) {
            $table->id();
            $table->string('campaign_id', 36)->index();
            $table->unsignedBigInteger('slot_id');
            $table->string('status', 24)->default('pending');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['slot_id', 'status', 'starts_at', 'ends_at'], 'ad_slot_serve_idx');
            $table->unique(['campaign_id', 'slot_id'], 'ad_campaign_slot_unique');
        });

        Schema::create('ad_targets', function (Blueprint $table) {
            $table->id();
            $table->string('campaign_id', 36)->unique();
            $table->json('districts')->nullable();
            $table->json('crops')->nullable();
            $table->json('user_roles')->nullable(); // farmer, buyer
            $table->json('languages')->nullable(); // si, en, ta
            $table->timestamps();
        });

        Schema::create('ad_invoices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('invoice_number', 40)->unique();
            $table->string('campaign_id', 36)->index();
            $table->string('advertiser_id', 36)->index();
            $table->decimal('subtotal_rs', 12, 2);
            $table->decimal('discount_rs', 12, 2)->default(0.00);
            $table->decimal('vat_rate_pct', 5, 2)->default(0.00);
            $table->decimal('vat_rs', 12, 2)->default(0.00);
            $table->decimal('total_rs', 12, 2);
            $table->string('currency', 8)->default('Rs.');
            $table->string('status', 24)->default('pending_payment')->index(); // pending_payment, payment_review, paid, cancelled, refunded
            $table->json('line_items')->nullable();
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ad_payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('invoice_id', 36)->index();
            $table->string('advertiser_id', 36)->index();
            $table->string('method', 24); // bank_transfer, payhere
            $table->string('reference', 80)->unique();
            $table->decimal('amount_rs', 12, 2);
            $table->string('slip_path', 255)->nullable();
            $table->string('gateway_ref', 100)->nullable();
            $table->string('idempotency_key', 80)->unique();
            $table->string('status', 24)->default('pending_payment')->index(); // pending_payment, payment_review, paid, failed, rejected, refunded
            $table->text('rejection_reason')->nullable();
            $table->string('approved_by', 36)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('ad_events', function (Blueprint $table) {
            $table->id();
            $table->string('campaign_id', 36);
            $table->unsignedBigInteger('slot_id');
            $table->string('creative_id', 36)->nullable();
            $table->string('event_type', 16); // impression, click
            $table->string('session_hash', 64);
            $table->string('district', 60)->nullable();
            $table->string('device', 16)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['campaign_id', 'event_type', 'created_at'], 'ad_events_campaign_idx');
            $table->index(['session_hash', 'campaign_id', 'event_type', 'created_at'], 'ad_events_dedupe_idx');
        });

        Schema::create('ad_impressions_daily', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('campaign_id', 36);
            $table->unsignedBigInteger('slot_id');
            $table->string('district', 60)->default('');
            $table->unsignedInteger('impressions_count')->default(0);
            $table->unsignedInteger('unique_sessions_count')->default(0);

            $table->unique(['date', 'campaign_id', 'slot_id', 'district'], 'ad_imp_daily_uq');
        });

        Schema::create('ad_clicks_daily', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('campaign_id', 36);
            $table->unsignedBigInteger('slot_id');
            $table->string('district', 60)->default('');
            $table->unsignedInteger('clicks_count')->default(0);
            $table->unsignedInteger('unique_sessions_count')->default(0);

            $table->unique(['date', 'campaign_id', 'slot_id', 'district'], 'ad_clk_daily_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_clicks_daily');
        Schema::dropIfExists('ad_impressions_daily');
        Schema::dropIfExists('ad_events');
        Schema::dropIfExists('ad_payments');
        Schema::dropIfExists('ad_invoices');
        Schema::dropIfExists('ad_targets');
        Schema::dropIfExists('ad_campaign_slots');
        Schema::dropIfExists('ad_creatives');
        Schema::dropIfExists('ad_campaigns');
        Schema::dropIfExists('ad_price_rules');
        Schema::dropIfExists('ad_advertisers');
        Schema::dropIfExists('ad_slots');
        Schema::dropIfExists('ad_policies');
        Schema::dropIfExists('ad_settings');
        Schema::dropIfExists('ad_role_permissions');
    }
};
