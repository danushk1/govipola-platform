<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PointsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcilePoints extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'points:reconcile {--alert-only : Only output drifted balances}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reconcile all user point balances against the immutable append-only ledger and alert on any drift';

    /**
     * Execute the console command.
     */
    public function handle(PointsService $pointsService): int
    {
        $this->info('Starting nightly points ledger reconciliation audit...');

        $driftCount = 0;
        $totalChecked = 0;

        User::chunk(100, function ($users) use ($pointsService, &$driftCount, &$totalChecked) {
            foreach ($users as $user) {
                $totalChecked++;
                $result = $pointsService->reconcileUserBalance($user);

                if ($result['is_drift']) {
                    $driftCount++;
                    $message = sprintf(
                        'DRIFT DETECTED: User [%s] (Phone: %s). Balance: %d, Ledger Sum: %d. Difference: %d',
                        $user->id,
                        $user->phone,
                        $result['balance'],
                        $result['ledger_sum'],
                        $result['drift_amount']
                    );

                    $this->error($message);
                    Log::critical('POINTS LEDGER RECONCILIATION DRIFT ALERT: ' . $message);

                    AuditLogger::log(
                        action: 'points.reconcile_drift_detected',
                        subject: $user,
                        oldValues: ['points_balance' => $result['balance']],
                        newValues: [
                            'ledger_sum' => $result['ledger_sum'],
                            'drift_amount' => $result['drift_amount'],
                        ]
                    );
                }
            }
        });

        if ($driftCount > 0) {
            $this->error("Reconciliation completed with {$driftCount} drift anomalies detected out of {$totalChecked} users!");
            return Command::FAILURE;
        }

        $this->info("Reconciliation complete. All {$totalChecked} user balances strictly match the ledger sum. Ledger integrity 100% verified.");
        return Command::SUCCESS;
    }
}
