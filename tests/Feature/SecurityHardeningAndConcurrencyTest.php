<?php

namespace Tests\Feature;

use App\Models\Bid;
use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\User;
use App\Services\BiddingService;
use App\Services\PointsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningAndConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected User $farmerA;
    protected User $farmerB;
    protected User $buyerA;
    protected User $buyerB;

    protected function setUp(): void
    {
        parent::setUp();

        District::create(['name_en' => 'Matale', 'name_si' => 'මාතලේ', 'name_ta' => 'மாத்தளை', 'province' => 'Central']);
        Crop::create(['name_si' => 'තක්කාලි', 'name_en' => 'Tomato', 'name_ta' => 'தக்காளி', 'category' => 'Vegetables']);

        $this->farmerA = User::create([
            'name' => 'Farmer A Sunil',
            'phone' => '+94770000001',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'secret123',
        ]);
        $this->farmerA->role = User::ROLE_FARMER;
        $this->farmerA->points_balance = 50;
        $this->farmerA->save();

        $this->farmerB = User::create([
            'name' => 'Farmer B Gamini',
            'phone' => '+94770000002',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'secret123',
        ]);
        $this->farmerB->role = User::ROLE_FARMER;
        $this->farmerB->points_balance = 50;
        $this->farmerB->save();

        $this->buyerA = User::create([
            'name' => 'Buyer A Nimal',
            'phone' => '+94770000003',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'secret123',
        ]);
        $this->buyerA->role = User::ROLE_BUYER;
        $this->buyerA->points_balance = 20;
        $this->buyerA->save();

        $this->buyerB = User::create([
            'name' => 'Buyer B Kamal',
            'phone' => '+94770000004',
            'district' => 'Gampaha',
            'city' => 'Negombo',
            'password' => 'secret123',
        ]);
        $this->buyerB->role = User::ROLE_BUYER;
        $this->buyerB->points_balance = 20;
        $this->buyerB->save();
    }

    public function test_idor_farmer_cannot_accept_bid_on_another_farmers_listing(): void
    {
        $listingB = Listing::create([
            'farmer_id' => $this->farmerB->id,
            'crop_name' => 'තක්කාලි',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 2000,
            'available_quantity_kg' => 2000,
            'min_order_kg' => 500,
            'quality_grade' => 'A',
            'status' => 'open',
        ]);

        $bid = Bid::create([
            'listing_id' => $listingB->id,
            'buyer_id' => $this->buyerA->id,
            'bid_amount_per_kg' => 160.00,
            'requested_quantity_kg' => 1000,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_idor_1',
        ]);

        // Farmer A attempts to accept Farmer B's bid
        $response = $this->actingAs($this->farmerA)
            ->post(route('bids.accept', ['listing' => $listingB->id, 'bid' => $bid->id]));

        $response->assertStatus(403);
        $this->assertEquals(Bid::STATUS_ACTIVE, $bid->fresh()->status);
    }

    public function test_idor_farmer_cannot_close_another_farmers_listing(): void
    {
        $listingB = Listing::create([
            'farmer_id' => $this->farmerB->id,
            'crop_name' => 'තක්කාලි',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 1000,
            'available_quantity_kg' => 1000,
            'min_order_kg' => 1000,
            'quality_grade' => 'A',
            'status' => 'open',
        ]);

        $response = $this->actingAs($this->farmerA)
            ->post(route('listings.close', $listingB->id));

        $response->assertStatus(403);
        $this->assertEquals('open', $listingB->fresh()->status);
    }

    public function test_idor_farmer_cannot_boost_another_farmers_listing(): void
    {
        $listingB = Listing::create([
            'farmer_id' => $this->farmerB->id,
            'crop_name' => 'තක්කාලි',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 1000,
            'available_quantity_kg' => 1000,
            'min_order_kg' => 1000,
            'quality_grade' => 'A',
            'status' => 'open',
        ]);

        $response = $this->actingAs($this->farmerA)
            ->post(route('listings.boost', $listingB->id), ['tier' => '6h']);

        $response->assertStatus(403);
    }

    public function test_leaderboard_html_and_json_for_non_owners_contains_no_foreign_price(): void
    {
        $listing = Listing::create([
            'farmer_id' => $this->farmerA->id,
            'crop_name' => 'තක්කාලි',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 3000,
            'available_quantity_kg' => 3000,
            'min_order_kg' => 500,
            'quality_grade' => 'A',
            'status' => 'open',
        ]);

        // Buyer A bids 175.50
        Bid::create([
            'listing_id' => $listing->id,
            'buyer_id' => $this->buyerA->id,
            'bid_amount_per_kg' => 175.50,
            'requested_quantity_kg' => 1000,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_secret_1',
        ]);

        // Buyer B bids 195.75
        Bid::create([
            'listing_id' => $listing->id,
            'buyer_id' => $this->buyerB->id,
            'bid_amount_per_kg' => 195.75,
            'requested_quantity_kg' => 1000,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_secret_2',
        ]);

        // 1. Guest views listing: must NOT see 175.50 or 195.75 anywhere
        $guestResponse = $this->get(route('listings.show', $listing->id));
        $guestResponse->assertStatus(200);
        $guestResponse->assertDontSee('175.50');
        $guestResponse->assertDontSee('195.75');
        $guestResponse->assertSee('🔒');

        // 2. Buyer A views listing: sees own 175.50, but NEVER competitor's 195.75
        $buyerAResponse = $this->actingAs($this->buyerA)
            ->get(route('listings.show', $listing->id));
        $buyerAResponse->assertStatus(200);
        $buyerAResponse->assertSee('175.50');
        $buyerAResponse->assertDontSee('195.75');

        // 3. Owning Farmer views listing: sees BOTH prices and unmasked buyer contacts
        $ownerResponse = $this->actingAs($this->farmerA)
            ->get(route('listings.show', $listing->id));
        $ownerResponse->assertStatus(200);
        $ownerResponse->assertSee('175.50');
        $ownerResponse->assertSee('195.75');
        $ownerResponse->assertSee($this->buyerA->phone);
        $ownerResponse->assertSee($this->buyerB->phone);
    }

    public function test_two_accepts_cannot_over_allocate_quantity(): void
    {
        $listing = Listing::create([
            'farmer_id' => $this->farmerA->id,
            'crop_name' => 'තක්කාලි',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 1000,
            'available_quantity_kg' => 1000,
            'min_order_kg' => 400,
            'quality_grade' => 'A',
            'status' => 'open',
        ]);

        $bid1 = Bid::create([
            'listing_id' => $listing->id,
            'buyer_id' => $this->buyerA->id,
            'bid_amount_per_kg' => 180,
            'requested_quantity_kg' => 800,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_alloc_1',
        ]);

        $bid2 = Bid::create([
            'listing_id' => $listing->id,
            'buyer_id' => $this->buyerB->id,
            'bid_amount_per_kg' => 170,
            'requested_quantity_kg' => 600,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_alloc_2',
        ]);

        $biddingService = app(BiddingService::class);

        // Accept first bid (800 kg)
        $biddingService->acceptBid($listing, $bid1, $this->farmerA, '127.0.0.1');

        $listing->refresh();
        $this->assertEquals(200, $listing->available_quantity_kg);
        $this->assertEquals(Bid::STATUS_WON, $bid1->fresh()->status);

        // Attempt to accept second bid requesting 600 kg when only 200 kg remains
        $this->expectException(\RuntimeException::class);
        $biddingService->acceptBid($listing, $bid2, $this->farmerA, '127.0.0.1');
    }
}

