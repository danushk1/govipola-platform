<?php

namespace Modules\Advertising\Services;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Payments\PayHereGateway;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Models\AdCampaign;
use Modules\Advertising\Models\AdCampaignSlot;
use Modules\Advertising\Models\AdInvoice;
use Modules\Advertising\Models\AdPayment;
use RuntimeException;

class AdPaymentService
{
    public function __construct(
        protected AdSettingsService $settings,
        protected AdMediaService $mediaService,
        protected PayHereGateway $payHereGateway
    ) {}

    public function allowedMethodsFor(AdAdvertiser $advertiser): array
    {
        $globalBank = $this->settings->bool('bank_transfer_enabled', true);
        $globalPayHere = $this->settings->bool('payhere_enabled', true);

        $override = $advertiser->payment_method_override;
        if ($override === AdPayment::METHOD_BANK_TRANSFER) {
            return ['bank_transfer' => true, 'payhere' => false];
        }
        if ($override === AdPayment::METHOD_PAYHERE) {
            return ['bank_transfer' => false, 'payhere' => true];
        }

        return [
            'bank_transfer' => $globalBank,
            'payhere' => $globalPayHere,
        ];
    }

    public function createInvoiceForCampaign(AdCampaign $campaign, array $quote, ?User $actor = null): AdInvoice
    {
        $prefix = $this->settings->string('invoice_prefix', 'INV-AD-');
        $invoiceNumber = $prefix . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

        $invoice = AdInvoice::create([
            'invoice_number' => $invoiceNumber,
            'campaign_id' => $campaign->id,
            'advertiser_id' => $campaign->advertiser_id,
            'subtotal_rs' => $quote['subtotal_rs'],
            'discount_rs' => $quote['discount_rs'],
            'vat_rate_pct' => $quote['vat_rate_pct'],
            'vat_rs' => $quote['vat_rs'],
            'total_rs' => $quote['total_rs'],
            'currency' => $quote['currency'] ?? 'Rs.',
            'status' => ((float) $quote['total_rs'] <= 0.0) ? AdInvoice::STATUS_PAID : AdInvoice::STATUS_PENDING_PAYMENT,
            'line_items' => $quote['line_items'],
            'issued_at' => now(),
            'paid_at' => ((float) $quote['total_rs'] <= 0.0) ? now() : null,
        ]);

        AuditLogger::log(
            action: 'ads.invoice_created',
            subject: $invoice,
            oldValues: null,
            newValues: [
                'invoice_number' => $invoice->invoice_number,
                'campaign_id' => $campaign->id,
                'total_rs' => $invoice->total_rs,
                'status' => $invoice->status,
                'actor_type' => 'advertiser',
            ],
            actor: $actor
        );

        return $invoice;
    }

    /**
     * Bank Transfer payment initiation + slip upload.
     */
    public function submitBankSlip(
        AdInvoice $invoice,
        AdAdvertiser $advertiser,
        UploadedFile $slipFile,
        string $idempotencyKey,
        string $ip = '127.0.0.1',
        ?string $ua = null
    ): AdPayment {
        $allowed = $this->allowedMethodsFor($advertiser);
        if (! $allowed['bank_transfer']) {
            throw new RuntimeException('Bank transfer payment method is disabled for your account.');
        }

        $slipPath = $this->mediaService->storePaymentSlip($slipFile);

        return DB::transaction(function () use ($invoice, $advertiser, $slipPath, $idempotencyKey, $ip, $ua) {
            $existing = AdPayment::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }

            $lockedInvoice = AdInvoice::where('id', $invoice->id)->lockForUpdate()->firstOrFail();
            if ($lockedInvoice->advertiser_id !== $advertiser->id) {
                throw new RuntimeException('Unauthorized invoice access.');
            }
            if ($lockedInvoice->status === AdInvoice::STATUS_PAID) {
                throw new RuntimeException('This invoice is already paid.');
            }

            $prefix = $this->settings->string('bank_reference_prefix', 'AD-');
            $reference = $prefix . strtoupper(substr($lockedInvoice->id, -8)) . '-' . strtoupper(Str::random(4));

            $payment = AdPayment::create([
                'invoice_id' => $lockedInvoice->id,
                'advertiser_id' => $advertiser->id,
                'method' => AdPayment::METHOD_BANK_TRANSFER,
                'reference' => $reference,
                'amount_rs' => $lockedInvoice->total_rs,
                'slip_path' => $slipPath,
                'idempotency_key' => $idempotencyKey,
                'status' => AdPayment::STATUS_PAYMENT_REVIEW,
                'metadata' => ['ip' => $ip, 'user_agent' => $ua ? substr($ua, 0, 255) : null],
            ]);

            $lockedInvoice->status = AdInvoice::STATUS_PAYMENT_REVIEW;
            $lockedInvoice->save();

            AuditLogger::log(
                action: 'ads.payment_slip_uploaded',
                subject: $payment,
                oldValues: ['status' => AdInvoice::STATUS_PENDING_PAYMENT],
                newValues: [
                    'invoice_id' => $lockedInvoice->id,
                    'reference' => $reference,
                    'amount_rs' => $payment->amount_rs,
                    'ip' => $ip,
                    'user_agent' => $ua ? substr($ua, 0, 255) : null,
                    'actor_type' => 'advertiser',
                ],
                actor: $advertiser->user
            );

            return $payment;
        }, 3);
    }

    /**
     * Initiate PayHere checkout using credentials & hash algorithm from the existing PayHereGateway driver.
     *
     * @return array{payment: AdPayment, checkout_url: string, params: array<string, mixed>}
     */
    public function initiatePayHere(
        AdInvoice $invoice,
        AdAdvertiser $advertiser,
        string $idempotencyKey,
        string $ip = '127.0.0.1',
        ?string $ua = null
    ): array {
        $allowed = $this->allowedMethodsFor($advertiser);
        if (! $allowed['payhere']) {
            throw new RuntimeException('Online PayHere payment is disabled for your account.');
        }

        $payment = DB::transaction(function () use ($invoice, $advertiser, $idempotencyKey, $ip, $ua) {
            $existing = AdPayment::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }

            $lockedInvoice = AdInvoice::where('id', $invoice->id)->lockForUpdate()->firstOrFail();
            if ($lockedInvoice->advertiser_id !== $advertiser->id) {
                throw new RuntimeException('Unauthorized invoice access.');
            }
            if ($lockedInvoice->status === AdInvoice::STATUS_PAID) {
                throw new RuntimeException('This invoice is already paid.');
            }

            $reference = 'PH-AD-' . strtoupper(substr($lockedInvoice->id, -8)) . '-' . strtoupper(Str::random(4));

            $payment = AdPayment::create([
                'invoice_id' => $lockedInvoice->id,
                'advertiser_id' => $advertiser->id,
                'method' => AdPayment::METHOD_PAYHERE,
                'reference' => $reference,
                'amount_rs' => $lockedInvoice->total_rs,
                'idempotency_key' => $idempotencyKey,
                'status' => AdPayment::STATUS_PENDING_PAYMENT,
                'metadata' => ['ip' => $ip, 'user_agent' => $ua ? substr($ua, 0, 255) : null],
            ]);

            AuditLogger::log(
                action: 'ads.payhere_initiated',
                subject: $payment,
                oldValues: null,
                newValues: [
                    'invoice_id' => $lockedInvoice->id,
                    'amount_rs' => $payment->amount_rs,
                    'ip' => $ip,
                    'user_agent' => $ua ? substr($ua, 0, 255) : null,
                    'actor_type' => 'advertiser',
                ],
                actor: $advertiser->user
            );

            return $payment;
        }, 3);

        $merchantId = $this->payHereGateway->getMerchantId();
        $merchantSecret = $this->payHereGateway->getMerchantSecret();
        $amountFormatted = number_format((float) $payment->amount_rs, 2, '.', '');
        $currency = 'LKR';

        $hash = strtoupper(
            md5(
                $merchantId
                . $payment->id
                . $amountFormatted
                . $currency
                . strtoupper(md5($merchantSecret))
            )
        );

        $nameParts = explode(' ', trim((string) $advertiser->contact_name));

        return [
            'payment' => $payment,
            'checkout_url' => $this->payHereGateway->getCheckoutUrl(),
            'params' => [
                'merchant_id' => $merchantId,
                'return_url' => route('ads.payments.payhere.return', ['payment_id' => $payment->id]),
                'cancel_url' => route('ads.invoices.show', $invoice),
                'notify_url' => route('ads.payments.payhere.notify'),
                'order_id' => $payment->id,
                'items' => 'Govipola Ad Invoice ' . $invoice->invoice_number,
                'currency' => $currency,
                'amount' => $amountFormatted,
                'first_name' => $nameParts[0] ?? 'Advertiser',
                'last_name' => $nameParts[1] ?? 'Govipola',
                'email' => $advertiser->contact_email ?: 'ads@govipola.lk',
                'phone' => $advertiser->contact_phone ?: '0770000000',
                'address' => $advertiser->address ?: 'Sri Lanka',
                'city' => 'Colombo',
                'country' => 'Sri Lanka',
                'hash' => $hash,
            ],
        ];
    }

    /**
     * Handle PayHere IPN webhook strictly with signature, amount, merchant ID, and idempotency checks.
     *
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, status: string, message: string}
     */
    public function handlePayHereWebhook(array $payload, string $ip = '127.0.0.1', ?string $ua = null): array
    {
        $merchantId = (string) ($payload['merchant_id'] ?? '');
        $orderId = (string) ($payload['order_id'] ?? '');
        $payhereAmount = (string) ($payload['payhere_amount'] ?? '');
        $payhereCurrency = (string) ($payload['payhere_currency'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $md5sig = (string) ($payload['md5sig'] ?? '');
        $gatewayPaymentId = $payload['payment_id'] ?? null;

        if ($merchantId !== $this->payHereGateway->getMerchantId()) {
            return ['success' => false, 'status' => 'invalid_merchant', 'message' => 'Invalid merchant identifier'];
        }

        $expectedSig = strtoupper(
            md5(
                $merchantId
                . $orderId
                . $payhereAmount
                . $payhereCurrency
                . $statusCode
                . strtoupper(md5($this->payHereGateway->getMerchantSecret()))
            )
        );

        if (! hash_equals($expectedSig, strtoupper($md5sig))) {
            AuditLogger::log(
                action: 'ads.payhere_signature_mismatch',
                subject: null,
                oldValues: null,
                newValues: ['order_id' => $orderId, 'ip' => $ip]
            );

            return ['success' => false, 'status' => 'invalid_signature', 'message' => 'Cryptographic signature verification failed'];
        }

        return DB::transaction(function () use ($orderId, $payhereAmount, $payhereCurrency, $statusCode, $gatewayPaymentId, $ip, $ua) {
            $lockedPayment = AdPayment::where('id', $orderId)->lockForUpdate()->first();
            if (! $lockedPayment) {
                return ['success' => false, 'status' => 'not_found', 'message' => 'Ad payment record not found'];
            }

            if ($lockedPayment->status === AdPayment::STATUS_PAID) {
                return ['success' => true, 'status' => 'already_paid', 'message' => 'Payment already processed'];
            }

            $expectedAmount = number_format((float) $lockedPayment->amount_rs, 2, '.', '');
            if ($payhereCurrency !== 'LKR' || (float) $payhereAmount !== (float) $expectedAmount) {
                return ['success' => false, 'status' => 'amount_mismatch', 'message' => 'Amount or currency mismatch'];
            }

            if ($statusCode === '2') {
                $this->finalizePaidTransaction($lockedPayment, $gatewayPaymentId, null, $ip, $ua);

                return ['success' => true, 'status' => 'paid', 'message' => 'Ad payment verified and marked paid'];
            }

            $lockedPayment->status = AdPayment::STATUS_FAILED;
            $lockedPayment->gateway_ref = $gatewayPaymentId;
            $lockedPayment->rejection_reason = 'PayHere status: ' . $statusCode;
            $lockedPayment->save();

            return ['success' => false, 'status' => 'failed', 'message' => 'PayHere transaction did not succeed'];
        }, 3);
    }

    public function approveBankSlip(AdPayment $payment, User $financeUser, string $ip = '127.0.0.1', ?string $ua = null): AdPayment
    {
        return DB::transaction(function () use ($payment, $financeUser, $ip, $ua) {
            $lockedPayment = AdPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($lockedPayment->status === AdPayment::STATUS_PAID) {
                return $lockedPayment;
            }

            return $this->finalizePaidTransaction($lockedPayment, 'BANK_' . $lockedPayment->reference, $financeUser, $ip, $ua);
        }, 3);
    }

    public function rejectPayment(AdPayment $payment, User $financeUser, string $reason, string $ip = '127.0.0.1', ?string $ua = null): AdPayment
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        return DB::transaction(function () use ($payment, $financeUser, $reason, $ip, $ua) {
            $lockedPayment = AdPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            $lockedInvoice = AdInvoice::where('id', $lockedPayment->invoice_id)->lockForUpdate()->firstOrFail();

            $oldStatus = $lockedPayment->status;
            $lockedPayment->status = AdPayment::STATUS_REJECTED;
            $lockedPayment->rejection_reason = trim($reason);
            $lockedPayment->approved_by = $financeUser->id;
            $lockedPayment->approved_at = now();
            $lockedPayment->save();

            if ($lockedInvoice->status !== AdInvoice::STATUS_PAID) {
                $lockedInvoice->status = AdInvoice::STATUS_PENDING_PAYMENT;
                $lockedInvoice->save();
            }

            AuditLogger::log(
                action: 'ads.payment_rejected',
                subject: $lockedPayment,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => AdPayment::STATUS_REJECTED, 'reason' => trim($reason), 'ip' => $ip, 'user_agent' => $ua],
                actor: $financeUser
            );

            return $lockedPayment;
        }, 3);
    }

    public function refundPayment(AdPayment $payment, User $financeUser, string $reason, string $ip = '127.0.0.1', ?string $ua = null): AdPayment
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A refund/credit note reason is required.');
        }

        return DB::transaction(function () use ($payment, $financeUser, $reason, $ip, $ua) {
            $lockedPayment = AdPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            $lockedInvoice = AdInvoice::where('id', $lockedPayment->invoice_id)->lockForUpdate()->firstOrFail();

            $lockedPayment->status = AdPayment::STATUS_REFUNDED;
            $lockedPayment->rejection_reason = trim($reason);
            $lockedPayment->save();

            $lockedInvoice->status = AdInvoice::STATUS_REFUNDED;
            $lockedInvoice->save();

            $campaign = AdCampaign::where('id', $lockedInvoice->campaign_id)->lockForUpdate()->first();
            if ($campaign && ! in_array($campaign->status, [AdCampaign::STATUS_COMPLETED, AdCampaign::STATUS_CANCELLED], true)) {
                $campaign->status = AdCampaign::STATUS_PAUSED;
                $campaign->save();
                AdCampaignSlot::where('campaign_id', $campaign->id)->update(['status' => AdCampaign::STATUS_PAUSED]);
            }

            AuditLogger::log(
                action: 'ads.payment_refunded',
                subject: $lockedPayment,
                oldValues: ['status' => AdPayment::STATUS_PAID],
                newValues: ['status' => AdPayment::STATUS_REFUNDED, 'reason' => trim($reason), 'ip' => $ip, 'user_agent' => $ua],
                actor: $financeUser
            );

            return $lockedPayment;
        }, 3);
    }

    protected function finalizePaidTransaction(
        AdPayment $lockedPayment,
        ?string $gatewayRef,
        ?User $actor,
        string $ip,
        ?string $ua
    ): AdPayment {
        $lockedInvoice = AdInvoice::where('id', $lockedPayment->invoice_id)->lockForUpdate()->firstOrFail();
        $lockedCampaign = AdCampaign::where('id', $lockedInvoice->campaign_id)->lockForUpdate()->firstOrFail();

        $lockedPayment->status = AdPayment::STATUS_PAID;
        if ($gatewayRef) {
            $lockedPayment->gateway_ref = $gatewayRef;
        }
        $lockedPayment->approved_by = $actor?->id;
        $lockedPayment->approved_at = now();
        $lockedPayment->save();

        $lockedInvoice->status = AdInvoice::STATUS_PAID;
        $lockedInvoice->paid_at = now();
        $lockedInvoice->save();

        // Transition campaign according to its moderation status
        if ($lockedCampaign->moderation_status === AdCampaign::MOD_APPROVED) {
            $lockedCampaign->status = AdCampaign::STATUS_ACTIVE;
        } elseif ($lockedCampaign->status === AdCampaign::STATUS_PENDING_PAYMENT) {
            $lockedCampaign->status = AdCampaign::STATUS_PENDING_REVIEW;
        }
        $lockedCampaign->save();

        AdCampaignSlot::where('campaign_id', $lockedCampaign->id)
            ->update(['status' => $lockedCampaign->status]);

        AuditLogger::log(
            action: 'ads.payment_paid',
            subject: $lockedPayment,
            oldValues: ['invoice_status' => AdInvoice::STATUS_PENDING_PAYMENT],
            newValues: [
                'invoice_id' => $lockedInvoice->id,
                'campaign_id' => $lockedCampaign->id,
                'method' => $lockedPayment->method,
                'amount_rs' => $lockedPayment->amount_rs,
                'ip' => $ip,
                'user_agent' => $ua ? substr($ua, 0, 255) : null,
            ],
            actor: $actor
        );

        app(AdServer::class)->flushSlotCaches();

        return $lockedPayment;
    }
}
