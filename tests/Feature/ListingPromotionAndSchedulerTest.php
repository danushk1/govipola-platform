<?php

namespace Tests\Feature;

use App\Models\Bid;
use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingBoost;
use App\Models\PointTransaction;
use App\Models\User;
use App\Notifications\ListingSoldToHigherBidNotification;
use App\Services\ListingPromotionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ListingPromotionAndSchedulerTest extends TestCase
{
    use RefreshDatabase;

    protected User $farmer;
    protected User $buyer;
    protected Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        District::create([
            'name_en' => 'Badulla',
            'name_si' => 'බදුල්ල',
            'name_ta' => 'பதுளை',
            'province' => 'Uva',
            'is_active' => true,
        ]);

        Crop::create([
            'name_en' => 'Potato',
            'name_si' => 'අර්තාපල්',
            'name_ta' => 'உருளைக்கிழங்கு',
            'category' => 'vegetables',
            'is_active' => true,
        ]);

        $this->farmer = User::create([
            'name' => 'Wimalasena Farmer',
            'phone' => '+94778889900',
            'district' => 'Badulla',
            'city' => 'Welimada',
            'shop_slug' => 'wimalasena-farms',
            'password' => 'Password123!',
        ]);
        $this->farmer->role = User::ROLE_FARMER;
        $this->farmer->points_balance = 100;
        $this->farmer->save();

        PointTransaction::create([
            'user_id' => $this->farmer->id,
            'type' => PointTransaction::TYPE_PURCHASE,
            'points_delta' => 100,
            'balance_before' => 0,
            'balance_after' => 100,
            'reason' => 'Initial test points',
            'created_at' => now(),
        ]);

        $this->buyer = User::create([
            'name' => 'Sunil Buyer',
            'phone' => '+94779990011',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $this->buyer->role = User::ROLE_BUYER;
        $this->buyer->points_balance = 10;
        $this->buyer->save();

        $this->listing = Listing::create([
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'අර්තාපල්',
            'district' => 'Badulla',
            'city' => 'Welimada',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 2000,
            'available_quantity_kg' => 2000,
            'min_order_kg' => 100,
            'quality_grade' => 'A',
            'status' => 'open',
            'bids_count' => 0,
        ]);
    }

    public function test_farmer_can_apply_boost_6h_tier(): void
    {
        $this->actingAs($this->farmer);

        $response = $this->post(route('listings.boost', $this->listing), [
            'tier' => '6h',
        ]);

        $response->assertRedirect();
        $this->farmer->refresh();
        $this->listing->refresh();

        // 100 - 15 = 85 points
        $this->assertEquals(85, $this->farmer->points_balance);
        $this->assertNotNull($this->listing->boost_ends_at);
        $this->assertTrue($this->listing->isBoosted());

        $this->assertDatabaseHas('listing_boosts', [
            'listing_id' => $this->listing->id,
            'user_id' => $this->farmer->id,
            'type' => 'boost_6h',
            'points_spent' => 15,
        ]);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->farmer->id,
            'type' => PointTransaction::TYPE_BOOST,
            'points_delta' => -15,
            'balance_after' => 85,
        ]);
    }

    public function test_farmer_can_apply_boost_24h_and_48h_tiers(): void
    {
        $promotionService = app(ListingPromotionService::class);

        // Apply 24h boost (30 points)
        $boost24 = $promotionService->applyBoost($this->listing, $this->farmer, '24h', '127.0.0.1', null);
        $this->assertEquals('boost_24h', $boost24->type);
        $this->assertEquals(30, $boost24->points_spent);

        $this->farmer->refresh();
        $this->assertEquals(70, $this->farmer->points_balance); // 100 - 30 = 70

        // Apply 48h boost (50 points) -> extends already boosted listing
        $boost48 = $promotionService->applyBoost($this->listing, $this->farmer, '48h', '127.0.0.1', null);
        $this->assertEquals('boost_48h', $boost48->type);
        $this->assertEquals(50, $boost48->points_spent);

        $this->farmer->refresh();
        $this->assertEquals(20, $this->farmer->points_balance); // 70 - 50 = 20

        $this->listing->refresh();
        // Boost ends at should now be ~72 hours from now (24h + 48h)
        $this->assertGreaterThan(65, now()->diffInHours($this->listing->boost_ends_at));
    }

    public function test_boost_fails_if_insufficient_points(): void
    {
        $this->farmer->points_balance = 5;
        $this->farmer->save();

        $this->actingAs($this->farmer);

        $response = $this->post(route('listings.boost', $this->listing), [
            'tier' => '6h', // Requires 15 points
        ]);

        $response->assertSessionHas('error');
        $this->farmer->refresh();
        $this->assertEquals(5, $this->farmer->points_balance);
        $this->assertNull($this->listing->fresh()->boost_ends_at);
    }

    public function test_farmer_can_apply_featured_badge(): void
    {
        $this->actingAs($this->farmer);

        $response = $this->post(route('listings.feature', $this->listing));

        $response->assertRedirect();
        $this->farmer->refresh();
        $this->listing->refresh();

        // 100 - 25 = 75 points
        $this->assertEquals(75, $this->farmer->points_balance);
        $this->assertTrue((bool) $this->listing->is_featured);
        $this->assertNotNull($this->listing->featured_until);
        $this->assertTrue($this->listing->isFeatured());

        $this->assertDatabaseHas('listing_boosts', [
            'listing_id' => $this->listing->id,
            'type' => 'featured',
            'points_spent' => 25,
        ]);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->farmer->id,
            'type' => PointTransaction::TYPE_FEATURED,
            'points_delta' => -25,
            'balance_after' => 75,
        ]);
    }

    public function test_farmer_can_apply_urgent_badge(): void
    {
        $this->actingAs($this->farmer);

        $response = $this->post(route('listings.urgent', $this->listing));

        $response->assertRedirect();
        $this->farmer->refresh();
        $this->listing->refresh();

        // 100 - 15 = 85 points
        $this->assertEquals(85, $this->farmer->points_balance);
        $this->assertNotNull($this->listing->urgent_until);
        $this->assertTrue($this->listing->isUrgent());

        $this->assertDatabaseHas('listing_boosts', [
            'listing_id' => $this->listing->id,
            'type' => 'urgent',
            'points_spent' => 15,
        ]);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->farmer->id,
            'type' => PointTransaction::TYPE_URGENT,
            'points_delta' => -15,
            'balance_after' => 85,
        ]);
    }

    public function test_deadline_expiry_scheduler_command_closes_expired_listings(): void
    {
        Notification::fake();

        // Listing deadline expired 10 minutes ago
        $this->listing->ends_at = now()->subMinutes(10);
        $this->listing->status = 'open';
        $this->listing->save();

        // Active bid on the listing
        $bid = Bid::create([
            'listing_id' => $this->listing->id,
            'buyer_id' => $this->buyer->id,
            'bid_amount_per_kg' => 200,
            'requested_quantity_kg' => 500,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_exp_1',
        ]);

        // Run Artisan command
        $exitCode = Artisan::call('listings:expire-deadlines');
        $this->assertEquals(0, $exitCode);

        $this->listing->refresh();
        $this->assertEquals('completed', $this->listing->status);

        $bid->refresh();
        $this->assertEquals(Bid::STATUS_LOST, $bid->status);

        Notification::assertSentTo($this->buyer, ListingSoldToHigherBidNotification::class);
    }

    public function test_promotion_cleanup_scheduler_clears_expired_promotions(): void
    {
        // Expired Boost, Featured, and Urgent
        $this->listing->boost_ends_at = now()->subMinutes(5);
        $this->listing->is_featured = true;
        $this->listing->featured_until = now()->subMinutes(5);
        $this->listing->urgent_until = now()->subMinutes(5);
        $this->listing->save();

        $exitCode = Artisan::call('promotions:cleanup');
        $this->assertEquals(0, $exitCode);

        $this->listing->refresh();
        $this->assertNull($this->listing->boost_ends_at);
        $this->assertFalse((bool) $this->listing->is_featured);
        $this->assertNull($this->listing->featured_until);
        $this->assertNull($this->listing->urgent_until);
    }
}
