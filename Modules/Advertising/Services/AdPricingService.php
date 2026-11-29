<?php

namespace Modules\Advertising\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Models\AdPriceRule;
use Modules\Advertising\Models\AdSlot;

class AdPricingService
{
    public function __construct(
        protected AdSettingsService $settings
    ) {}

    /**
     * Compute itemized campaign quote on the server from slots, duration, targeting multipliers,
     * price rules, advertiser overrides, and optional VAT.
     *
     * @param  Collection<int, AdSlot>  $slots
     * @param  array{districts?:array<int,string>,crops?:array<int,string>,user_roles?:array<int,string>,languages?:array<int,string>}  $targeting
     * @return array<string, mixed>
     */
    public function calculateQuote(
        AdAdvertiser $advertiser,
        Collection $slots,
        Carbon $startsAt,
        Carbon $endsAt,
        array $targeting = []
    ): array {
        $days = max(1, (int) ceil($startsAt->diffInHours($endsAt, true) / 24));
        $billableDays = max(0, $days - (int) $advertiser->free_trial_days);

        // Targeting multiplier calculation
        $targetMultiplier = 1.0;
        $appliedMultipliers = [];

        $dimensionMap = [
            'districts' => ['enabled_key' => 'target_district_enabled', 'mult_key' => 'target_district_multiplier', 'dim' => 'district'],
            'crops' => ['enabled_key' => 'target_crop_enabled', 'mult_key' => 'target_crop_multiplier', 'dim' => 'crop'],
            'user_roles' => ['enabled_key' => 'target_role_enabled', 'mult_key' => 'target_role_multiplier', 'dim' => 'user_role'],
            'languages' => ['enabled_key' => 'target_language_enabled', 'mult_key' => 'target_language_multiplier', 'dim' => 'language'],
        ];

        foreach ($dimensionMap as $inputKey => $cfg) {
            if (! empty($targeting[$inputKey]) && $this->settings->bool($cfg['enabled_key'], true)) {
                $mult = max(1.0, $this->settings->float($cfg['mult_key'], 1.0));
                $ruleMult = AdPriceRule::where('is_active', true)
                    ->where('rule_type', 'target_multiplier')
                    ->where('dimension', $cfg['dim'])
                    ->max('multiplier');
                if ($ruleMult && (float) $ruleMult > $mult) {
                    $mult = (float) $ruleMult;
                }
                $targetMultiplier *= $mult;
                $appliedMultipliers[$cfg['dim']] = $mult;
            }
        }

        $lineItems = [];
        $subtotal = 0.0;

        foreach ($slots as $slot) {
            if ($advertiser->custom_price_override_rs !== null) {
                $slotBase = round((float) $advertiser->custom_price_override_rs * $billableDays, 2);
            } else {
                $slotBase = $this->computeSlotBasePrice($slot, $billableDays);
            }

            $slotTotal = round($slotBase * $targetMultiplier, 2);
            $subtotal += $slotTotal;

            $lineItems[] = [
                'slot_id' => $slot->id,
                'slot_key' => $slot->key,
                'label' => $slot->label_en,
                'days' => $days,
                'billable_days' => $billableDays,
                'base_amount_rs' => $slotBase,
                'target_multiplier' => round($targetMultiplier, 3),
                'line_total_rs' => $slotTotal,
            ];
        }

        $subtotal = round($subtotal, 2);

        // Duration discount tier + advertiser custom discount (pick highest discount or stack safely capped <= 90%)
        $ruleDiscountPct = (float) (AdPriceRule::where('is_active', true)
            ->where('rule_type', 'duration_discount')
            ->where(function ($q) use ($days) {
                $q->whereNull('min_days')->orWhere('min_days', '<=', $days);
            })
            ->max('discount_pct') ?? 0.0);

        $customDiscountPct = $advertiser->custom_discount_pct !== null ? (float) $advertiser->custom_discount_pct : 0.0;
        $effectiveDiscountPct = min(90.0, max($ruleDiscountPct, $customDiscountPct));
        $discountRs = round($subtotal * ($effectiveDiscountPct / 100), 2);
        $afterDiscount = max(0.0, round($subtotal - $discountRs, 2));

        // Optional VAT
        $vatEnabled = $this->settings->bool('vat_enabled', false);
        $vatRate = $vatEnabled ? max(0.0, $this->settings->float('vat_rate_pct', 18.0)) : 0.0;
        $vatRs = $vatEnabled ? round($afterDiscount * ($vatRate / 100), 2) : 0.0;
        $totalRs = round($afterDiscount + $vatRs, 2);

        return [
            'days' => $days,
            'billable_days' => $billableDays,
            'currency' => $this->settings->string('currency', 'Rs.'),
            'subtotal_rs' => $subtotal,
            'discount_pct' => $effectiveDiscountPct,
            'discount_rs' => $discountRs,
            'vat_enabled' => $vatEnabled,
            'vat_rate_pct' => $vatRate,
            'vat_rs' => $vatRs,
            'total_rs' => $totalRs,
            'target_multiplier' => round($targetMultiplier, 3),
            'applied_multipliers' => $appliedMultipliers,
            'line_items' => $lineItems,
        ];
    }

    protected function computeSlotBasePrice(AdSlot $slot, int $billableDays): float
    {
        if ($billableDays <= 0) {
            return 0.0;
        }

        $months = intdiv($billableDays, 30);
        $remAfterMonths = $billableDays % 30;
        $weeks = intdiv($remAfterMonths, 7);
        $days = $remAfterMonths % 7;

        $total = ($months * (float) $slot->price_month_rs)
            + ($weeks * (float) $slot->price_week_rs)
            + ($days * (float) $slot->price_day_rs);

        return round($total, 2);
    }
}
