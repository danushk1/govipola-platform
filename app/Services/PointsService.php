<?php

namespace App\Services;

use App\Models\PointPurchase;
use App\Models\PointTransaction;
use App\Models\User;
use App\Notifications\BankSlipStatusNotification;
use App\Services\Notify\NotificationGatewayManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class PointsService
{
    public function __construct(
        protected SettingsService $settings
    ) {}

    /**
     * Credit purchased points idempotently inside an atomic transaction.
     * Can only be called by a verified webhook or Finance approval.
     */
    public function creditPurchasedPoints(PointPurchase $purchase, ?string $gatewayRef = null): bool
    {
        return DB::transaction(function () use ($purchase, $gatewayRef) {
            $lockedPurchase = PointPurchase::where('id', $purchase->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Strict Idempotency: If already paid, do not double-credit points
            if ($lockedPurchase->status === PointPurchase::STATUS_PAID) {
                return true;
            }

            // Fixed Lock Order: User first
            $user = User::where('id', $lockedPurchase->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = (int) $user->points_balance;
            $pointsToAdd = (int) $lockedPurchase->points;
            $after = $before + $pointsToAdd;

            // Increment points balance
            $user->points_balance = $after;
            $user->save();

            // Update purchase record
            $lockedPurchase->status = PointPurchase::STATUS_PAID;
            $lockedPurchase->approved_at = now();
            if ($gatewayRef) {
                $lockedPurchase->gateway_ref = $gatewayRef;
            }
            $lockedPurchase->save();

            // Write append-only ledger row
            $this->recordLedger(
                user: $user,
                type: PointTransaction::TYPE_PURCHASE,
                delta: $pointsToAdd,
                before: $before,
                after: $after,
                reason: "Purchased {$pointsToAdd} Points via {$lockedPurchase->gateway} (Rs. {$lockedPurchase->amount_rs})",
                refType: 'point_purchase',
                refId: $lockedPurchase->id,
                ip: request()->ip(),
                ua: request()->userAgent()
            );

            AuditLogger::log(
                action: 'points.purchased_credited',
                subject: $lockedPurchase,
                oldValues: ['points_balance' => $before],
                newValues: [
                    'points_balance' => $after,
                    'points_credited' => $pointsToAdd,
                    'purchase_id' => $lockedPurchase->id,
                    'gateway' => $lockedPurchase->gateway,
                ],
                actor: $user
            );

            return true;
        }, 3);
    }

    /**
     * Finance Officer approval for manual bank deposit slips.
     */
    public function approveBankSlipPurchase(string $purchaseId, User $financeUser, ?string $notes = null): bool
    {
        if (! $financeUser->isFinance() && ! $financeUser->isSuperAdmin()) {
            throw new RuntimeException('Unauthorized. Only Finance role or Super Admin can approve bank slips.');
        }

        $result = DB::transaction(function () use ($purchaseId, $financeUser, $notes) {
            $purchase = PointPurchase::where('id', $purchaseId)
                ->where('gateway', PointPurchase::GATEWAY_BANK_SLIP)
                ->lockForUpdate()
                ->firstOrFail();

            if ($purchase->status !== PointPurchase::STATUS_PENDING) {
                throw new RuntimeException('This bank slip purchase is not pending approval.');
            }

            $purchase->approved_by = $financeUser->id;
            $purchase->approved_at = now();
            $purchase->save();

            $this->creditPurchasedPoints($purchase, 'BANK_SLIP_' . $purchase->id);

            AuditLogger::log(
                action: 'payment.bank_slip_approved',
                subject: $purchase,
                oldValues: ['status' => PointPurchase::STATUS_PENDING],
                newValues: [
                    'status' => PointPurchase::STATUS_PAID,
                    'approved_by' => $financeUser->id,
                    'notes' => $notes,
                ],
                actor: $financeUser
            );

            return $purchase->fresh('user');
        }, 3);

        $buyer = $result->user;
        if ($buyer) {
            $buyer->notify(new BankSlipStatusNotification($result, 'approved', (int) $buyer->points_balance));

            if (! empty($buyer->phone)) {
                $amountFormatted = number_format((float) $result->amount_rs, 2);
                $waMessage = "✅ *සුබ පැතුම්! බැංකු තැන්පතු පත්‍රිකාව අනුමත කරන ලදී!*\n\n"
                    . "👤 නම: {$buyer->name}\n"
                    . "➕ එකතු කළ ලකුණු: +{$result->points} Points (රු. {$amountFormatted})\n"
                    . "💰 නව ශේෂය: {$buyer->points_balance} Points\n"
                    . "🔖 යොමු අංකය: {$result->id}\n\n"
                    . "දැන් ඔබට Govipola හරහා මිල යෝජනා ඉදිරිපත් කිරීම ආරම්භ කළ හැක:\n"
                    . route('points.index');

                try {
                    app(NotificationGatewayManager::class)->sendWhatsApp($buyer->phone, $waMessage, [
                        'event' => 'bank_slip_approved',
                        'purchase_id' => $result->id,
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Bank slip approval WhatsApp notice failed: ' . $e->getMessage());
                }
            }
        }

        return true;
    }

    /**
     * Finance Officer rejection for invalid bank deposit slips.
     */
    public function rejectBankSlipPurchase(string $purchaseId, User $financeUser, string $reason): bool
    {
        if (! $financeUser->isFinance() && ! $financeUser->isSuperAdmin()) {
            throw new RuntimeException('Unauthorized. Only Finance role or Super Admin can reject bank slips.');
        }

        if (empty(trim($reason))) {
            throw new InvalidArgumentException('A rejection reason is mandatory.');
        }

        $result = DB::transaction(function () use ($purchaseId, $financeUser, $reason) {
            $purchase = PointPurchase::where('id', $purchaseId)
                ->where('gateway', PointPurchase::GATEWAY_BANK_SLIP)
                ->lockForUpdate()
                ->firstOrFail();

            if ($purchase->status !== PointPurchase::STATUS_PENDING) {
                throw new RuntimeException('This bank slip purchase is not pending approval.');
            }

            $purchase->status = PointPurchase::STATUS_REJECTED;
            $purchase->rejection_reason = $reason;
            $purchase->approved_by = $financeUser->id;
            $purchase->approved_at = now();
            $purchase->save();

            AuditLogger::log(
                action: 'payment.bank_slip_rejected',
                subject: $purchase,
                oldValues: ['status' => PointPurchase::STATUS_PENDING],
                newValues: [
                    'status' => PointPurchase::STATUS_REJECTED,
                    'reason' => $reason,
                    'rejected_by' => $financeUser->id,
                ],
                actor: $financeUser
            );

            return $purchase->fresh('user');
        }, 3);

        $buyer = $result->user;
        if ($buyer) {
            $buyer->notify(new BankSlipStatusNotification($result, 'rejected', (int) $buyer->points_balance, $reason));

            if (! empty($buyer->phone)) {
                $waMessage = "⚠️ *බැංකු තැන්පතු පත්‍රිකාව ප්‍රතික්ෂේප විය*\n\n"
                    . "👤 නම: {$buyer->name}\n"
                    . "🔖 යොමු අංකය: {$result->id}\n"
                    . "📝 හේතුව: {$reason}\n\n"
                    . "කරුණාකර නිවැරදි පත්‍රිකාව නැවත ඉදිරිපත් කරන්න:\n"
                    . route('points.index');

                try {
                    app(NotificationGatewayManager::class)->sendWhatsApp($buyer->phone, $waMessage, [
                        'event' => 'bank_slip_rejected',
                        'purchase_id' => $result->id,
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Bank slip rejection WhatsApp notice failed: ' . $e->getMessage());
                }
            }
        }

        return true;
    }

    /**
     * Grant first-time buyer trial points. Safe to call once; idempotent via ledger check.
     */
    public function grantTrialPoints(User $user, ?string $ip = null, ?string $ua = null): void
    {
        DB::transaction(function () use ($user, $ip, $ua) {
            $locked = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            $alreadyGranted = PointTransaction::where('user_id', $locked->id)
                ->where('type', PointTransaction::TYPE_FREE_TRIAL)
                ->exists();

            if ($alreadyGranted) {
                return;
            }

            $trialPoints = $this->settings->getFreeTrialPoints();

            $before = (int) $locked->points_balance;
            $after = $before + $trialPoints;

            $locked->points_balance = $after;
            $locked->save();

            $this->recordLedger(
                user: $locked,
                type: PointTransaction::TYPE_FREE_TRIAL,
                delta: $trialPoints,
                before: $before,
                after: $after,
                reason: 'First-time buyer OTP verified welcome trial points',
                refType: 'user_registration',
                refId: $locked->id,
                ip: $ip,
                ua: $ua
            );
        }, 3);
    }

    /**
     * Deduct points for placing or updating a bid (bid_cost_points).
     */
    public function deductBidPoints(User $buyer, string $bidId, ?string $ip = null, ?string $ua = null): PointTransaction
    {
        $cost = $this->settings->getBidCostPoints();

        return DB::transaction(function () use ($buyer, $bidId, $cost, $ip, $ua) {
            $locked = User::where('id', $buyer->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->points_balance < $cost) {
                throw new RuntimeException(__('points.insufficient_points'));
            }

            $before = (int) $locked->points_balance;
            $after = $before - $cost;

            $locked->points_balance = $after;
            $locked->save();

            return $this->recordLedger(
                user: $locked,
                type: PointTransaction::TYPE_BID,
                delta: -$cost,
                before: $before,
                after: $after,
                reason: "Bid placement fee ({$cost} Point)",
                refType: 'bid',
                refId: $bidId,
                ip: $ip,
                ua: $ua
            );
        }, 3);
    }

    /**
     * Consume an extra listing slot (extra_slot_cost_points).
     */
    public function consumeExtraSlot(User $farmer, string $listingId, ?string $ip = null, ?string $ua = null): PointTransaction
    {
        $cost = $this->settings->getExtraSlotCostPoints();

        return DB::transaction(function () use ($farmer, $listingId, $cost, $ip, $ua) {
            $locked = User::where('id', $farmer->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->points_balance < $cost) {
                throw new RuntimeException(__('points.insufficient_points'));
            }

            $before = (int) $locked->points_balance;
            $after = $before - $cost;

            $locked->points_balance = $after;
            $locked->save();

            return $this->recordLedger(
                user: $locked,
                type: PointTransaction::TYPE_SLOT,
                delta: -$cost,
                before: $before,
                after: $after,
                reason: "Extra listing slot fee ({$cost} Points)",
                refType: 'listing',
                refId: $listingId,
                ip: $ip,
                ua: $ua
            );
        }, 3);
    }

    /**
     * Deduct points for a paid listing bump under pessimistic user lock.
     */
    public function deductBumpPoints(
        User $lockedFarmer,
        string $listingId,
        ?int $costOverride = null,
        ?string $ip = null,
        ?string $ua = null
    ): PointTransaction {
        $cost = $costOverride ?? $this->settings->getPaidBumpCostPoints();

        if ((int) $lockedFarmer->points_balance < $cost) {
            throw new RuntimeException(__('points.insufficient_points') . " ({$cost} Points required).");
        }

        $before = (int) $lockedFarmer->points_balance;
        $after = $before - $cost;

        $lockedFarmer->points_balance = $after;
        $lockedFarmer->save();

        return $this->recordLedger(
            user: $lockedFarmer,
            type: PointTransaction::TYPE_BUMP,
            delta: -$cost,
            before: $before,
            after: $after,
            reason: "Paid listing bump ({$cost} Points)",
            refType: 'listing',
            refId: $listingId,
            ip: $ip,
            ua: $ua
        );
    }

    /**
     * Admin manual points adjustment with mandatory reason and audit trail.
     */
    public function adminAdjustPoints(
        User $targetUser,
        int $delta,
        string $mandatoryReason,
        User $adminActor,
        ?string $ip = null,
        ?string $ua = null
    ): PointTransaction {
        if (empty(trim($mandatoryReason))) {
            throw new InvalidArgumentException('A mandatory reason is required for any manual points adjustment.');
        }

        return DB::transaction(function () use ($targetUser, $delta, $mandatoryReason, $adminActor, $ip, $ua) {
            $locked = User::where('id', $targetUser->id)->lockForUpdate()->firstOrFail();

            $before = (int) $locked->points_balance;
            $after = $before + $delta;

            if ($after < 0) {
                throw new RuntimeException('Cannot reduce points balance below zero.');
            }

            $locked->points_balance = $after;
            $locked->save();

            $tx = $this->recordLedger(
                user: $locked,
                type: PointTransaction::TYPE_ADMIN_ADJUST,
                delta: $delta,
                before: $before,
                after: $after,
                reason: "Admin adjustment: {$mandatoryReason}",
                refType: 'admin_user',
                refId: $adminActor->id,
                ip: $ip,
                ua: $ua
            );

            AuditLogger::log(
                action: 'points.admin_adjustment',
                subject: $locked,
                oldValues: ['points_balance' => $before],
                newValues: ['points_balance' => $after, 'delta' => $delta, 'reason' => $mandatoryReason],
                actor: $adminActor
            );

            return $tx;
        }, 3);
    }

    /**
     * Reconcile a user's points_balance against the sum of all their ledger transactions.
     *
     * @return array{user_id: string, balance: int, ledger_sum: int, is_drift: bool, drift_amount: int}
     */
    public function reconcileUserBalance(User $user): array
    {
        $balance = (int) $user->points_balance;
        $ledgerSum = (int) PointTransaction::where('user_id', $user->id)->sum('points_delta');
        $isDrift = ($balance !== $ledgerSum);

        return [
            'user_id' => $user->id,
            'balance' => $balance,
            'ledger_sum' => $ledgerSum,
            'is_drift' => $isDrift,
            'drift_amount' => $balance - $ledgerSum,
        ];
    }

    /**
     * Append-only ledger record creation.
     */
    public function recordLedger(
        User $user,
        string $type,
        int $delta,
        int $before,
        int $after,
        string $reason,
        ?string $refType = null,
        ?string $refId = null,
        ?string $ip = null,
        ?string $ua = null
    ): PointTransaction {
        return PointTransaction::create([
            'user_id' => $user->id,
            'type' => $type,
            'points_delta' => $delta,
            'balance_before' => $before,
            'balance_after' => $after,
            'reference_type' => $refType,
            'reference_id' => $refId ? (string) $refId : null,
            'reason' => $reason,
            'ip' => $ip,
            'user_agent' => $ua ? substr($ua, 0, 500) : null,
            'created_at' => now(),
        ]);
    }
}
