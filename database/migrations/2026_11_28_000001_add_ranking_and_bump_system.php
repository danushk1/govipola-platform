<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dateTime('rank_at')->nullable()->after('boost_ends_at');
            $table->dateTime('last_free_bump_at')->nullable()->after('rank_at');
            $table->unsignedInteger('bump_count')->default(0)->after('last_free_bump_at');
        });

        // Backfill existing listings so older rows start with rank_at = created_at
        DB::statement('UPDATE `listings` SET `rank_at` = COALESCE(`created_at`, NOW()) WHERE `rank_at` IS NULL');

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `listings` MODIFY COLUMN `rank_at` DATETIME NOT NULL');
        }

        Schema::table('listings', function (Blueprint $table) {
            $table->index(['status', 'rank_at', 'id'], 'listings_status_rank_id_idx');
        });

        Schema::create('listing_bumps', function (Blueprint $table) {
            $table->id();
            $table->string('listing_id', 36)->index();
            $table->string('farmer_id', 36)->index();
            $table->string('type', 20)->index(); // free, paid, activity, admin_reset
            $table->unsignedInteger('points_spent')->default(0);
            $table->dateTime('rank_at_before')->nullable();
            $table->dateTime('rank_at_after');
            $table->string('idempotency_key', 80)->nullable()->unique();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['listing_id', 'type', 'created_at'], 'listing_bumps_cap_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_bumps');

        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex('listings_status_rank_id_idx');
            $table->dropColumn(['rank_at', 'last_free_bump_at', 'bump_count']);
        });
    }
};
