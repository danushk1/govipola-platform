<?php

namespace App\Services\Payments;

use App\Models\PlatformSetting;
use App\Models\PointPack;
use App\Models\PointPurchase;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PointsService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PayHereGateway implements PaymentGateway
{
    protected string $merchantId;
    protected string $merchantSecret;
    protected string $appId;
    protected string $appSecret;
    protected string $checkoutUrl;
    protected bool $isSandbox;

    public function __construct(
        protected PointsService $pointsService
    ) {
        $dbMerchantId = null;
        $dbMerchantSecret = null;
        $dbAppId = null;
        $dbAppSecret = null;
        $dbSandbox = null;
        $dbCheckoutUrl = null;

        try {
            $dbMerchantId = PlatformSetting::get('payhere_merchant_id');
            $dbMerchantSecret = PlatformSetting::get('payhere_merchant_secret');
            $dbAppId = PlatformSetting::get('payhere_app_id');
            $dbAppSecret = PlatformSetting::get('payhere_app_secret');
            $dbSandbox = PlatformSetting::get('payhere_sandbox');
            $dbCheckoutUrl = PlatformSetting::get('payment_gateway_checkout_url');
        } catch (\Throwable) {
            // Safe fallback before migrations or during early boot
        }

        $this->merchantId = filled($dbMerchantId)
            ? (string) $dbMerchantId
            : (string) config('services.payhere.merchant_id', env('PAYHERE_MERCHANT_ID', '1220000'));

        $this->merchantSecret = filled($dbMerchantSecret)
            ? (string) $dbMerchantSecret
            : (string) config('services.payhere.merchant_secret', env('PAYHERE_MERCHANT_SECRET', 'test_secret_key_govipola'));

        $this->appId = filled($dbAppId)
            ? (string) $dbAppId
            : (string) config('services.payhere.app_id', env('PAYHERE_APP_ID', ''));

        $this->appSecret = filled($dbAppSecret)
            ? (string) $dbAppSecret
            : (string) config('services.payhere.app_secret', env('PAYHERE_APP_SECRET', ''));

        $this->isSandbox = $dbSandbox !== null && $dbSandbox !== ''
            ? filter_var($dbSandbox, FILTER_VALIDATE_BOOLEAN)
            : (bool) config('services.payhere.sandbox', env('PAYHERE_SANDBOX', true));

        $this->checkoutUrl = filled($dbCheckoutUrl)
            ? (string) $dbCheckoutUrl
            : ($this->isSandbox
                ? 'https://sandbox.payhere.lk/pay/checkout'
                : 'https://www.payhere.lk/pay/checkout');
    }

    public function isSandbox(): bool
    {
        return $this->isSandbox;
    }

    public function getMerchantId(): string
    {
        return $this->merchantId;
    }

    public function getMerchantSecret(): string
    {
        return $this->merchantSecret;
    }

    public function getCheckoutUrl(): string
    {
        return $this->checkoutUrl;
    }

    /**
     * Initiate a pending PointPurchase record with idempotency key.
     */
    public function initiatePurchase(
        User $user,
        PointPack $pack,
        string $idempotencyKey,
        array $extraData = []
    ): PointPurchase {
        // Prevent duplicate initiation on double submission
        $existing = PointPurchase::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $purchase = PointPurchase::create([
            'user_id' => $user->id,
            'pack_id' => $pack->id,
            'gateway' => PointPurchase::GATEWAY_PAYHERE,
            'status' => PointPurchase::STATUS_PENDING,
            'amount_rs' => $pack->price_rs,
            'points' => $pack->points,
            'idempotency_key' => $idempotencyKey,
        ]);

        AuditLogger::log(
            action: 'payment.payhere_initiated',
            subject: $purchase,
            oldValues: null,
            newValues: [
                'purchase_id' => $purchase->id,
                'amount_rs' => $purchase->amount_rs,
                'points' => $purchase->points,
            ],
            actor: $user
        );

        return $purchase;
    }

    /**
     * Generate MD5 checkout hash and payload parameters required by PayHere redirect.
     *
     * @return array<string, mixed>
     */
    public function generateCheckoutParams(PointPurchase $purchase, User $user): array
    {
        $amountFormatted = number_format((float) $purchase->amount_rs, 2, '.', '');
        $currency = 'LKR';

        // Formula: strtoupper(md5(merchant_id + order_id + amount + currency + strtoupper(md5(merchant_secret))))
        $hash = strtoupper(
            md5(
                $this->merchantId .
                $purchase->id .
                $amountFormatted .
                $currency .
                strtoupper(md5($this->merchantSecret))
            )
        );

        $nameParts = explode(' ', trim((string) ($user->getAttributes()['name'] ?? 'User')));
        $firstName = $nameParts[0] ?? 'User';
        $lastName = $nameParts[1] ?? 'Govipola';
        $email = ($user->getAttributes()['email'] ?? null) ?: 'buyer@govipola.lk';
        $phone = ($user->getAttributes()['phone'] ?? null) ?: '0770000000';
        $city = ($user->getAttributes()['city'] ?? null) ?: 'Colombo';

        return [
            'action_url' => $this->checkoutUrl,
            'merchant_id' => $this->merchantId,
            'return_url' => route('payhere.return'),
            'cancel_url' => route('payhere.cancel'),
            'notify_url' => route('payhere.notify'),
            'order_id' => $purchase->id,
            'items' => 'Govipola Points — ' . $purchase->points . ' Points',
            'currency' => $currency,
            'amount' => $amountFormatted,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'address' => $city,
            'city' => $city,
            'country' => 'Sri Lanka',
            'hash' => $hash,
        ];
    }

    /**
     * Process verified server-to-server IPN webhook notification from PayHere.
     * Never trusts the browser return URL!
     */
    public function handleWebhook(array $payload, ?string $signature = null): array
    {
        $merchantId = $payload['merchant_id'] ?? '';
        $orderId = $payload['order_id'] ?? '';
        $payhereAmount = $payload['payhere_amount'] ?? '';
        $payhereCurrency = $payload['payhere_currency'] ?? '';
        $statusCode = (string) ($payload['status_code'] ?? '');
        $md5sig = $payload['md5sig'] ?? '';
        $paymentId = $payload['payment_id'] ?? null;

        // 1. Verify Merchant ID
        if ($merchantId !== $this->merchantId) {
            AuditLogger::log(
                action: 'payment.payhere_invalid_merchant',
                subject: null,
                oldValues: null,
                newValues: ['merchant_id_received' => $merchantId]
            );
            return [
                'success' => false,
                'purchase_id' => null,
                'message' => 'Invalid merchant identifier',
            ];
        }

        // 2. Cryptographic signature check (Formula: md5(merchant_id + order_id + payhere_amount + payhere_currency + status_code + md5(merchant_secret)))
        $expectedHash = strtoupper(
            md5(
                $merchantId .
                $orderId .
                $payhereAmount .
                $payhereCurrency .
                $statusCode .
                strtoupper(md5($this->merchantSecret))
            )
        );

        if (! hash_equals($expectedHash, strtoupper($md5sig))) {
            AuditLogger::log(
                action: 'payment.payhere_signature_mismatch',
                subject: null,
                oldValues: null,
                newValues: ['order_id' => $orderId, 'status_code' => $statusCode]
            );
            return [
                'success' => false,
                'purchase_id' => $orderId,
                'message' => 'Cryptographic signature verification failed',
            ];
        }

        // 3. Find the matching PointPurchase record
        $purchase = PointPurchase::where('id', $orderId)->first();
        if (! $purchase) {
            return [
                'success' => false,
                'purchase_id' => $orderId,
                'message' => 'Purchase order record not found',
            ];
        }

        // 4. Verify currency and exact amount
        $expectedAmount = number_format((float) $purchase->amount_rs, 2, '.', '');
        if ($payhereCurrency !== 'LKR' || (float) $payhereAmount !== (float) $expectedAmount) {
            AuditLogger::log(
                action: 'payment.payhere_amount_mismatch',
                subject: $purchase,
                oldValues: ['expected_amount' => $expectedAmount, 'currency' => 'LKR'],
                newValues: ['received_amount' => $payhereAmount, 'currency' => $payhereCurrency]
            );
            return [
                'success' => false,
                'purchase_id' => $orderId,
                'message' => 'Amount or currency mismatch',
            ];
        }

        // 5. Check PayHere payment status code: 2 = Success, 0 = Pending, -1 = Canceled, -2 = Failed, -3 = Chargedback
        if ($statusCode === '2') {
            // Credit points through PointsService inside atomic transaction
            $this->pointsService->creditPurchasedPoints($purchase, $paymentId);

            AuditLogger::log(
                action: 'payment.payhere_completed',
                subject: $purchase,
                oldValues: ['status' => PointPurchase::STATUS_PENDING],
                newValues: [
                    'status' => PointPurchase::STATUS_PAID,
                    'payment_id' => $paymentId,
                    'points_credited' => $purchase->points,
                ]
            );

            return [
                'success' => true,
                'purchase_id' => $purchase->id,
                'message' => 'Payment verified and points credited successfully',
            ];
        }

        // Mark failed or canceled
        $purchase->update([
            'status' => PointPurchase::STATUS_FAILED,
            'gateway_ref' => $paymentId,
            'rejection_reason' => 'PayHere status code: ' . $statusCode,
        ]);

        AuditLogger::log(
            action: 'payment.payhere_failed_status',
            subject: $purchase,
            oldValues: null,
            newValues: ['status_code' => $statusCode, 'gateway_ref' => $paymentId]
        );

        return [
            'success' => false,
            'purchase_id' => $purchase->id,
            'message' => 'Payment marked failed or canceled by gateway',
        ];
    }

    /**
     * Automatically verify and credit points on Online Payment Gateway return_url
     * so successful gateway payments do NOT wait for manual admin approval:
     * 1) Uses PayHere Retrieval API when a Business App ID & Secret are configured.
     * 2) On local Sandbox localhost (where external IPN webhooks cannot reach 127.0.0.1/localhost),
     *    verifies the authenticated owner's pending order return and credits idempotently.
     */
    public function verifyAndCreditReturn(PointPurchase $purchase, ?User $actingUser, string $requestHost): array
    {
        if ($purchase->gateway !== PointPurchase::GATEWAY_PAYHERE) {
            return [
                'credited' => false,
                'already_paid' => false,
                'method' => 'unverified',
                'purchase' => $purchase,
            ];
        }

        if ($purchase->status === PointPurchase::STATUS_PAID) {
            return [
                'credited' => false,
                'already_paid' => true,
                'method' => 'already_paid',
                'purchase' => $purchase,
            ];
        }

        if ($purchase->status !== PointPurchase::STATUS_PENDING) {
            return [
                'credited' => false,
                'already_paid' => false,
                'method' => 'unverified',
                'purchase' => $purchase,
            ];
        }

        // 1. Authoritative server-to-server check via PayHere Retrieval API (when separate Business App credentials exist)
        $retrievalPaymentId = $this->verifyOrderViaRetrievalApi($purchase);
        if ($retrievalPaymentId !== null) {
            $creditedNow = $this->pointsService->creditPurchasedPoints($purchase, $retrievalPaymentId);

            if ($creditedNow) {
                AuditLogger::log(
                    action: 'payment.payhere_completed_retrieval',
                    subject: $purchase,
                    oldValues: ['status' => PointPurchase::STATUS_PENDING],
                    newValues: [
                        'status' => PointPurchase::STATUS_PAID,
                        'payment_id' => $retrievalPaymentId,
                        'points_credited' => $purchase->points,
                    ]
                );
            }

            return [
                'credited' => $creditedNow,
                'already_paid' => ! $creditedNow,
                'method' => 'retrieval_api',
                'purchase' => $purchase->fresh(),
            ];
        }

        // 2. Local development + Sandbox fallback (PayHere cloud servers cannot send webhooks to localhost/127.0.0.1)
        $isLocalhost = in_array($requestHost, ['localhost', '127.0.0.1'], true);
        if (
            app()->environment('local')
            && $this->isSandbox
            && $isLocalhost
            && $actingUser !== null
            && (string) $actingUser->id === (string) $purchase->user_id
        ) {
            $gatewayRef = 'SANDBOX_RETURN_' . $purchase->id;
            $creditedNow = $this->pointsService->creditPurchasedPoints($purchase, $gatewayRef);

            if ($creditedNow) {
                AuditLogger::log(
                    action: 'payment.payhere_sandbox_return_credited',
                    subject: $purchase,
                    oldValues: ['status' => PointPurchase::STATUS_PENDING],
                    newValues: [
                        'status' => PointPurchase::STATUS_PAID,
                        'payment_id' => $gatewayRef,
                        'points_credited' => $purchase->points,
                    ]
                );
            }

            return [
                'credited' => $creditedNow,
                'already_paid' => ! $creditedNow,
                'method' => 'sandbox_return',
                'purchase' => $purchase->fresh(),
            ];
        }

        return [
            'credited' => false,
            'already_paid' => false,
            'method' => 'unverified',
            'purchase' => $purchase,
        ];
    }

    /**
     * Query PayHere Payment Retrieval API using OAuth Business App credentials.
     * Returns the confirmed payment_id string when paid, or null if unavailable/unconfirmed.
     */
    protected function verifyOrderViaRetrievalApi(PointPurchase $purchase): ?string
    {
        if (! filled($this->appId) || ! filled($this->appSecret) || $this->appId === $this->merchantId) {
            return null;
        }

        $baseUrl = $this->isSandbox
            ? 'https://sandbox.payhere.lk'
            : 'https://www.payhere.lk';

        try {
            $tokenResponse = Http::asForm()
                ->withBasicAuth($this->appId, $this->appSecret)
                ->timeout(6)
                ->post($baseUrl . '/merchant/v1/oauth/token', [
                    'grant_type' => 'client_credentials',
                ]);

            if (! $tokenResponse->successful()) {
                return null;
            }

            $accessToken = (string) $tokenResponse->json('access_token', '');
            if ($accessToken === '') {
                return null;
            }

            $searchResponse = Http::withToken($accessToken)
                ->timeout(6)
                ->get($baseUrl . '/merchant/v1/payment/search', [
                    'order_id' => $purchase->id,
                ]);

            if (! $searchResponse->successful() || (int) $searchResponse->json('status') !== 1) {
                return null;
            }

            $payments = $searchResponse->json('data', []);
            if (! is_array($payments)) {
                return null;
            }

            foreach ($payments as $item) {
                if (! is_array($item) || (string) ($item['order_id'] ?? '') !== (string) $purchase->id) {
                    continue;
                }

                $status = strtoupper((string) ($item['status'] ?? ''));
                $currency = strtoupper((string) ($item['currency'] ?? 'LKR'));
                $amount = (float) ($item['amount'] ?? 0);

                if (
                    in_array($status, ['RECEIVED', '2'], true)
                    && $currency === 'LKR'
                    && abs($amount - (float) $purchase->amount_rs) < 0.01
                ) {
                    return (string) ($item['payment_id'] ?? ('RETRIEVAL_' . $purchase->id));
                }
            }
        } catch (\Throwable $e) {
            Log::warning('PayHere Retrieval API verification failed', [
                'order_id' => $purchase->id,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }
}
