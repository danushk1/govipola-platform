<?php

namespace Tests\Feature;

use App\Exceptions\BumpException;
use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingBump;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\BiddingService;
use App\Services\BumpService;
use App\Services\ListingRankingService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class ListingRankingAndBumpTest extends TestCase
{
    use RefreshDatabase;

    protected User $farmer;
    protected User $otherFarmer;
    protected User $buyer;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        District::create([
            'name_en' => 'Nuwara Eliya',
            'name_si' => 'නුවරඑළිය',
            'name_ta' => 'நுவரெலியா',
            'province' => 'Central',
            'is_active' => true,
        ]);

        Crop::create([
            'name_en' => 'Tomato',
            'name_si' => 'තක්කාලි',
            'name_ta' => 'தக்காளி',
            'category' => 'vegetables',
            'slug' => 'tomato',
            'is_active' => true,
        ]);

        Crop::create([
            'name_en' => 'Carrot',
            'name_si' => 'කැරට්',
            'name_ta' => 'கரட்',
            'category' => 'vegetables',
            'slug' => 'carrot',
            'is_active' => true,
        ]);

        $this->farmer = User::create([
            'name' => 'Farmer One',
            'phone' => '+94771001001',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'shop_slug' => 'farmer-one-shop',
            'last_login_ip' => '203.0.113.10',
            'device_hash' => 'farmer-device-hash-001',
            'password' => 'Password123!',
        ]);
        $this->farmer->role = User::ROLE_FARMER;
        $this->farmer->phone_verified_at = now();
        $this->farmer->points_balance = 20;
        $this->farmer->save();

        PointTransaction::create([
            'user_id' => $this->farmer->id,
            'type' => PointTransaction::TYPE_PURCHASE,
            'points_delta' => 20,
            'balance_before' => 0,
            'balance_after' => 20,
            'reason' => 'Initial test points',
            'created_at' => now(),
        ]);

        $this->otherFarmer = User::create([
            'name' => 'Farmer Two',
            'phone' => '+94771001002',
            'district' => 'Nuwara Eliya',
            'city' => 'Ragala',
            'shop_slug' => 'farmer-two-shop',
            'password' => 'Password123!',
        ]);
        $this->otherFarmer->role = User::ROLE_FARMER;
        $this->otherFarmer->phone_verified_at = now();
        $this->otherFarmer->save();

        $this->buyer = User::create([
            'name' => 'Buyer Verified',
            'phone' => '+94771002001',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'last_login_ip' => '198.51.100.25',
            'device_hash' => 'buyer-device-hash-001',
            'password' => 'Password123!',
        ]);
        $this->buyer->role = User::ROLE_BUYER;
        $this->buyer->phone_verified_at = now();
        $this->buyer->points_balance = 20;
        $this->buyer->save();

        $this->admin = User::create([
            'name' => 'Super Admin',
            'phone' => '+94771009999',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $this->admin->role = User::ROLE_SUPER_ADMIN;
        $this->admin->save();
    }

    protected function makeListing(User $farmer, array $overrides = []): Listing
    {
        return Listing::create(array_merge([
            'farmer_id' => $farmer->id,
            'crop_name' => 'තක්කාලි',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'min_order_kg' => 50,
            'quality_grade' => 'A',
            'status' => 'open',
            'ends_at' => now()->addDays(3),
            'rank_at' => now(),
            'bump_count' => 0,
        ], $overrides));
    }

    public function test_free_bump_respects_dynamic_cooldown_setting_immediately(): void
    {
        $bumpService = app(BumpService::class);
        $settings = app(SettingsService::class);

        $listing = $this->makeListing($this->farmer, [
            'rank_at' => now()->subDays(2),
            'ends_at' => now()->addDays(4),
        ]);
        $originalEndsAt = $listing->ends_at->toIso8601String();

        // 1st free bump succeeds
        $first = $bumpService->freeBump($listing, $this->farmer, 'free_key_1', '10.0.0.1', 'PHPUnit');
        $this->assertEquals(ListingBump::TYPE_FREE, $first->type);
        $this->assertEquals(0, $first->points_spent);

        $listing->refresh();
        $this->assertEquals(1, $listing->bump_count);
        $this->assertNotNull($listing->last_free_bump_at);
        // Never changes expires_at
        $this->assertEquals($originalEndsAt, $listing->ends_at->toIso8601String());

        // Set last_free_bump_at to 6 hours ago -> refused under default 12h cooldown
        $listing->last_free_bump_at = now()->subHours(6);
        $listing->save();

        try {
            $bumpService->freeBump($listing, $this->farmer, 'free_key_2', '10.0.0.1', 'PHPUnit');
            $this->fail('Expected BumpException while on 12h cooldown.');
        } catch (BumpException $e) {
            $this->assertEquals('cooldown_active', $e->errorCode);
        }

        // Change cooldown to 4 hours -> immediately allowed without waiting!
        $settings->set('free_bump_cooldown_hours', 4, $this->admin);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'platform_setting.updated',
            'subject_id' => 'free_bump_cooldown_hours',
        ]);

        $second = $bumpService->freeBump($listing, $this->farmer, 'free_key_3', '10.0.0.1', 'PHPUnit');
        $this->assertEquals(ListingBump::TYPE_FREE, $second->type);
        $this->assertEquals(2, $listing->fresh()->bump_count);
    }

    public function test_idempotent_double_tap_and_duplicate_bump_guard(): void
    {
        $bumpService = app(BumpService::class);
        $listing = $this->makeListing($this->farmer);

        // Two requests with the exact same idempotency_key -> only 1 bump row created, bump_count increments once
        $key = 'idem_' . Str::random(16);
        $bump1 = $bumpService->freeBump($listing, $this->farmer, $key);
        $bump2 = $bumpService->freeBump($listing, $this->farmer, $key);

        $this->assertEquals($bump1->id, $bump2->id);
        $this->assertEquals(1, ListingBump::where('listing_id', $listing->id)->count());
        $this->assertEquals(1, $listing->fresh()->bump_count);

        // Two paid bump requests when hourly cap = 1 (simulating sequential lock resolution of concurrent taps)
        $paid1 = $bumpService->paidBump($listing, $this->farmer, 'paid_req_1');
        $this->assertEquals(17, $this->farmer->fresh()->points_balance);

        try {
            $bumpService->paidBump($listing, $this->farmer, 'paid_req_2');
            $this->fail('Expected hourly cap error on second paid bump within 1 hour.');
        } catch (BumpException $e) {
            $this->assertEquals('hourly_cap_reached', $e->errorCode);
        }

        // Balance and paid bump count remain unchanged by blocked 2nd attempt
        $this->assertEquals(17, $this->farmer->fresh()->points_balance);
        $this->assertEquals(1, ListingBump::where('listing_id', $listing->id)->where('type', ListingBump::TYPE_PAID)->count());
    }

    public function test_non_owner_gets_403_and_closed_expired_banned_listings_cannot_bump(): void
    {
        $listing = $this->makeListing($this->farmer);

        // Non-owner receives HTTP 403
        $this->actingAs($this->otherFarmer)
            ->postJson(route('listings.bump', $listing), ['mode' => 'free'])
            ->assertStatus(403);

        // Closed listing refused
        $listing->status = 'completed';
        $listing->save();
        $this->actingAs($this->farmer)
            ->postJson(route('listings.bump', $listing), ['mode' => 'free'])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'listing_not_open');

        // Expired listing refused
        $listing->status = 'open';
        $listing->ends_at = now()->subMinutes(10);
        $listing->save();
        $this->actingAs($this->farmer)
            ->postJson(route('listings.bump', $listing), ['mode' => 'free'])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'listing_expired');

        // Banned user refused (blocked by not.banned middleware with redirect / or BumpService 403)
        $listing->ends_at = now()->addDays(2);
        $listing->save();
        $this->farmer->is_banned = true;
        $this->farmer->save();

        try {
            app(BumpService::class)->freeBump($listing, $this->farmer);
            $this->fail('Banned user should not be able to bump.');
        } catch (BumpException $e) {
            $this->assertEquals('banned_user', $e->errorCode);
        }
    }

    public function test_paid_bump_charges_once_writes_ledger_respects_caps_and_never_extends_expiry(): void
    {
        $bumpService = app(BumpService::class);
        $settings = app(SettingsService::class);

        $originalRank = now()->subHours(10);
        $originalEndsAt = now()->addDays(2);
        $listing = $this->makeListing($this->farmer, [
            'rank_at' => $originalRank,
            'last_free_bump_at' => now()->subHours(1),
            'ends_at' => $originalEndsAt,
        ]);

        // Set balance to 2 (less than default 3) -> fails without altering rank_at
        $this->farmer->points_balance = 2;
        $this->farmer->save();

        try {
            $bumpService->paidBump($listing, $this->farmer, 'insufficient_key_1');
            $this->fail('Should fail with insufficient points.');
        } catch (BumpException $e) {
            $this->assertEquals('insufficient_points', $e->errorCode);
        }
        $this->assertEquals($originalRank->format('Y-m-d H:i:s'), $listing->fresh()->rank_at->format('Y-m-d H:i:s'));

        // Restore balance to 20 -> paid bump succeeds cleanly
        $this->farmer->points_balance = 20;
        $this->farmer->save();

        $paidKey = 'paid_idem_unique';
        $bump = $bumpService->paidBump($listing, $this->farmer, $paidKey, '10.1.2.3', 'AgentX');
        $this->assertEquals(ListingBump::TYPE_PAID, $bump->type);
        $this->assertEquals(3, $bump->points_spent);
        $this->assertEquals(17, $this->farmer->fresh()->points_balance);

        // Same idempotency key charges zero additional points
        $bumpService->paidBump($listing, $this->farmer, $paidKey, '10.1.2.3', 'AgentX');
        $this->assertEquals(17, $this->farmer->fresh()->points_balance);

        // Ledger row written with TYPE_BUMP
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->farmer->id,
            'type' => PointTransaction::TYPE_BUMP,
            'points_delta' => -3,
            'balance_before' => 20,
            'balance_after' => 17,
            'reference_id' => $listing->id,
        ]);

        // Expires_at untouched
        $this->assertEquals($originalEndsAt->format('Y-m-d H:i:s'), $listing->fresh()->ends_at->format('Y-m-d H:i:s'));

        // Raise hourly cap and test daily cap = 2
        $settings->set('max_paid_bumps_per_listing_per_hour', 5, $this->admin);
        $settings->set('max_paid_bumps_per_listing_per_day', 2, $this->admin);

        $bumpService->paidBump($listing, $this->farmer, 'paid_day_2');
        $this->assertEquals(14, $this->farmer->fresh()->points_balance);

        try {
            $bumpService->paidBump($listing, $this->farmer, 'paid_day_3');
            $this->fail('Daily cap should block 3rd paid bump.');
        } catch (BumpException $e) {
            $this->assertEquals('daily_cap_reached', $e->errorCode);
        }
    }

    public function test_boost_rotation_is_session_stable_and_capped_at_40_percent(): void
    {
        $ranking = app(ListingRankingService::class);

        // 6 boosted listings + 14 normal listings = 20 total
        for ($i = 1; $i <= 6; $i++) {
            $owner = ($i % 2 === 0) ? $this->farmer : $this->otherFarmer;
            $this->makeListing($owner, [
                'crop_name' => "Boost {$i}",
                'boost_ends_at' => now()->addHours(6),
                'rank_at' => now()->subHours($i),
            ]);
        }

        for ($i = 1; $i <= 14; $i++) {
            $owner = ($i % 2 === 0) ? $this->farmer : $this->otherFarmer;
            $this->makeListing($owner, [
                'crop_name' => "Normal {$i}",
                'rank_at' => now()->subMinutes($i),
            ]);
        }

        // Session A page 1 & page 2 stay deterministic across repeat calls
        $sessionA1 = $ranking->getRankedListings(['sort' => 'recommended'], 10, 1, 'session_alpha')->pluck('id')->all();
        $sessionA1Repeat = $ranking->getRankedListings(['sort' => 'recommended'], 10, 1, 'session_alpha')->pluck('id')->all();
        $sessionA2 = $ranking->getRankedListings(['sort' => 'recommended'], 10, 2, 'session_alpha')->pluck('id')->all();

        $this->assertSame($sessionA1, $sessionA1Repeat);
        $this->assertCount(10, $sessionA1);
        $this->assertCount(10, $sessionA2);
        $this->assertEmpty(array_intersect($sessionA1, $sessionA2));

        // Each page has <= 40% boosted items (<= 4 out of 10)
        $page1Items = $ranking->getRankedListings(['sort' => 'recommended'], 10, 1, 'session_alpha')->items();
        $page2Items = $ranking->getRankedListings(['sort' => 'recommended'], 10, 2, 'session_alpha')->items();

        $boostedP1 = collect($page1Items)->filter->isBoosted()->count();
        $boostedP2 = collect($page2Items)->filter->isBoosted()->count();
        $this->assertLessThanOrEqual(4, $boostedP1);
        $this->assertLessThanOrEqual(4, $boostedP2);
    }

    public function test_ordering_bumped_old_listing_tops_tier_2_and_limits_farmer_streak(): void
    {
        $ranking = app(ListingRankingService::class);
        $bumpService = app(BumpService::class);

        $oldListing = $this->makeListing($this->otherFarmer, [
            'crop_name' => 'කැරට්',
            'rank_at' => now()->subDays(5),
        ]);
        $oldListing->created_at = now()->subDays(5);
        $oldListing->save();

        $farmerThree = User::create([
            'name' => 'Farmer Three',
            'phone' => '+94771001003',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'shop_slug' => 'farmer-three-shop',
            'password' => 'Password123!',
        ]);
        $farmerThree->role = User::ROLE_FARMER;
        $farmerThree->save();

        // 2 newer listings from Farmer One and 2 from Farmer Three (no >2 streak needed before old listing)
        for ($i = 1; $i <= 2; $i++) {
            $this->makeListing($this->farmer, [
                'crop_name' => 'තක්කාලි',
                'rank_at' => now()->subMinutes($i),
            ]);
            $this->makeListing($farmerThree, [
                'crop_name' => 'තක්කාලි',
                'rank_at' => now()->subMinutes($i + 10),
            ]);
        }

        // Before bump: old listing is at the bottom
        $beforeIds = $ranking->getRankedListings([], 10, 1, 'sess1')->pluck('id')->all();
        $this->assertEquals($oldListing->id, end($beforeIds));

        // Free bump old listing -> moves to #1 of Tier 2!
        $bumpService->freeBump($oldListing, $this->otherFarmer);

        $afterItems = $ranking->getRankedListings([], 10, 1, 'sess1')->items();
        $this->assertEquals($oldListing->id, $afterItems[0]->id);

        // Preferred crop 'තක්කාලි' prioritizes Tomato items over non-Tomato inside Tier 2
        $preferredItems = $ranking->getRankedListings(['preferred_crop' => 'Tomato'], 10, 1, 'sess2')->items();
        $this->assertEquals('තක්කාලි', $preferredItems[0]->crop_name);

        // Add more listings from Farmer One so streak breaking is stressed too
        for ($i = 1; $i <= 3; $i++) {
            $this->makeListing($this->farmer, [
                'crop_name' => 'තක්කාලි',
                'rank_at' => now()->subSeconds($i),
            ]);
        }
        ListingRankingService::bumpCacheVersion();
        $streakItems = $ranking->getRankedListings([], 10, 1, 'sess3')->items();

        // No farmer appears more than twice consecutively
        $consecutive = 0;
        $lastFarmer = null;
        foreach ($streakItems as $item) {
            if ($item->farmer_id === $lastFarmer) {
                $consecutive++;
                $this->assertLessThanOrEqual(2, $consecutive);
            } else {
                $consecutive = 1;
                $lastFarmer = $item->farmer_id;
            }
        }
    }

    public function test_activity_bump_guards_collusion_unverified_and_interval(): void
    {
        $settings = app(SettingsService::class);
        $biddingService = app(BiddingService::class);

        $oldRankAt = now()->subHours(5);
        $listing = $this->makeListing($this->farmer, [
            'rank_at' => $oldRankAt,
        ]);

        // 1. Default activity_bump_enabled is OFF -> does not bump
        $biddingService->placeOrUpdateBid($listing, $this->buyer, [
            'bid_amount_per_kg' => 150,
            'requested_quantity_kg' => 100,
        ], '198.51.100.99', 'UA');
        $this->assertEquals($oldRankAt->format('Y-m-d H:i:s'), $listing->fresh()->rank_at->format('Y-m-d H:i:s'));

        // Enable activity bump
        $settings->set('activity_bump_enabled', 1, $this->admin);
        $settings->set('activity_bump_min_interval_minutes', 30, $this->admin);

        // 2. Unverified buyer -> ignored
        $unverified = User::create([
            'name' => 'Unverified',
            'phone' => '+94771005555',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $unverified->role = User::ROLE_BUYER;
        $unverified->points_balance = 10;
        $unverified->save();

        $biddingService->placeOrUpdateBid($listing->fresh(), $unverified, [
            'bid_amount_per_kg' => 155,
            'requested_quantity_kg' => 100,
        ], '198.51.100.55', 'UA');
        $this->assertEquals($oldRankAt->format('Y-m-d H:i:s'), $listing->fresh()->rank_at->format('Y-m-d H:i:s'));

        // 3. Same-device buyer -> ignored
        $sameDeviceBuyer = User::create([
            'name' => 'SameDevice',
            'phone' => '+94771006666',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'device_hash' => 'farmer-device-hash-001',
            'password' => 'Password123!',
        ]);
        $sameDeviceBuyer->role = User::ROLE_BUYER;
        $sameDeviceBuyer->phone_verified_at = now();
        $sameDeviceBuyer->points_balance = 10;
        $sameDeviceBuyer->save();

        $biddingService->placeOrUpdateBid($listing->fresh(), $sameDeviceBuyer, [
            'bid_amount_per_kg' => 160,
            'requested_quantity_kg' => 100,
        ], '198.51.100.66', 'UA');
        $this->assertEquals($oldRankAt->format('Y-m-d H:i:s'), $listing->fresh()->rank_at->format('Y-m-d H:i:s'));

        // 4. Same-IP buyer -> ignored
        $otherBuyer = User::create([
            'name' => 'Legit Buyer',
            'phone' => '+94771007777',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'device_hash' => 'legit-device-hash-777',
            'password' => 'Password123!',
        ]);
        $otherBuyer->role = User::ROLE_BUYER;
        $otherBuyer->phone_verified_at = now();
        $otherBuyer->points_balance = 10;
        $otherBuyer->save();

        $biddingService->placeOrUpdateBid($listing->fresh(), $otherBuyer, [
            'bid_amount_per_kg' => 165,
            'requested_quantity_kg' => 100,
        ], '203.0.113.10', 'UA'); // matches farmer's last_login_ip
        $this->assertEquals($oldRankAt->format('Y-m-d H:i:s'), $listing->fresh()->rank_at->format('Y-m-d H:i:s'));

        // 5. Legitimate distinct verified buyer with different device & IP -> triggers activity bump!
        $legitBuyer2 = User::create([
            'name' => 'Legit Buyer 2',
            'phone' => '+94771008888',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'device_hash' => 'legit-device-hash-888',
            'password' => 'Password123!',
        ]);
        $legitBuyer2->role = User::ROLE_BUYER;
        $legitBuyer2->phone_verified_at = now();
        $legitBuyer2->points_balance = 10;
        $legitBuyer2->save();

        $biddingService->placeOrUpdateBid($listing->fresh(), $legitBuyer2, [
            'bid_amount_per_kg' => 170,
            'requested_quantity_kg' => 100,
        ], '198.51.100.88', 'UA');

        $this->assertGreaterThan($oldRankAt, $listing->fresh()->rank_at);
        $this->assertDatabaseHas('listing_bumps', [
            'listing_id' => $listing->id,
            'type' => ListingBump::TYPE_ACTIVITY,
        ]);
    }

    public function test_admin_reset_cooldown_writes_admin_reset_row_and_audit_log(): void
    {
        $bumpService = app(BumpService::class);
        $listing = $this->makeListing($this->farmer, [
            'last_free_bump_at' => now()->subMinutes(15),
        ]);

        $reset = $bumpService->adminResetCooldown($listing, $this->admin, 'Customer support goodwill reset');
        $this->assertEquals(ListingBump::TYPE_ADMIN_RESET, $reset->type);
        $this->assertNull($listing->fresh()->last_free_bump_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'listing.free_bump_cooldown_reset',
            'subject_id' => $listing->id,
        ]);

        // Farmer can now free bump again immediately
        $bump = $bumpService->freeBump($listing->fresh(), $this->farmer, 'after_admin_reset');
        $this->assertEquals(ListingBump::TYPE_FREE, $bump->type);
    }

    public function test_bump_rate_limit_and_farmer_dashboard_renders_bump_ui(): void
    {
        RateLimiter::clear('bump');
        $listing = $this->makeListing($this->farmer);

        $this->actingAs($this->farmer)
            ->withSession(['locale' => 'si'])
            ->get(route('farmer.dashboard'))
            ->assertOk()
            ->assertSee('උඩට ගෙන එන්න (නොමිලේ)')
            ->assertSee('ඔබේ දැන්වීම දැන්');

        // Also test keyset cursor pagination on (rank_at, id)
        $l2 = $this->makeListing($this->otherFarmer, ['rank_at' => now()->subMinutes(10)]);
        $l3 = $this->makeListing($this->farmer, ['rank_at' => now()->subMinutes(20)]);

        $ranking = app(ListingRankingService::class);
        $cursorPage1 = $ranking->getKeysetCursorListings([], 2, null);
        $this->assertTrue($cursorPage1['has_more']);
        $this->assertCount(2, $cursorPage1['items']);
        $this->assertNotNull($cursorPage1['next_cursor']);

        $cursorPage2 = $ranking->getKeysetCursorListings([], 2, $cursorPage1['next_cursor']);
        $this->assertFalse($cursorPage2['has_more']);
        $this->assertCount(1, $cursorPage2['items']);
        $this->assertEquals($l3->id, $cursorPage2['items']->first()->id);

        // Shop and Crop pages order by rank_at DESC
        $l3->rank_at = now()->addMinutes(5);
        $l3->save();
        ListingRankingService::bumpCacheVersion();

        $shopRes = $this->get(route('shop.show', $this->farmer->shop_slug));
        $shopRes->assertOk();
        $openIds = $shopRes->viewData('openListings')->pluck('id')->all();
        $this->assertEquals($l3->id, $openIds[0]);

        $cropRes = $this->get(route('crop.show', 'tomato'));
        $cropRes->assertOk();
        $cropIds = $cropRes->viewData('listings')->pluck('id')->all();
        $this->assertEquals($l3->id, $cropIds[0]);

        // Rate limit: 10 requests per hour per user allowed, 11th throttled with 429
        for ($i = 0; $i < 10; $i++) {
            $res = $this->actingAs($this->farmer)
                ->postJson(route('listings.bump', $listing), [
                    'mode' => 'free',
                    'idempotency_key' => 'rl_key_' . $i,
                ]);
            $this->assertNotEquals(429, $res->getStatusCode());
        }

        $this->actingAs($this->farmer)
            ->postJson(route('listings.bump', $listing), [
                'mode' => 'free',
                'idempotency_key' => 'rl_key_11',
            ])
            ->assertStatus(429);
    }
}
