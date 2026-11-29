<?php

namespace Tests\Feature;

use App\Models\Bid;
use App\Models\Crop;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyBidsAndFarmerReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_sees_placed_bids_exact_ranks_statuses_and_semi_blind_privacy(): void
    {
        $crop = Crop::firstOrCreate(
            ['slug' => 'carrot-test'],
            ['name_en' => 'Carrot', 'name_si' => 'කැරට්', 'name_ta' => 'கேரட்', 'is_active' => true]
        );

        $farmer = User::create([
            'name' => 'Farmer Bandula',
            'phone' => '+94771110001',
            'district' => 'Nuwara Eliya',
            'city' => 'Ragala',
            'password' => 'Password123!',
        ]);
        $farmer->role = User::ROLE_FARMER;
        $farmer->save();

        $buyerOne = User::create([
            'name' => 'Buyer One',
            'phone' => '+94772220002',
            'district' => 'Colombo',
            'city' => 'Pettah',
            'password' => 'Password123!',
        ]);
        $buyerOne->points_balance = 20;
        $buyerOne->save();

        $buyerTwo = User::create([
            'name' => 'Buyer Two',
            'phone' => '+94773330003',
            'district' => 'Kandy',
            'city' => 'Kandy',
            'password' => 'Password123!',
        ]);
        $buyerTwo->points_balance = 20;
        $buyerTwo->save();

        $listingActive = Listing::create([
            'farmer_id' => $farmer->id,
            'crop_id' => $crop->id,
            'crop_name' => 'Carrot',
            'district' => 'Nuwara Eliya',
            'city' => 'Ragala',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'min_order_kg' => 50,
            'quality_grade' => 'A',
            'status' => 'open',
            'ends_at' => now()->addDays(2),
        ]);

        // Buyer Two bids 250/kg (#1), Buyer One bids 210/kg (#2)
        Bid::create([
            'listing_id' => $listingActive->id,
            'buyer_id' => $buyerTwo->id,
            'requested_quantity_kg' => 200,
            'bid_amount_per_kg' => 250.00,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_two_001',
        ]);
        Bid::create([
            'listing_id' => $listingActive->id,
            'buyer_id' => $buyerOne->id,
            'requested_quantity_kg' => 150,
            'bid_amount_per_kg' => 210.00,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_one_001',
        ]);

        // Another listing where Buyer One already WON
        $leeksCrop = Crop::firstOrCreate(
            ['slug' => 'leeks-test'],
            ['name_en' => 'Leeks', 'name_si' => 'ලීක්ස්', 'name_ta' => 'லீக்ஸ்', 'is_active' => true]
        );

        $listingWon = Listing::create([
            'farmer_id' => $farmer->id,
            'crop_id' => $leeksCrop->id,
            'crop_name' => 'Leeks',
            'district' => 'Nuwara Eliya',
            'city' => 'Ragala',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 300,
            'available_quantity_kg' => 0,
            'min_order_kg' => 300,
            'quality_grade' => 'A',
            'status' => 'completed',
            'ends_at' => now()->addDay(),
        ]);

        Bid::create([
            'listing_id' => $listingWon->id,
            'buyer_id' => $buyerOne->id,
            'requested_quantity_kg' => 300,
            'bid_amount_per_kg' => 185.00,
            'status' => Bid::STATUS_WON,
            'accepted_at' => now(),
            'idempotency_key' => 'bid_one_won_001',
        ]);

        $this->actingAs($buyerOne);
        $response = $this->get(route('bids.my'));

        $response->assertStatus(200);
        // Buyer One sees their #2 / 2 rank on Carrot and their own price 210.00
        $response->assertSee('#2 / 2', false);
        $response->assertSee('210.00');
        // Competitor Buyer Two's price (250.00) and identity must NEVER leak!
        $response->assertDontSee('250.00');
        $response->assertDontSee('Buyer Two');
        // Won deal shows Farmer's unmasked phone number
        $response->assertSee('Leeks');
        $response->assertSee('+94771110001');
    }

    public function test_farmer_sees_incoming_bid_counts_unmasked_phones_and_can_approve(): void
    {
        $crop = Crop::firstOrCreate(
            ['slug' => 'potato-test'],
            ['name_en' => 'Potato', 'name_si' => 'අර්තාපල්', 'name_ta' => 'உருளைக்கிழங்கு', 'is_active' => true]
        );

        $farmer = User::create([
            'name' => 'Farmer Kamala',
            'phone' => '+94774440004',
            'district' => 'Badulla',
            'city' => 'Welimada',
            'password' => 'Password123!',
        ]);
        $farmer->role = User::ROLE_FARMER;
        $farmer->save();

        $buyer = User::create([
            'name' => 'Buyer Nimal',
            'phone' => '+94775550005',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);

        $listing = Listing::create([
            'farmer_id' => $farmer->id,
            'crop_id' => $crop->id,
            'crop_name' => 'Potato',
            'district' => 'Badulla',
            'city' => 'Welimada',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 400,
            'available_quantity_kg' => 400,
            'min_order_kg' => 400,
            'quality_grade' => 'A',
            'status' => 'open',
            'ends_at' => now()->addDays(2),
        ]);

        $bid = Bid::create([
            'listing_id' => $listing->id,
            'buyer_id' => $buyer->id,
            'requested_quantity_kg' => 400,
            'bid_amount_per_kg' => 320.00,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_nimal_001',
        ]);

        $this->actingAs($farmer);

        // 1. Check /my-bids?tab=received shows incoming bid count & quoted ULID for JS modal
        $myBidsResponse = $this->get(route('bids.my', ['tab' => 'received']));
        $myBidsResponse->assertStatus(200);
        $myBidsResponse->assertSee('Buyer Nimal');
        $myBidsResponse->assertSee('+94775550005');
        $myBidsResponse->assertSee('320.00');
        $myBidsResponse->assertSee("reportBidId = '{$bid->id}'", false);

        // 2. Check /farmer/dashboard has quoted ULID (preventing JS SyntaxError) and incoming bid info
        $dashResponse = $this->get(route('farmer.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee("reportBidId = '{$bid->id}'", false);
        $dashResponse->assertSee('+94775550005');

        // 3. Farmer approves the bid
        $acceptResponse = $this->post(route('bids.accept', [$listing, $bid]));
        $acceptResponse->assertRedirect();

        $bid->refresh();
        $listing->refresh();
        $this->assertEquals(Bid::STATUS_WON, $bid->status);
        $this->assertEquals('completed', $listing->status);
    }
}
