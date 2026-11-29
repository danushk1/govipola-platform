<?php

namespace Modules\Advertising\Services;

use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Models\AdCampaign;
use Modules\Advertising\Models\AdCampaignSlot;
use Modules\Advertising\Models\AdCreative;
use Modules\Advertising\Models\AdInvoice;
use Modules\Advertising\Models\AdPolicy;
use Modules\Advertising\Models\AdSlot;
use Modules\Advertising\Models\AdTarget;
use RuntimeException;

class AdModerationService
{
    public function __construct(
        protected AdSettingsService $settings,
        protected AdPricingService $pricingService,
        protected AdPaymentService $paymentService,
        protected AdSecurityService $securityService,
        protected AdMediaService $mediaService,
        protected AdServer $adServer
    ) {}

    /**
     * Create a campaign + creative + targeting + slot assignments + server-computed quote + invoice.
     *
     * @param  Collection<int, AdSlot>  $slots
     * @param  array<string, mixed>  $data
     * @return array{campaign: AdCampaign, invoice: AdInvoice, quote: array<string, mixed>}
     */
    public function createCampaign(
        AdAdvertiser $advertiser,
        Collection $slots,
        array $data,
        ?UploadedFile $imageFile = null
    ): array {
        if (! $advertiser->isActive()) {
            throw new RuntimeException('Your advertiser account is currently suspended.');
        }

        if ($slots->isEmpty()) {
            throw new InvalidArgumentException('Select at least one enabled ad slot.');
        }

        $policy = AdPolicy::where('is_active', true)->first();
        $category = strtolower(trim((string) ($data['category'] ?? 'services')));

        // Check prohibited category
        $prohibited = array_map('strtolower', (array) ($policy?->prohibited_categories ?? []));
        if (in_array($category, $prohibited, true)) {
            throw new InvalidArgumentException("Category '{$category}' is prohibited by Govipola advertising policy.");
        }

        // Check required registration number per category (e.g. fertiliser pesticide reg no.)
        $catRequired = (array) ($policy?->category_required_fields ?? []);
        if (! empty($catRequired[$category]['required']) && empty(trim((string) ($data['category_registration_no'] ?? '')))) {
            $label = $catRequired[$category]['label'] ?? 'Registration number';
            throw new InvalidArgumentException("{$label} is required for the '{$category}' category.");
        }

        // Max active ads check
        $maxActive = (int) ($policy?->max_active_ads_per_advertiser ?? 5);
        $currentCount = AdCampaign::where('advertiser_id', $advertiser->id)
            ->whereIn('status', [
                AdCampaign::STATUS_PENDING_PAYMENT,
                AdCampaign::STATUS_PENDING_REVIEW,
                AdCampaign::STATUS_APPROVED,
                AdCampaign::STATUS_ACTIVE,
            ])
            ->count();

        if ($currentCount >= $maxActive) {
            throw new RuntimeException("Maximum active campaign limit ({$maxActive}) reached for your account.");
        }

        $startsAt = Carbon::parse($data['starts_at'])->startOfDay();
        $endsAt = Carbon::parse($data['ends_at'])->endOfDay();
        if ($endsAt->lte($startsAt)) {
            throw new InvalidArgumentException('End date must be after start date.');
        }

        $days = max(1, (int) ceil($startsAt->diffInHours($endsAt, true) / 24));
        foreach ($slots as $slot) {
            if (! $slot->is_enabled) {
                throw new InvalidArgumentException("Ad slot '{$slot->key}' is disabled.");
            }
            if ($days < $slot->min_days || $days > $slot->max_days) {
                throw new InvalidArgumentException("Duration for '{$slot->label_en}' must be between {$slot->min_days} and {$slot->max_days} days.");
            }
        }

        // Validate copy & target URL strictly
        $this->securityService->assertSafeCopy((string) $data['title_en'], $data['body_en'] ?? null);
        $this->securityService->assertSafeCopy((string) ($data['title_si'] ?? ''), $data['body_si'] ?? null);
        $this->securityService->assertSafeCopy((string) ($data['title_ta'] ?? ''), $data['body_ta'] ?? null);

        $ctaType = (string) ($data['cta_type'] ?? 'link');
        $cleanTargetUrl = $this->securityService->validateTargetUrl((string) $data['target_url'], $ctaType, $policy);

        $imagePath = null;
        if ($imageFile) {
            $firstSlot = $slots->first();
            $imagePath = $this->mediaService->storeCreativeWebp(
                $imageFile,
                max(300, (int) $firstSlot->width),
                max(200, (int) $firstSlot->height)
            );
        }

        $targeting = [
            'districts' => array_values(array_filter((array) ($data['districts'] ?? []))),
            'crops' => array_values(array_filter((array) ($data['crops'] ?? []))),
            'user_roles' => array_values(array_filter((array) ($data['user_roles'] ?? []))),
            'languages' => array_values(array_filter((array) ($data['languages'] ?? []))),
        ];

        $quote = $this->pricingService->calculateQuote($advertiser, $slots, $startsAt, $endsAt, $targeting);

        $autoApprove = $advertiser->is_trusted_auto_approve && $this->settings->bool('auto_approve_trusted', true);
        $isZeroTotal = ((float) $quote['total_rs'] <= 0.0);

        $modStatus = $autoApprove ? AdCampaign::MOD_APPROVED : AdCampaign::MOD_PENDING;
        $initialStatus = $isZeroTotal
            ? ($autoApprove ? AdCampaign::STATUS_ACTIVE : AdCampaign::STATUS_PENDING_REVIEW)
            : AdCampaign::STATUS_PENDING_PAYMENT;

        return DB::transaction(function () use (
            $advertiser, $slots, $data, $category, $startsAt, $endsAt, $quote,
            $targeting, $imagePath, $ctaType, $cleanTargetUrl, $modStatus, $initialStatus, $policy
        ) {
            $campaign = AdCampaign::create([
                'advertiser_id' => $advertiser->id,
                'category' => $category,
                'category_registration_no' => $data['category_registration_no'] ?? null,
                'status' => $initialStatus,
                'moderation_status' => $modStatus,
                'moderated_at' => $modStatus === AdCampaign::MOD_APPROVED ? now() : null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'weight' => max(1, (int) ($data['weight'] ?? 1)),
                'frequency_cap_per_session' => $policy?->default_frequency_cap_per_session ?? 3,
                'total_quoted_rs' => $quote['subtotal_rs'],
                'discount_rs' => $quote['discount_rs'],
                'vat_rs' => $quote['vat_rs'],
                'net_amount_rs' => $quote['total_rs'],
            ]);

            $firstSlot = $slots->first();
            AdCreative::create([
                'campaign_id' => $campaign->id,
                'image_path' => $imagePath,
                'width' => (int) ($firstSlot?->width ?? 728),
                'height' => (int) ($firstSlot?->height ?? 90),
                'title_si' => trim((string) ($data['title_si'] ?? $data['title_en'])),
                'title_en' => trim((string) $data['title_en']),
                'title_ta' => trim((string) ($data['title_ta'] ?? $data['title_en'])),
                'body_si' => trim((string) ($data['body_si'] ?? $data['body_en'] ?? '')),
                'body_en' => trim((string) ($data['body_en'] ?? '')),
                'body_ta' => trim((string) ($data['body_ta'] ?? $data['body_en'] ?? '')),
                'cta_type' => $ctaType,
                'cta_label_si' => $data['cta_label_si'] ?? null,
                'cta_label_en' => $data['cta_label_en'] ?? null,
                'cta_label_ta' => $data['cta_label_ta'] ?? null,
                'target_url' => $cleanTargetUrl,
            ]);

            foreach ($slots as $slot) {
                AdCampaignSlot::create([
                    'campaign_id' => $campaign->id,
                    'slot_id' => $slot->id,
                    'status' => $initialStatus,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'created_at' => now(),
                ]);
            }

            AdTarget::create([
                'campaign_id' => $campaign->id,
                'districts' => $targeting['districts'] ?: null,
                'crops' => $targeting['crops'] ?: null,
                'user_roles' => $targeting['user_roles'] ?: null,
                'languages' => $targeting['languages'] ?: null,
            ]);

            $invoice = $this->paymentService->createInvoiceForCampaign($campaign, $quote, $advertiser->user);

            AuditLogger::log(
                action: 'ads.campaign_created',
                subject: $campaign,
                oldValues: null,
                newValues: [
                    'advertiser_id' => $advertiser->id,
                    'actor_type' => 'advertiser',
                    'status' => $campaign->status,
                    'moderation_status' => $campaign->moderation_status,
                    'net_amount_rs' => $campaign->net_amount_rs,
                ],
                actor: $advertiser->user
            );

            $this->adServer->flushSlotCaches();

            return [
                'campaign' => $campaign->fresh(['creatives', 'slots', 'target']),
                'invoice' => $invoice,
                'quote' => $quote,
            ];
        }, 3);
    }

    public function resubmitRejectedCampaign(
        AdCampaign $campaign,
        array $data,
        ?UploadedFile $imageFile = null
    ): AdCampaign {
        if ($campaign->moderation_status !== AdCampaign::MOD_REJECTED) {
            throw new RuntimeException('Only rejected campaigns can be resubmitted.');
        }

        $policy = AdPolicy::where('is_active', true)->first();
        $this->securityService->assertSafeCopy((string) $data['title_en'], $data['body_en'] ?? null);
        $this->securityService->assertSafeCopy((string) ($data['title_si'] ?? ''), $data['body_si'] ?? null);
        $this->securityService->assertSafeCopy((string) ($data['title_ta'] ?? ''), $data['body_ta'] ?? null);

        $ctaType = (string) ($data['cta_type'] ?? 'link');
        $cleanTargetUrl = $this->securityService->validateTargetUrl((string) $data['target_url'], $ctaType, $policy);

        $creative = $campaign->primaryCreative;
        $newImagePath = $imageFile ? $this->mediaService->storeCreativeWebp($imageFile) : $creative?->image_path;

        return DB::transaction(function () use ($campaign, $creative, $data, $ctaType, $cleanTargetUrl, $newImagePath) {
            if ($creative) {
                $creative->update([
                    'image_path' => $newImagePath,
                    'title_si' => trim((string) ($data['title_si'] ?? $data['title_en'])),
                    'title_en' => trim((string) $data['title_en']),
                    'title_ta' => trim((string) ($data['title_ta'] ?? $data['title_en'])),
                    'body_si' => trim((string) ($data['body_si'] ?? $data['body_en'] ?? '')),
                    'body_en' => trim((string) ($data['body_en'] ?? '')),
                    'body_ta' => trim((string) ($data['body_ta'] ?? $data['body_en'] ?? '')),
                    'cta_type' => $ctaType,
                    'target_url' => $cleanTargetUrl,
                ]);
            }

            $hasPaid = $campaign->invoices()->where('status', AdInvoice::STATUS_PAID)->exists();
            $campaign->moderation_status = AdCampaign::MOD_PENDING;
            $campaign->rejection_reason = null;
            $campaign->status = $hasPaid ? AdCampaign::STATUS_PENDING_REVIEW : AdCampaign::STATUS_PENDING_PAYMENT;
            $campaign->save();

            AdCampaignSlot::where('campaign_id', $campaign->id)->update(['status' => $campaign->status]);

            AuditLogger::log(
                action: 'ads.campaign_resubmitted',
                subject: $campaign,
                oldValues: ['moderation_status' => AdCampaign::MOD_REJECTED],
                newValues: ['moderation_status' => AdCampaign::MOD_PENDING, 'status' => $campaign->status, 'actor_type' => 'advertiser'],
                actor: $campaign->advertiser?->user
            );

            $this->adServer->flushSlotCaches();

            return $campaign->fresh();
        }, 3);
    }

    public function approveCampaign(AdCampaign $campaign, User $moderator): AdCampaign
    {
        return DB::transaction(function () use ($campaign, $moderator) {
            $locked = AdCampaign::where('id', $campaign->id)->lockForUpdate()->firstOrFail();
            $oldMod = $locked->moderation_status;
            $oldStatus = $locked->status;

            $isPaid = $locked->invoices()->where('status', AdInvoice::STATUS_PAID)->exists();

            $locked->moderation_status = AdCampaign::MOD_APPROVED;
            $locked->rejection_reason = null;
            $locked->moderated_by = $moderator->id;
            $locked->moderated_at = now();
            $locked->status = $isPaid ? AdCampaign::STATUS_ACTIVE : AdCampaign::STATUS_PENDING_PAYMENT;
            $locked->save();

            AdCampaignSlot::where('campaign_id', $locked->id)->update(['status' => $locked->status]);

            AuditLogger::log(
                action: 'ads.campaign_approved',
                subject: $locked,
                oldValues: ['moderation_status' => $oldMod, 'status' => $oldStatus],
                newValues: ['moderation_status' => AdCampaign::MOD_APPROVED, 'status' => $locked->status],
                actor: $moderator
            );

            $this->adServer->flushSlotCaches();

            return $locked;
        }, 3);
    }

    public function rejectCampaign(AdCampaign $campaign, User $moderator, string $reason): AdCampaign
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        return DB::transaction(function () use ($campaign, $moderator, $reason) {
            $locked = AdCampaign::where('id', $campaign->id)->lockForUpdate()->firstOrFail();
            $oldMod = $locked->moderation_status;

            $locked->moderation_status = AdCampaign::MOD_REJECTED;
            $locked->rejection_reason = trim($reason);
            $locked->moderated_by = $moderator->id;
            $locked->moderated_at = now();
            $locked->status = AdCampaign::STATUS_REJECTED;
            $locked->save();

            AdCampaignSlot::where('campaign_id', $locked->id)->update(['status' => AdCampaign::STATUS_REJECTED]);

            AuditLogger::log(
                action: 'ads.campaign_rejected',
                subject: $locked,
                oldValues: ['moderation_status' => $oldMod],
                newValues: ['moderation_status' => AdCampaign::MOD_REJECTED, 'reason' => trim($reason)],
                actor: $moderator
            );

            $this->adServer->flushSlotCaches();

            return $locked;
        }, 3);
    }

    public function pauseCampaign(AdCampaign $campaign, ?User $actor = null): AdCampaign
    {
        $oldStatus = $campaign->status;
        $campaign->status = AdCampaign::STATUS_PAUSED;
        $campaign->save();

        AdCampaignSlot::where('campaign_id', $campaign->id)->update(['status' => AdCampaign::STATUS_PAUSED]);

        AuditLogger::log('ads.campaign_paused', $campaign, ['status' => $oldStatus], ['status' => AdCampaign::STATUS_PAUSED], $actor);
        $this->adServer->flushSlotCaches();

        return $campaign;
    }

    public function resumeCampaign(AdCampaign $campaign, ?User $actor = null): AdCampaign
    {
        if ($campaign->moderation_status !== AdCampaign::MOD_APPROVED) {
            throw new RuntimeException('Approved moderation is required before resuming.');
        }
        $isPaid = $campaign->invoices()->where('status', AdInvoice::STATUS_PAID)->exists();
        if (! $isPaid) {
            throw new RuntimeException('Invoice payment is required before resuming.');
        }

        $oldStatus = $campaign->status;
        $campaign->status = AdCampaign::STATUS_ACTIVE;
        $campaign->save();

        AdCampaignSlot::where('campaign_id', $campaign->id)->update(['status' => AdCampaign::STATUS_ACTIVE]);

        AuditLogger::log('ads.campaign_resumed', $campaign, ['status' => $oldStatus], ['status' => AdCampaign::STATUS_ACTIVE], $actor);
        $this->adServer->flushSlotCaches();

        return $campaign;
    }

    /**
     * Extend campaign duration by N days, generating a fresh invoice for the extension.
     *
     * @return array{campaign: AdCampaign, invoice: AdInvoice}
     */
    public function extendCampaign(AdCampaign $campaign, int $extraDays): array
    {
        $extraDays = max(1, min(90, $extraDays));
        $campaign->loadMissing(['advertiser', 'slots', 'target']);

        $extStart = $campaign->ends_at->copy()->addSecond();
        $extEnd = $campaign->ends_at->copy()->addDays($extraDays);

        $targeting = [
            'districts' => $campaign->target?->districts ?? [],
            'crops' => $campaign->target?->crops ?? [],
            'user_roles' => $campaign->target?->user_roles ?? [],
            'languages' => $campaign->target?->languages ?? [],
        ];

        $quote = $this->pricingService->calculateQuote($campaign->advertiser, $campaign->slots, $extStart, $extEnd, $targeting);

        $campaign->ends_at = $extEnd;
        $campaign->save();
        AdCampaignSlot::where('campaign_id', $campaign->id)->update(['ends_at' => $extEnd]);

        $invoice = $this->paymentService->createInvoiceForCampaign($campaign, $quote, $campaign->advertiser->user);

        AuditLogger::log(
            'ads.campaign_extended',
            $campaign,
            null,
            ['extra_days' => $extraDays, 'new_ends_at' => $extEnd->toIso8601String(), 'invoice_id' => $invoice->id, 'actor_type' => 'advertiser'],
            $campaign->advertiser->user
        );

        $this->adServer->flushSlotCaches();

        return ['campaign' => $campaign->fresh(), 'invoice' => $invoice];
    }
}
