<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Points Ledger (Append-only, strictly immutable)
        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 36)->index();
            $table->enum('type', [
                'purchase',
                'free_trial',
                'bid',
                'slot',
                'boost',
                'featured',
                'urgent',
                'admin_adjust',
            ]);
            $table->integer('points_delta');
            $table->unsignedInteger('balance_before');
            $table->unsignedInteger('balance_after');
            $table->string('reference_type', 60)->nullable();
            $table->string('reference_id', 36)->nullable();
            $table->text('reason')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['user_id', 'type']);
            $table->index(['reference_type', 'reference_id']);
        });

        // 2. Point Packs
        Schema::create('point_packs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->unsignedInteger('points');
            $table->decimal('price_rs', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // 3. Point Purchases
        Schema::create('point_purchases', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('user_id', 36)->index();
            $table->unsignedBigInteger('pack_id')->nullable();
            $table->string('gateway', 30); // payhere, bank_slip
            $table->enum('status', ['pending', 'paid', 'failed', 'rejected'])->default('pending');
            $table->decimal('amount_rs', 10, 2);
            $table->unsignedInteger('points');
            $table->string('gateway_ref', 100)->nullable()->unique();
            $table->string('slip_path', 255)->nullable();
            $table->string('approved_by', 36)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->string('idempotency_key', 64)->unique();
            $table->timestamps();
        });

        // 4. Listings
        Schema::create('listings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('farmer_id', 36)->index();
            $table->unsignedBigInteger('crop_id')->nullable();
            $table->string('crop_name', 100);
            $table->string('district', 60);
            $table->string('city', 100);
            $table->enum('selling_mode', ['full_only', 'partial_allowed']);
            $table->decimal('total_quantity_kg', 12, 2);
            $table->decimal('available_quantity_kg', 12, 2);
            $table->decimal('min_order_kg', 12, 2)->default(1);
            $table->enum('quality_grade', ['A', 'B', 'C'])->default('A');
            $table->text('description')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->enum('status', ['open', 'completed', 'cancelled', 'expired'])->default('open');
            $table->timestamp('boost_ends_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamp('featured_until')->nullable();
            $table->timestamp('urgent_until')->nullable();
            $table->unsignedInteger('bids_count')->default(0);
            $table->boolean('used_paid_slot')->default(false);
            $table->timestamps();

            $table->index(['status', 'boost_ends_at']);
            $table->index(['status', 'created_at']);
            $table->index(['district', 'status']);
            $table->index(['farmer_id', 'status']);
        });

        // 5. Listing Images (1-5 per listing)
        Schema::create('listing_images', function (Blueprint $table) {
            $table->id();
            $table->string('listing_id', 36)->index();
            $table->string('path', 255);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // 6. Bids (Semi-blind ranked bids)
        Schema::create('bids', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('listing_id', 36)->index();
            $table->string('buyer_id', 36)->index();
            $table->decimal('requested_quantity_kg', 12, 2);
            $table->decimal('bid_amount_per_kg', 10, 2);
            $table->enum('status', ['active', 'won', 'lost', 'rejected_fake', 'cancelled'])->default('active');
            $table->string('idempotency_key', 64)->unique();
            $table->string('reject_reason', 255)->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();

            $table->index(['listing_id', 'status', 'bid_amount_per_kg', 'requested_quantity_kg'], 'bids_ranking_idx');
            $table->index(['buyer_id', 'status']);
            $table->index(['listing_id', 'buyer_id']);
        });

        // 7. Listing Boosts
        Schema::create('listing_boosts', function (Blueprint $table) {
            $table->id();
            $table->string('listing_id', 36)->index();
            $table->string('user_id', 36)->index();
            $table->string('type', 30); // boost_6h, boost_24h, boost_48h, featured, urgent
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->unsignedInteger('points_spent');
            $table->timestamp('created_at')->useCurrent();
        });

        // 8. Buyer Reports & Moderation
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('bid_id', 36)->index();
            $table->string('farmer_id', 36)->index();
            $table->string('buyer_id', 36)->index();
            $table->string('reason', 60); // fake_details, non_responsive, refusing_payment, other
            $table->text('details')->nullable();
            $table->enum('status', ['pending', 'confirmed_ban', 'dismissed'])->default('pending');
            $table->string('moderator_id', 36)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->text('moderator_notes')->nullable();
            $table->timestamps();
        });

        // 9. Ratings
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->string('bid_id', 36)->unique();
            $table->string('rater_id', 36)->index();
            $table->string('ratee_id', 36)->index();
            $table->unsignedTinyInteger('score'); // 1-5
            $table->text('comment')->nullable();
            $table->boolean('is_approved')->default(true);
            $table->timestamps();
        });

        // 10. Saved Alerts
        Schema::create('saved_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('user_id', 36)->index();
            $table->string('crop_name', 100);
            $table->string('district', 60)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // 11. Market Price Reference
        Schema::create('market_prices', function (Blueprint $table) {
            $table->id();
            $table->string('market_location', 60); // Dambulla, Meegoda, etc.
            $table->string('crop_name', 100);
            $table->decimal('wholesale_price_min', 10, 2);
            $table->decimal('wholesale_price_max', 10, 2);
            $table->date('price_date');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['market_location', 'crop_name', 'price_date']);
        });

        // 12. Announcements
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('content');
            $table->enum('level', ['info', 'warning', 'critical'])->default('info');
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // 13. System Notifications
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->string('notifiable_id', 36);
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('market_prices');
        Schema::dropIfExists('saved_alerts');
        Schema::dropIfExists('ratings');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('listing_boosts');
        Schema::dropIfExists('bids');
        Schema::dropIfExists('listing_images');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('point_purchases');
        Schema::dropIfExists('point_packs');
        Schema::dropIfExists('point_transactions');
    }
};
