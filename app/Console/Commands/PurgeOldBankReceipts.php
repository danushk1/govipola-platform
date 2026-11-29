<?php

namespace App\Console\Commands;

use App\Models\PointPurchase;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeOldBankReceipts extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'receipts:purge-old {--days=7 : Retention days after approval/rejection}';

    /**
     * The console command description.
     */
    protected $description = 'Delete bank deposit receipt images/PDFs older than 7 days after approval or rejection.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $records = PointPurchase::where('gateway', PointPurchase::GATEWAY_BANK_SLIP)
            ->whereIn('status', [PointPurchase::STATUS_PAID, PointPurchase::STATUS_REJECTED])
            ->whereNotNull('slip_path')
            ->where(function ($query) use ($cutoff) {
                $query->where('approved_at', '<=', $cutoff)
                    ->orWhere(function ($q) use ($cutoff) {
                        $q->whereNull('approved_at')->where('updated_at', '<=', $cutoff);
                    });
            })
            ->get();

        $purged = 0;

        foreach ($records as $purchase) {
            $path = $purchase->slip_path;

            if ($path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
                if (Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->delete($path);
                }
            }

            $purchase->slip_path = null;
            $purchase->save();

            AuditLogger::log(
                action: 'payment.bank_slip_purged_7d',
                subject: $purchase,
                oldValues: ['slip_path' => $path],
                newValues: ['slip_path' => null, 'retention_days' => $days]
            );

            $purged++;
        }

        $this->info("Purged {$purged} expired bank receipt file(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
