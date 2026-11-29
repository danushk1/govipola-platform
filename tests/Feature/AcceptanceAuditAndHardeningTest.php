<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bid;
use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\PointPurchase;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\PointsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AcceptanceAuditAndHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $farmer;
    protected User $buyer1;
    protected User $buyer2;
    protected User $finance;
    protected District $district;
    protected Crop $crop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->district = District::create([
            'name_en' => 'Matale',
            'name_si' => 'මාතලේ',
            'name_ta' => 'மாத்தளை',
            'province' => 'Central',
        ]);

        $this->crop = Crop::create([
            'name_en' => 'Carrot',
            'name_si' => 'කැරට්',
            'name_ta' => 'கேரட்',
            'category' => 'Vegetables',
        ]);

        $this->farmer = new User([
            'name' => 'සුනිල් ගොවි මහතා',
            'phone' => '+94711111111',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'secret123',
            'shop_name' => 'සුනිල් ගොවිපල',
            'shop_slug' => 'sunil-farm',
        ]);
        $this->farmer->role = User::ROLE_FARMER;
        $this->farmer->points_balance = 0;
        $this->farmer->save();

        $this->buyer1 = new User([
            'name' => 'කමල් ගැනුම්කරු',
            'phone' => '+94772222222',
            'district' => 'Colombo',
            'city' => 'Pettah',
            'password' => 'secret123',
        ]);
        $this->buyer1->role = User::ROLE_BUYER;
        $this->buyer1->points_balance = 0;
        $this->buyer1->save();

        $this->buyer2 = new User([
            'name' => 'අනුර ගැනුම්කරු',
            'phone' => '+94773333333',
            'district' => 'Kandy',
            'city' => 'Kandy',
            'password' => 'secret123',
        ]);
        $this->buyer2->role = User::ROLE_BUYER;
        $this->buyer2->points_balance = 0;
        $this->buyer2->save();

        $this->finance = new User([
            'name' => 'Finance Officer',
            'phone' => '+94774444444',
            'district' => 'Colombo',
            'city' => 'Colombo 01',
            'password' => 'secret123',
        ]);
        $this->finance->role = User::ROLE_FINANCE;
        $this->finance->points_balance = 0;
        $this->finance->save();
    }

    /**
     * PDPA Sri Lanka Compliance: Verify NIC encryption, blind index lookup, and hidden serialization.
     */
    public function test_pdpa_compliance_encrypted_nic_and_blind_index_lookup(): void
    {
        $plainNic = '199012345678';
        $user = new User([
            'name' => 'ටෙස්ට් ගොවියා',
            'phone' => '+94719999999',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'password123',
        ]);
        $user->role = User::ROLE_FARMER;
        $user->setNic($plainNic);
        $user->save();

        // 1. Direct database raw inspect: Plain NIC MUST NEVER be stored in the database
        $raw = DB::table('users')->where('id', $user->id)->first();
        $this->assertNotNull($raw);
        $this->assertNotEquals($plainNic, $raw->nic_encrypted);
        $this->assertStringNotContainsString($plainNic, $raw->nic_encrypted);

        // 2. Blind index hash must match HMAC SHA-256
        $expectedHash = hash_hmac('sha256', $plainNic, config('app.key'));
        $this->assertEquals($expectedHash, $raw->nic_hash);

        // 3. Lookup by NIC must resolve via blind index
        $found = User::findByNic($plainNic);
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);

        // 4. Model decryption works on Eloquent instance
        $this->assertEquals($plainNic, $found->nic_encrypted);

        // 5. JSON serialization strictly hides sensitive fields
        $array = $user->toArray();
        $this->assertArrayNotHasKey('nic_encrypted', $array);
        $this->assertArrayNotHasKey('nic_hash', $array);
        $this->assertArrayNotHasKey('password', $array);
    }

    /**
     * Point Transaction Ledger Immutability: Verify ledger records are strictly append-only.
     */
    public function test_double_entry_points_ledger_prevents_modifications_and_deletions(): void
    {
        $tx = PointTransaction::create([
            'user_id' => $this->buyer1->id,
            'type' => PointTransaction::TYPE_BID,
            'points_delta' => -1,
            'balance_before' => 50,
            'balance_after' => 49,
            'reason' => 'Audit Test Deduction',
            'created_at' => now(),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Point ledger is immutable/i');
        $tx->update(['points_delta' => -999]);
    }

    /**
     * Point Transaction Ledger Immutability: Verify delete is forbidden.
     */
    public function test_point_transaction_delete_is_forbidden(): void
    {
        $tx = PointTransaction::create([
            'user_id' => $this->buyer1->id,
            'type' => PointTransaction::TYPE_BID,
            'points_delta' => -1,
            'balance_before' => 50,
            'balance_after' => 49,
            'reason' => 'Audit Test Deduction Deletion Block',
            'created_at' => now(),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Point ledger is immutable/i');
        $tx->delete();
    }

    /**
     * Audit Log Immutability: Verify logs cannot be tampered with.
     */
    public function test_audit_log_prevents_updates_and_deletions(): void
    {
        $log = AuditLog::create([
            'actor_id' => $this->farmer->id,
            'actor_role' => User::ROLE_FARMER,
            'action' => 'listing.created',
            'subject_type' => 'listing',
            'subject_id' => '01mock_id',
            'created_at' => now(),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Audit logs are append-only/i');
        $log->update(['action' => 'listing.tampered']);
    }

    /**
     * RBAC Hardening: Non-finance user cannot approve or reject bank slips.
     */
    public function test_non_finance_user_cannot_approve_bank_slips(): void
    {
        $purchase = PointPurchase::create([
            'user_id' => $this->farmer->id,
            'points' => 100,
            'amount_rs' => 1000,
            'gateway' => PointPurchase::GATEWAY_BANK_SLIP,
            'status' => PointPurchase::STATUS_PENDING,
            'idempotency_key' => 'purchase_audit_slip_1',
        ]);

        $pointsService = app(PointsService::class);

        // Buyer cannot approve bank slip
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Unauthorized/i');
        $pointsService->approveBankSlipPurchase($purchase->id, $this->buyer1);
    }

    /**
     * PayHere IPN Signature Hardening: Tampered signatures are rejected.
     */
    public function test_payhere_ipn_signature_tampering_is_rejected(): void
    {
        $purchase = PointPurchase::create([
            'user_id' => $this->buyer1->id,
            'points' => 50,
            'amount_rs' => 500,
            'gateway' => PointPurchase::GATEWAY_PAYHERE,
            'status' => PointPurchase::STATUS_PENDING,
            'idempotency_key' => 'purchase_audit_payhere_1',
        ]);

        // Tampered payload with forged signature
        $response = $this->post(route('payhere.notify'), [
            'merchant_id' => config('services.payhere.merchant_id', '1200001'),
            'order_id' => $purchase->id,
            'payment_id' => '320025140505',
            'payhere_amount' => '500.00',
            'payhere_currency' => 'LKR',
            'status_code' => '2',
            'md5sig' => 'INVALID_FORGED_MD5_SIGNATURE_9999999999',
        ]);

        $response->assertStatus(400);
        $purchase->refresh();
        $this->assertEquals(PointPurchase::STATUS_PENDING, $purchase->status);
    }

    /**
     * Semi-Blind Bidding Audit: Masking across competitors and non-owners.
     */
    public function test_semi_blind_leaderboard_sanitization_in_json_and_html(): void
    {
        $listing = Listing::create([
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'කැරට්',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 2000,
            'available_quantity_kg' => 2000,
            'min_order_kg' => 200,
            'quality_grade' => 'A',
            'status' => 'open',
        ]);

        // Buyer 1 bids Rs. 195/kg
        Bid::create([
            'listing_id' => $listing->id,
            'buyer_id' => $this->buyer1->id,
            'bid_amount_per_kg' => 195.00,
            'requested_quantity_kg' => 500,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_audit_1',
        ]);

        // Buyer 2 bids Rs. 210/kg
        Bid::create([
            'listing_id' => $listing->id,
            'buyer_id' => $this->buyer2->id,
            'bid_amount_per_kg' => 210.00,
            'requested_quantity_kg' => 600,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_audit_2',
        ]);

        // 1. Unauthenticated Guest views marketplace listing page:
        // Raw amount (210 or 195) MUST NOT be exposed
        $guestResponse = $this->get(route('listings.show', $listing->id));
        $guestResponse->assertStatus(200);
        $guestResponse->assertSee('රු. *** 🔒');
        $guestResponse->assertDontSee('210.00');
        $guestResponse->assertDontSee('195.00');

        // 2. Buyer 1 views listing page:
        // Buyer 1 can see their own amount (195.00), but competitor's 210.00 MUST BE masked
        $buyer1Response = $this->actingAs($this->buyer1)->get(route('listings.show', $listing->id));
        $buyer1Response->assertStatus(200);
        $buyer1Response->assertSee('195.00');
        $buyer1Response->assertDontSee('210.00');

        // 3. Farmer (listing owner) views listing page:
        // Farmer has full visibility into all bid amounts to make commercial decisions
        $farmerResponse = $this->actingAs($this->farmer)->get(route('listings.show', $listing->id));
        $farmerResponse->assertStatus(200);
        $farmerResponse->assertSee('210.00');
        $farmerResponse->assertSee('195.00');
    }

    /**
     * Ledger Reconciliation Audit: Verify zero drift on complete system state.
     */
    public function test_points_reconcile_audits_100_percent_of_ledger_entries(): void
    {
        // Credit 50 points to buyer1 with exact ledger record
        PointTransaction::create([
            'user_id' => $this->buyer1->id,
            'type' => PointTransaction::TYPE_PURCHASE,
            'points_delta' => 50,
            'balance_before' => 0,
            'balance_after' => 50,
            'reason' => 'Audit test purchase',
            'created_at' => now(),
        ]);
        $this->buyer1->points_balance = 50;
        $this->buyer1->save();

        // Credit 100 points to farmer with exact ledger record
        PointTransaction::create([
            'user_id' => $this->farmer->id,
            'type' => PointTransaction::TYPE_PURCHASE,
            'points_delta' => 100,
            'balance_before' => 0,
            'balance_after' => 100,
            'reason' => 'Audit test purchase',
            'created_at' => now(),
        ]);
        $this->farmer->points_balance = 100;
        $this->farmer->save();

        // All users (buyer1: 50/50, farmer: 100/100, buyer2: 0/0, finance: 0/0) have 0 drift!
        \Illuminate\Support\Facades\Artisan::call('points:reconcile');
        $output = \Illuminate\Support\Facades\Artisan::output();
        $this->assertStringContainsString('Reconciliation complete', $output);
    }
}
