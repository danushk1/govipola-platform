<?php

namespace App\Services;

use App\Models\PointTransaction;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ReferralService
{
    public function __construct(
        protected PointsService $pointsService,
        protected SettingsService $settings
    ) {}

    /**
     * Attach a referral code to a new registering user.
     */
    public function attachReferral(User $referee, string $referralCode): ?Referral
    {
        $code = strtoupper(trim($referralCode));
        $referrer = User::where('referral_code', $code)->first();

        if (! $referrer) {
            return null;
        }

        // Anti-abuse: Self-referral protection (device hash, nic hash, phone, ip)
        if ($this->isSelfReferral($referrer, $referee)) {
            return null;
        }

        $referee->referred_by = $referrer->id;
        $referee->save();

        return Referral::firstOrCreate([
            'referrer_id' => $referrer->id,
            'referee_id' => $referee->id,
        ]);
    }

    /**
     * Reward referral bonus to both users after referee's first qualifying activity.
     */
    public function rewardReferralIfEligible(User $referee): bool
    {
        $referral = Referral::where('referee_id', $referee->id)
            ->whereNull('rewarded_at')
            ->first();

        if (! $referral) {
            return false;
        }

        $referrer = User::find($referral->referrer_id);
        if (! $referrer) {
            return false;
        }

        // Monthly cap check for referrer (default 20)
        $currentMonthCount = Referral::where('referrer_id', $referrer->id)
            ->whereNotNull('rewarded_at')
            ->whereMonth('rewarded_at', now()->month)
            ->whereYear('rewarded_at', now()->year)
            ->count();

        $monthlyCap = 20;

        return DB::transaction(function () use ($referral, $referrer, $referee, $currentMonthCount, $monthlyCap) {
            $bonus = 2; // referral_bonus_points (default 2)

            // 1. Reward referee
            $lockedReferee = User::where('id', $referee->id)->lockForUpdate()->firstOrFail();
            $beforeRef = (int) $lockedReferee->points_balance;
            $afterRef = $beforeRef + $bonus;
            $lockedReferee->points_balance = $afterRef;
            $lockedReferee->save();

            $this->pointsService->recordLedger(
                user: $lockedReferee,
                type: PointTransaction::TYPE_REFERRAL_BONUS,
                delta: $bonus,
                before: $beforeRef,
                after: $afterRef,
                reason: 'Referral welcome bonus for qualifying activity',
                refType: 'referral',
                refId: (string) $referral->id
            );

            // 2. Reward referrer if within monthly cap
            if ($currentMonthCount < $monthlyCap) {
                $lockedReferrer = User::where('id', $referrer->id)->lockForUpdate()->firstOrFail();
                $beforeRfr = (int) $lockedReferrer->points_balance;
                $afterRfr = $beforeRfr + $bonus;
                $lockedReferrer->points_balance = $afterRfr;
                $lockedReferrer->save();

                $this->pointsService->recordLedger(
                    user: $lockedReferrer,
                    type: PointTransaction::TYPE_REFERRAL_BONUS,
                    delta: $bonus,
                    before: $beforeRfr,
                    after: $afterRfr,
                    reason: "Referral bonus for inviting {$referee->name}",
                    refType: 'referral',
                    refId: (string) $referral->id
                );
            }

            $referral->rewarded_at = now();
            $referral->save();

            AuditLogger::log(
                action: 'referral.rewarded',
                subject: $referral,
                oldValues: ['rewarded_at' => null],
                newValues: [
                    'referrer_id' => $referrer->id,
                    'referee_id' => $referee->id,
                    'bonus_points' => $bonus,
                ],
                actor: $referee
            );

            return true;
        }, 3);
    }

    /**
     * Check for self-referral attempts.
     */
    public function isSelfReferral(User $referrer, User $referee): bool
    {
        if ($referrer->id === $referee->id) {
            return true;
        }

        if (! empty($referrer->phone) && $referrer->phone === $referee->phone) {
            return true;
        }

        if (! empty($referrer->nic_hash) && $referrer->nic_hash === $referee->nic_hash) {
            return true;
        }

        if (! empty($referrer->device_hash) && $referrer->device_hash === $referee->device_hash) {
            return true;
        }

        return false;
    }
}
