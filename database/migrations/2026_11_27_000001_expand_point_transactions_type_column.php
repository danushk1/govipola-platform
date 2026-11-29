<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `point_transactions` MODIFY COLUMN `type` VARCHAR(32) NOT NULL");
        }
    }

    public function down(): void
    {
        // Keep VARCHAR(32) so existing wanted_post / referral_bonus / relist ledger rows are never truncated on rollback.
    }
};

