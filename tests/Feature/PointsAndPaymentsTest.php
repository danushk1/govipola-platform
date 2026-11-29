<?php

namespace Tests\Feature;

use App\Models\PointPack;
use App\Models\PointPurchase;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\Payments\PayHereGateway;
use App\Services\PointsService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class PointsAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed platform settings and point packs
        $settings = app(SettingsService::class);
        foreach (SettingsService::DEFAULTS as $k => $v) {
            $settings->set($k, $v);
        }

        PointPack::create([
            'name' => 'Starter Pack',
            'points' => 15,
            'price_rs' => 150.00,
            'is_active' => true,
            'sort' => 1,
        ]);
    }

    public function test_trial_points_granted_once_idempotently(): void
    {
        $pointsService = app(PointsService::class);

        $buyer = User::create([
            'name' => 'Trial Buyer',
            'phone' => '+94770001111',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);

        $this->assertEquals(0, $buyer->points_balance);

        // Grant 1st time
        $pointsService->grantTrialPoints($buyer, '127.0.0.1');
        $buyer->refresh();

        $this->assertEquals(3, $buyer->points_balance);
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $buyer->id,
            'type' => PointTransaction::TYPE_FREE_TRIAL,
            'points_delta' => 3,
        ]);

        // Second call should be a no-op (idempotent)
        $pointsService->grantTrialPoints($buyer, '127.0.0.1');
        $buyer->refresh();

        $this->assertEquals(3, $buyer->points_balance);
        $this->assertEquals(1, PointTransaction::where('user_id', $buyer->id)->count());
    }

    public function test_bid_deduction_reduces_points_balance_and_records_ledger(): void
    {
        $pointsService = app(PointsService::class);

        $buyer = User::create([
            'name' => 'Bidding Buyer',
            'phone' => '+94770002222',
            'district' => 'Kandy',
            'city' => 'Kandy',
            'password' => 'Password123!',
        ]);
        $buyer->points_balance = 5;
        $buyer->save();

        $tx = $pointsService->deductBidPoints($buyer, 'bid_test_123', '127.0.0.1');

        $buyer->refresh();
        $this->assertEquals(4, $buyer->points_balance);
        $this->assertEquals(-1, $tx->points_delta);
        $this->assertEquals(4, $tx->balance_after);
        $this->assertEquals(5, $tx->balance_before);
    }

    public function test_bid_deduction_fails_if_insufficient_points(): void
    {
        $pointsService = app(PointsService::class);

        $buyer = User::create([
            'name' => 'Broke Buyer',
            'phone' => '+94770003333',
            'district' => 'Galle',
            'city' => 'Galle',
            'password' => 'Password123!',
        ]);
        $buyer->points_balance = 0;
        $buyer->save();

        $this->expectException(RuntimeException::class);
        $pointsService->deductBidPoints($buyer, 'bid_test_fail', '127.0.0.1');
    }

    public function test_payhere_webhook_credits_points_and_is_idempotent(): void
    {
        $payHere = app(PayHereGateway::class);

        $buyer = User::create([
            'name' => 'Online Buyer',
            'phone' => '+94770004444',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);

        $pack = PointPack::first();

        // 1. Initiate purchase
        $purchase = $payHere->initiatePurchase($buyer, $pack, 'idem_payhere_001');
        $this->assertEquals(PointPurchase::STATUS_PENDING, $purchase->status);

        $merchantId = config('services.payhere.merchant_id', env('PAYHERE_MERCHANT_ID', '1220000'));
        $secret = config('services.payhere.merchant_secret', env('PAYHERE_MERCHANT_SECRET', 'test_secret_key_govipola'));
        $amountStr = number_format((float) $purchase->amount_rs, 2, '.', '');

        // Generate valid signature
        $md5sig = strtoupper(
            md5(
                $merchantId .
                $purchase->id .
                $amountStr .
                'LKR' .
                '2' . // Status 2 = Success
                strtoupper(md5($secret))
            )
        );

        $payload = [
            'merchant_id' => $merchantId,
            'order_id' => $purchase->id,
            'payhere_amount' => $amountStr,
            'payhere_currency' => 'LKR',
            'status_code' => '2',
            'md5sig' => $md5sig,
            'payment_id' => 'PAYHERE_TX_9999',
        ];

        // 2. First Webhook notification
        $response = $this->postJson(route('payhere.notify'), $payload);
        $response->assertStatus(200);

        $buyer->refresh();
        $purchase->refresh();

        $this->assertEquals(PointPurchase::STATUS_PAID, $purchase->status);
        $this->assertEquals(15, $buyer->points_balance);
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $buyer->id,
            'type' => PointTransaction::TYPE_PURCHASE,
            'points_delta' => 15,
        ]);

        // 3. Duplicate webhook replay (IDEMPOTENCY TEST)
        $responseDuplicate = $this->postJson(route('payhere.notify'), $payload);
        $responseDuplicate->assertStatus(200);

        $buyer->refresh();
        // Points balance must REMAIN 15, NOT double to 30!
        $this->assertEquals(15, $buyer->points_balance);
        $this->assertEquals(1, PointTransaction::where('user_id', $buyer->id)->count());
    }

    public function test_payhere_webhook_with_invalid_signature_is_rejected(): void
    {
        $buyer = User::create([
            'name' => 'Hacker Attacker',
            'phone' => '+94770005555',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'Password123!',
        ]);

        $pack = PointPack::first();
        $purchase = PointPurchase::create([
            'user_id' => $buyer->id,
            'pack_id' => $pack->id,
            'gateway' => PointPurchase::GATEWAY_PAYHERE,
            'status' => PointPurchase::STATUS_PENDING,
            'amount_rs' => 150.00,
            'points' => 15,
            'idempotency_key' => 'idem_fake_001',
        ]);

        $fakePayload = [
            'merchant_id' => '1220000',
            'order_id' => $purchase->id,
            'payhere_amount' => '150.00',
            'payhere_currency' => 'LKR',
            'status_code' => '2',
            'md5sig' => 'INVALID_FORGED_SIGNATURE',
            'payment_id' => 'FORGED_999',
        ];

        $response = $this->postJson(route('payhere.notify'), $fakePayload);
        $response->assertStatus(400);

        $buyer->refresh();
        $this->assertEquals(0, $buyer->points_balance);
    }

    public function test_bank_slip_upload_and_finance_approval(): void
    {
        Storage::fake('public');

        $buyer = User::create([
            'name' => 'Bank Slip Buyer',
            'phone' => '+94770006666',
            'district' => 'Badulla',
            'city' => 'Badulla',
            'password' => 'Password123!',
        ]);

        $financeUser = User::create([
            'name' => 'Finance Staff',
            'phone' => '+94770007777',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $financeUser->role = User::ROLE_FINANCE;
        $financeUser->save();

        $pack = PointPack::first();
        $fakeSlip = UploadedFile::fake()->image('deposit_slip.jpg');

        $this->actingAs($buyer);

        // Upload Slip
        $response = $this->post(route('points.upload-slip'), [
            'pack_id' => $pack->id,
            'idempotency_key' => 'slip_key_123',
            'slip_file' => $fakeSlip,
        ]);

        $response->assertRedirect(route('points.index'));

        $purchase = PointPurchase::where('user_id', $buyer->id)
            ->where('gateway', PointPurchase::GATEWAY_BANK_SLIP)
            ->first();

        $this->assertNotNull($purchase);
        $this->assertEquals(PointPurchase::STATUS_PENDING, $purchase->status);
        $this->assertNotNull($purchase->slip_path);

        // Finance Approval
        $this->actingAs($financeUser);

        $approveResponse = $this->post(route('finance.bank-slips.approve', $purchase->id), [
            'notes' => 'Verified with BOC statement',
        ]);

        $approveResponse->assertSessionHas('success');

        $buyer->refresh();
        $purchase->refresh();

        $this->assertEquals(PointPurchase::STATUS_PAID, $purchase->status);
        $this->assertEquals(15, $buyer->points_balance);
        $this->assertEquals($financeUser->id, $purchase->approved_by);

        // Second bank slip approved by the SAME finance user must not collide on gateway_ref unique key
        $this->actingAs($buyer);
        $this->post(route('points.upload-slip'), [
            'pack_id' => $pack->id,
            'idempotency_key' => 'slip_key_456',
            'slip_file' => UploadedFile::fake()->image('deposit_slip_2.jpg'),
        ])->assertRedirect(route('points.index'));

        $secondPurchase = PointPurchase::where('idempotency_key', 'slip_key_456')->firstOrFail();

        $this->actingAs($financeUser);
        $this->post(route('finance.bank-slips.approve', $secondPurchase->id), [
            'notes' => 'Second slip verified',
        ])->assertSessionHas('success');

        $buyer->refresh();
        $this->assertEquals(30, $buyer->points_balance);
    }

    public function test_points_reconcile_command_detects_and_alerts_on_drift(): void
    {
        $pointsService = app(PointsService::class);

        $user = User::create([
            'name' => 'Audit Tester',
            'phone' => '+94770008888',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);

        // Legitimate ledger entry
        PointTransaction::create([
            'user_id' => $user->id,
            'type' => PointTransaction::TYPE_FREE_TRIAL,
            'points_delta' => 10,
            'balance_before' => 0,
            'balance_after' => 10,
            'reason' => 'Trial',
            'created_at' => now(),
        ]);
        $user->points_balance = 10;
        $user->save();

        // 1. In sync — exit code 0
        $this->artisan('points:reconcile')->assertExitCode(0);

        // 2. Simulate drift (Tampering points_balance without ledger row)
        $user->points_balance = 999;
        $user->save();

        // Must detect drift and return exit code 1 (failure)
        $this->artisan('points:reconcile')->assertExitCode(1);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'points.reconcile_drift_detected',
            'subject_id' => $user->id,
        ]);
    }

    public function test_checkout_and_return_without_paid_webhook_never_credits_points(): void
    {
        $buyer = User::create([
            'name' => 'Unpaid Checkout Buyer',
            'phone' => '+94770009911',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $pack = PointPack::first();

        $this->actingAs($buyer);

        // Initiate checkout (does NOT pay)
        $checkoutRes = $this->post(route('points.checkout'), [
            'pack_id' => $pack->id,
            'gateway' => PointPurchase::GATEWAY_PAYHERE,
            'idempotency_key' => 'unpaid_idem_001',
        ]);
        $checkoutRes->assertStatus(200);
        $checkoutRes->assertDontSee('PayHere');
        $this->assertStringContainsString("form-action 'self' https:", (string) $checkoutRes->headers->get('Content-Security-Policy'));

        // Hit browser return & cancel endpoints without verified IPN
        $this->get(route('payhere.return'))->assertStatus(200);
        $this->get(route('payhere.cancel'))->assertRedirect(route('points.index'));

        $buyer->refresh();
        $this->assertEquals(0, $buyer->points_balance);

        $purchase = PointPurchase::where('user_id', $buyer->id)->first();
        $this->assertNotNull($purchase);
        $this->assertEquals(PointPurchase::STATUS_PENDING, $purchase->status);
    }

    public function test_approved_bank_receipts_are_auto_purged_after_seven_days(): void
    {
        Storage::fake('public');

        $buyer = User::create([
            'name' => 'Purge Retention Buyer',
            'phone' => '+94770009922',
            'district' => 'Kandy',
            'city' => 'Kandy',
            'password' => 'Password123!',
        ]);
        $pack = PointPack::first();

        Storage::disk('public')->put('bank_slips/old_receipt.pdf', 'pdf-bytes');
        Storage::disk('public')->put('bank_slips/recent_receipt.jpg', 'img-bytes');

        $oldApproved = PointPurchase::create([
            'user_id' => $buyer->id,
            'pack_id' => $pack->id,
            'gateway' => PointPurchase::GATEWAY_BANK_SLIP,
            'status' => PointPurchase::STATUS_PAID,
            'amount_rs' => $pack->price_rs,
            'points' => $pack->points,
            'slip_path' => 'bank_slips/old_receipt.pdf',
            'approved_at' => now()->subDays(8),
            'idempotency_key' => 'purge_old_1',
        ]);

        $recentApproved = PointPurchase::create([
            'user_id' => $buyer->id,
            'pack_id' => $pack->id,
            'gateway' => PointPurchase::GATEWAY_BANK_SLIP,
            'status' => PointPurchase::STATUS_PAID,
            'amount_rs' => $pack->price_rs,
            'points' => $pack->points,
            'slip_path' => 'bank_slips/recent_receipt.jpg',
            'approved_at' => now()->subDays(2),
            'idempotency_key' => 'purge_recent_1',
        ]);

        $this->artisan('receipts:purge-old')->assertExitCode(0);

        $oldApproved->refresh();
        $recentApproved->refresh();

        $this->assertNull($oldApproved->slip_path);
        Storage::disk('public')->assertMissing('bank_slips/old_receipt.pdf');

        $this->assertEquals('bank_slips/recent_receipt.jpg', $recentApproved->slip_path);
        Storage::disk('public')->assertExists('bank_slips/recent_receipt.jpg');
    }

    public function test_pdf_bank_slip_with_leading_newlines_uploads_cleanly(): void
    {
        Storage::fake('public');

        $buyer = User::create([
            'name' => 'PDF Slip Buyer',
            'phone' => '+94770009933',
            'district' => 'Matale',
            'city' => 'Matale',
            'password' => 'Password123!',
        ]);
        $pack = PointPack::first();

        // Simulate PDF exported with leading CRLF bytes before %PDF-1.7 (finfo reports application/octet-stream)
        $pdfSlip = UploadedFile::fake()->createWithContent('Waybill-8.pdf', "\r\n%PDF-1.7\n1 0 obj\n<<>>\nendobj\n%%EOF");

        $this->actingAs($buyer);

        $response = $this->post(route('points.upload-slip'), [
            'pack_id' => $pack->id,
            'idempotency_key' => 'pdf_crlf_key_001',
            'slip_file' => $pdfSlip,
        ]);

        $response->assertRedirect(route('points.index'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $purchase = PointPurchase::where('user_id', $buyer->id)->first();
        $this->assertNotNull($purchase);
        $this->assertStringEndsWith('.pdf', (string) $purchase->slip_path);
        Storage::disk('public')->assertExists($purchase->slip_path);
    }

    public function test_payhere_return_with_retrieval_api_credits_points_automatically_without_manual_approval(): void
    {
        \App\Models\PlatformSetting::set('payhere_app_id', '4ovTestAppId');
        \App\Models\PlatformSetting::set('payhere_app_secret', 'TestAppSecret123');
        \App\Models\PlatformSetting::set('payhere_sandbox', 'true');

        $buyer = User::create([
            'name' => 'Auto Credit Buyer',
            'phone' => '+94770009944',
            'district' => 'Kandy',
            'city' => 'Kandy',
            'password' => 'Password123!',
        ]);
        $pack = PointPack::first();

        $purchase = PointPurchase::create([
            'user_id' => $buyer->id,
            'pack_id' => $pack->id,
            'gateway' => PointPurchase::GATEWAY_PAYHERE,
            'status' => PointPurchase::STATUS_PENDING,
            'amount_rs' => $pack->price_rs,
            'points' => $pack->points,
            'idempotency_key' => 'auto_ret_001',
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'https://sandbox.payhere.lk/merchant/v1/oauth/token' => \Illuminate\Support\Facades\Http::response([
                'access_token' => 'test_oauth_token_123',
            ], 200),
            'https://sandbox.payhere.lk/merchant/v1/payment/search*' => \Illuminate\Support\Facades\Http::response([
                'status' => 1,
                'data' => [
                    [
                        'order_id' => $purchase->id,
                        'payment_id' => 'PH_LIVE_456789',
                        'status' => 'RECEIVED',
                        'amount' => (float) $pack->price_rs,
                        'currency' => 'LKR',
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($buyer);

        $response = $this->get(route('payhere.return', ['order_id' => $purchase->id]));
        $response->assertStatus(200);
        $response->assertSee('Points Added');

        $buyer->refresh();
        $purchase->refresh();
        $this->assertEquals((int) $pack->points, $buyer->points_balance);
        $this->assertEquals(PointPurchase::STATUS_PAID, $purchase->status);
        $this->assertEquals('PH_LIVE_456789', $purchase->gateway_ref);
    }

    public function test_payhere_sandbox_localhost_return_credits_points_automatically_and_idempotently(): void
    {
        \App\Models\PlatformSetting::set('payhere_app_id', '');
        \App\Models\PlatformSetting::set('payhere_app_secret', '');
        \App\Models\PlatformSetting::set('payhere_sandbox', 'true');

        app()->detectEnvironment(fn () => 'local');

        $buyer = User::create([
            'name' => 'Sandbox Return Buyer',
            'phone' => '+94770009955',
            'district' => 'Galle',
            'city' => 'Galle',
            'password' => 'Password123!',
        ]);
        $pack = PointPack::first();

        $purchase = PointPurchase::create([
            'user_id' => $buyer->id,
            'pack_id' => $pack->id,
            'gateway' => PointPurchase::GATEWAY_PAYHERE,
            'status' => PointPurchase::STATUS_PENDING,
            'amount_rs' => $pack->price_rs,
            'points' => $pack->points,
            'idempotency_key' => 'sandbox_ret_001',
        ]);

        $this->actingAs($buyer);

        // First return hit on localhost credits points automatically
        $first = $this->get('http://localhost/payments/payhere/return?order_id=' . $purchase->id);
        $first->assertStatus(200);
        $first->assertSee('Points Added');

        // Second refresh does not double-credit
        $second = $this->get('http://localhost/payments/payhere/return?order_id=' . $purchase->id);
        $second->assertStatus(200);
        $second->assertSee('Points Added');

        $buyer->refresh();
        $purchase->refresh();
        $this->assertEquals((int) $pack->points, $buyer->points_balance);
        $this->assertEquals(PointPurchase::STATUS_PAID, $purchase->status);
    }

    public function test_insufficient_points_on_bid_flashes_and_opens_point_packages_modal(): void
    {
        $crop = \App\Models\Crop::firstOrCreate(
            ['slug' => 'carrot-insuff-test'],
            ['name_en' => 'Carrot', 'name_si' => 'කැරට්', 'name_ta' => 'கேரட்', 'is_active' => true]
        );

        $farmer = User::create([
            'name' => 'Promo Farmer',
            'phone' => '+94776661111',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'Password123!',
        ]);
        $farmer->role = User::ROLE_FARMER;
        $farmer->save();

        $buyer = User::create([
            'name' => 'Zero Point Buyer',
            'phone' => '+94776662222',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $buyer->points_balance = 0;
        $buyer->save();

        $listing = \App\Models\Listing::create([
            'farmer_id' => $farmer->id,
            'crop_id' => $crop->id,
            'crop_name' => 'Carrot',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 200,
            'available_quantity_kg' => 200,
            'min_order_kg' => 10,
            'quality_grade' => 'A',
            'status' => 'open',
            'ends_at' => now()->addDays(2),
        ]);

        $pack = PointPack::first();

        $this->actingAs($buyer);

        $response = $this->from(route('listings.show', $listing))->post(route('bids.store', $listing), [
            'bid_amount_per_kg' => 230,
            'requested_quantity_kg' => 10,
        ]);

        $response->assertRedirect(route('listings.show', $listing));
        $response->assertSessionHas('error');
        $response->assertSessionHas('open_points_packages', true);

        // Following redirect opens the Point Packages popup modal with payment buttons
        $rendered = $this->followingRedirects()->from(route('listings.show', $listing))->post(route('bids.store', $listing), [
            'bid_amount_per_kg' => 230,
            'requested_quantity_kg' => 10,
        ]);

        $rendered->assertStatus(200);
        $rendered->assertSee('quickPointsModal: true', false);
        $rendered->assertSee($pack->name);
        $rendered->assertSee(route('points.checkout'), false);
    }

    public function test_successful_payment_return_redirects_back_to_originating_page(): void
    {
        \App\Models\PlatformSetting::set('payhere_app_id', '');
        \App\Models\PlatformSetting::set('payhere_app_secret', '');
        \App\Models\PlatformSetting::set('payhere_sandbox', 'true');

        $crop = \App\Models\Crop::firstOrCreate(
            ['slug' => 'onion-return-test'],
            ['name_en' => 'Onion', 'name_si' => 'ලූණු', 'name_ta' => 'வெங்காயம்', 'is_active' => true]
        );
        $farmer = User::create([
            'name' => 'Return Test Farmer',
            'phone' => '+94776663333',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'Password123!',
        ]);
        $farmer->role = User::ROLE_FARMER;
        $farmer->save();

        $listing = \App\Models\Listing::create([
            'farmer_id' => $farmer->id,
            'crop_id' => $crop->id,
            'crop_name' => 'Onion',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 200,
            'available_quantity_kg' => 200,
            'min_order_kg' => 10,
            'quality_grade' => 'A',
            'status' => 'open',
            'ends_at' => now()->addDays(2),
        ]);

        $buyer = User::create([
            'name' => 'Return Redirect Buyer',
            'phone' => '+94776664444',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $pack = PointPack::first();
        $this->actingAs($buyer);

        $listingUrl = route('listings.show', $listing);

        // Start checkout from the listing page
        $checkout = $this->post('http://localhost/points/checkout', [
            'pack_id' => $pack->id,
            'gateway' => PointPurchase::GATEWAY_PAYHERE,
            'idempotency_key' => 'ret_orig_key_001',
            'return_to' => $listingUrl,
        ]);
        $checkout->assertStatus(200);

        $purchase = PointPurchase::where('user_id', $buyer->id)->firstOrFail();

        // Return from gateway in local sandbox -> credits points & redirects straight back to listing page!
        app()->detectEnvironment(fn () => 'local');
        $returnResponse = $this->get('http://localhost/payments/payhere/return?order_id=' . $purchase->id);
        $returnResponse->assertRedirect($listingUrl);
        $returnResponse->assertSessionHas('success');

        $buyer->refresh();
        $this->assertEquals((int) $pack->points, $buyer->points_balance);
    }
}
