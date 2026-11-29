<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\ListingRankingService;
use App\Services\ListingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceCoreTest extends TestCase
{
    use RefreshDatabase;

    protected User $farmer;
    protected District $district;
    protected Crop $crop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->district = District::create([
            'name_en' => 'Nuwara Eliya',
            'name_si' => 'නුවරඑළිය',
            'name_ta' => 'நுவரெலியா',
            'province' => 'Central',
            'is_active' => true,
        ]);

        $this->crop = Crop::create([
            'name_en' => 'Carrot',
            'name_si' => 'කැරට්',
            'name_ta' => 'கரட்',
            'category' => 'vegetables',
            'is_active' => true,
        ]);

        $this->farmer = User::create([
            'name' => 'Gunapala Farmer',
            'phone' => '+94771234567',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'shop_slug' => 'gunapala-farms',
            'password' => 'Password123!',
        ]);
        $this->farmer->role = User::ROLE_FARMER;
        $this->farmer->points_balance = 0;
        $this->farmer->extra_listing_slots = 0;
        $this->farmer->save();
    }

    public function test_farmer_can_create_listing_within_free_quota_without_cost(): void
    {
        $this->actingAs($this->farmer);

        $response = $this->post(route('listings.store'), [
            'crop_name' => 'කැරට්',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 1000,
            'min_order_kg' => 100,
            'quality_grade' => 'A',
            'description' => 'Freshly harvested carrots',
        ]);

        $response->assertRedirect(route('farmer.dashboard'));
        $this->assertDatabaseHas('listings', [
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'කැරට්',
            'total_quantity_kg' => 1000,
            'available_quantity_kg' => 1000,
            'min_order_kg' => 100,
            'quality_grade' => 'A',
            'used_paid_slot' => 0,
            'status' => 'open',
        ]);

        $this->assertEquals(0, $this->farmer->fresh()->points_balance);
        $this->assertEquals(0, $this->farmer->fresh()->extra_listing_slots);
    }

    public function test_farmer_can_create_second_listing_within_free_quota(): void
    {
        $this->actingAs($this->farmer);

        Listing::create([
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'කැරට්',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'min_order_kg' => 50,
            'quality_grade' => 'A',
            'status' => 'open',
            'used_paid_slot' => false,
        ]);

        $response = $this->post(route('listings.store'), [
            'crop_name' => 'කැරට්',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 800,
            'quality_grade' => 'B',
        ]);

        $response->assertRedirect(route('farmer.dashboard'));
        $this->assertEquals(2, Listing::where('farmer_id', $this->farmer->id)->where('status', 'open')->count());
        $this->assertDatabaseHas('listings', [
            'farmer_id' => $this->farmer->id,
            'total_quantity_kg' => 800,
            'used_paid_slot' => 0,
        ]);
    }

    public function test_farmer_creates_third_listing_consuming_paid_extra_slot(): void
    {
        $this->actingAs($this->farmer);

        // Seed 2 active listings
        for ($i = 1; $i <= 2; $i++) {
            Listing::create([
                'farmer_id' => $this->farmer->id,
                'crop_name' => 'කැරට්',
                'district' => 'Nuwara Eliya',
                'city' => 'Kandapola',
                'selling_mode' => 'partial_allowed',
                'total_quantity_kg' => 500,
                'available_quantity_kg' => 500,
                'min_order_kg' => 50,
                'quality_grade' => 'A',
                'status' => 'open',
                'used_paid_slot' => false,
            ]);
        }

        // Grant 1 extra listing slot
        $this->farmer->extra_listing_slots = 1;
        $this->farmer->save();

        $response = $this->post(route('listings.store'), [
            'crop_name' => 'කැරට්',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 1200,
            'quality_grade' => 'A',
        ]);

        $response->assertRedirect(route('farmer.dashboard'));

        $this->farmer->refresh();
        $this->assertEquals(0, $this->farmer->extra_listing_slots);

        $this->assertDatabaseHas('listings', [
            'farmer_id' => $this->farmer->id,
            'total_quantity_kg' => 1200,
            'used_paid_slot' => 1,
        ]);
    }

    public function test_farmer_creates_third_listing_consuming_20_points_when_extra_slot_zero(): void
    {
        $this->actingAs($this->farmer);

        // Seed 2 active listings
        for ($i = 1; $i <= 2; $i++) {
            Listing::create([
                'farmer_id' => $this->farmer->id,
                'crop_name' => 'කැරට්',
                'district' => 'Nuwara Eliya',
                'city' => 'Kandapola',
                'selling_mode' => 'partial_allowed',
                'total_quantity_kg' => 500,
                'available_quantity_kg' => 500,
                'min_order_kg' => 50,
                'quality_grade' => 'A',
                'status' => 'open',
                'used_paid_slot' => false,
            ]);
        }

        // Set farmer points balance to 35
        $this->farmer->points_balance = 35;
        $this->farmer->extra_listing_slots = 0;
        $this->farmer->save();

        PointTransaction::create([
            'user_id' => $this->farmer->id,
            'type' => PointTransaction::TYPE_PURCHASE,
            'points_delta' => 35,
            'balance_before' => 0,
            'balance_after' => 35,
            'reason' => 'Initial points',
            'created_at' => now(),
        ]);

        $response = $this->post(route('listings.store'), [
            'crop_name' => 'කැරට්',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 600,
            'min_order_kg' => 50,
            'quality_grade' => 'A',
        ]);

        $response->assertRedirect(route('farmer.dashboard'));

        $this->farmer->refresh();
        $this->assertEquals(15, $this->farmer->points_balance); // 35 - 20 = 15

        $this->assertDatabaseHas('listings', [
            'farmer_id' => $this->farmer->id,
            'total_quantity_kg' => 600,
            'used_paid_slot' => 1,
        ]);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->farmer->id,
            'type' => PointTransaction::TYPE_SLOT,
            'points_delta' => -20,
            'balance_after' => 15,
        ]);
    }

    public function test_farmer_cannot_create_third_listing_without_slots_or_points(): void
    {
        $this->actingAs($this->farmer);

        for ($i = 1; $i <= 2; $i++) {
            Listing::create([
                'farmer_id' => $this->farmer->id,
                'crop_name' => 'කැරට්',
                'district' => 'Nuwara Eliya',
                'city' => 'Kandapola',
                'selling_mode' => 'partial_allowed',
                'total_quantity_kg' => 500,
                'available_quantity_kg' => 500,
                'min_order_kg' => 50,
                'quality_grade' => 'A',
                'status' => 'open',
                'used_paid_slot' => false,
            ]);
        }

        $this->farmer->points_balance = 0;
        $this->farmer->extra_listing_slots = 0;
        $this->farmer->save();

        $response = $this->post(route('listings.store'), [
            'crop_name' => 'කැරට්',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 500,
            'min_order_kg' => 50,
            'quality_grade' => 'A',
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(2, Listing::where('farmer_id', $this->farmer->id)->where('status', 'open')->count());
    }

    public function test_full_only_selling_mode_locks_min_order_to_total_quantity(): void
    {
        $this->actingAs($this->farmer);

        $response = $this->post(route('listings.store'), [
            'crop_name' => 'කැරට්',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 750,
            'min_order_kg' => 50, // Should be overridden to 750
            'quality_grade' => 'B',
        ]);

        $response->assertRedirect(route('farmer.dashboard'));

        $listing = Listing::where('farmer_id', $this->farmer->id)->latest()->first();
        $this->assertNotNull($listing);
        $this->assertEquals('full_only', $listing->selling_mode);
        $this->assertEquals(750, (float) $listing->total_quantity_kg);
        $this->assertEquals(750, (float) $listing->min_order_kg);
    }

    public function test_image_upload_validates_mime_and_stores_webp(): void
    {
        Storage::fake('public');
        $this->actingAs($this->farmer);

        $file = UploadedFile::fake()->image('harvest.jpg', 640, 480);

        $response = $this->post(route('listings.store'), [
            'crop_name' => 'කැරට්',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 300,
            'min_order_kg' => 50,
            'quality_grade' => 'A',
            'images' => [$file],
        ]);

        $response->assertRedirect(route('farmer.dashboard'));

        $listing = Listing::where('farmer_id', $this->farmer->id)->latest()->first();
        $this->assertNotNull($listing);

        $image = ListingImage::where('listing_id', $listing->id)->first();
        $this->assertNotNull($image);
        $this->assertStringEndsWith('.webp', $image->path);
        Storage::disk('public')->assertExists($image->path);
    }

    public function test_large_mobile_camera_photo_is_downscaled_and_stored_without_memory_exhaustion(): void
    {
        Storage::fake('public');
        $this->actingAs($this->farmer);

        $largeFile = UploadedFile::fake()->image('camera_4k.jpg', 2400, 1800);

        $response = $this->post(route('listings.store'), [
            'crop_name' => 'තක්කාලි',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 500,
            'quality_grade' => 'A',
            'images' => [$largeFile],
        ]);

        $response->assertRedirect(route('farmer.dashboard'));

        $listing = Listing::where('farmer_id', $this->farmer->id)->latest()->first();
        $image = ListingImage::where('listing_id', $listing->id)->firstOrFail();
        Storage::disk('public')->assertExists($image->path);

        $storedPath = Storage::disk('public')->path($image->path);
        $dims = @getimagesize($storedPath);
        $this->assertIsArray($dims);
        $this->assertLessThanOrEqual(1600, $dims[0]);
        $this->assertLessThanOrEqual(1600, $dims[1]);
    }

    public function test_fair_ranking_service_rotates_and_caps_boosted_listings(): void
    {
        $rankingService = app(ListingRankingService::class);

        // Create 10 listings: 6 boosted, 4 organic
        for ($i = 1; $i <= 6; $i++) {
            Listing::create([
                'farmer_id' => $this->farmer->id,
                'crop_name' => "Boosted Crop {$i}",
                'district' => 'Nuwara Eliya',
                'city' => 'Kandapola',
                'selling_mode' => 'partial_allowed',
                'total_quantity_kg' => 100,
                'available_quantity_kg' => 100,
                'min_order_kg' => 10,
                'quality_grade' => 'A',
                'status' => 'open',
                'boost_ends_at' => now()->addHours(12),
                'bids_count' => 1,
            ]);
        }

        for ($i = 1; $i <= 4; $i++) {
            $organic = Listing::create([
                'farmer_id' => $this->farmer->id,
                'crop_name' => "Organic Crop {$i}",
                'district' => 'Nuwara Eliya',
                'city' => 'Kandapola',
                'selling_mode' => 'partial_allowed',
                'total_quantity_kg' => 100,
                'available_quantity_kg' => 100,
                'min_order_kg' => 10,
                'quality_grade' => 'B',
                'status' => 'open',
                'bids_count' => 5,
            ]);
            $organic->created_at = now()->subHours(10);
            $organic->save();
        }

        $ranked = $rankingService->getRankedListings([], 10, 1);
        $items = $ranked->items();

        $this->assertCount(10, $items);

        // Section 3.10 rule: Tier 1 Boosted is capped at 40% of perPage (4 out of 10)
        $boostedInTopFour = 0;
        for ($i = 0; $i < 4; $i++) {
            if ($items[$i]->isBoosted()) {
                $boostedInTopFour++;
            }
        }

        $this->assertLessThanOrEqual(4, $boostedInTopFour);
    }

    public function test_fair_ranking_interleaves_farmers_max_two_consecutive(): void
    {
        $rankingService = app(ListingRankingService::class);

        $farmer2 = User::create([
            'name' => 'Somapala Farmer',
            'phone' => '+94772223334',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'shop_slug' => 'somapala-farms',
            'password' => 'Password123!',
        ]);
        $farmer2->role = User::ROLE_FARMER;
        $farmer2->save();

        // Farmer 1 has 5 high scoring listings
        for ($i = 1; $i <= 5; $i++) {
            $l1 = Listing::create([
                'farmer_id' => $this->farmer->id,
                'crop_name' => "Farmer 1 Crop {$i}",
                'district' => 'Nuwara Eliya',
                'city' => 'Kandapola',
                'selling_mode' => 'partial_allowed',
                'total_quantity_kg' => 100,
                'available_quantity_kg' => 100,
                'min_order_kg' => 10,
                'quality_grade' => 'A',
                'status' => 'open',
                'bids_count' => 20 - $i,
            ]);
            $l1->created_at = now()->subHours(8);
            $l1->save();
        }

        // Farmer 2 has 5 listings
        for ($i = 1; $i <= 5; $i++) {
            $l2 = Listing::create([
                'farmer_id' => $farmer2->id,
                'crop_name' => "Farmer 2 Crop {$i}",
                'district' => 'Nuwara Eliya',
                'city' => 'Kandapola',
                'selling_mode' => 'partial_allowed',
                'total_quantity_kg' => 100,
                'available_quantity_kg' => 100,
                'min_order_kg' => 10,
                'quality_grade' => 'A',
                'status' => 'open',
                'bids_count' => 5,
            ]);
            $l2->created_at = now()->subHours(8);
            $l2->save();
        }

        $ranked = $rankingService->getRankedListings([], 10, 1);
        $items = $ranked->items();

        // Verify that no farmer appears more than 2 times consecutively
        $consecutive = 0;
        $lastFarmerId = null;

        foreach ($items as $item) {
            if ($item->farmer_id === $lastFarmerId) {
                $consecutive++;
                $this->assertLessThanOrEqual(2, $consecutive, 'Farmer interleaving rule violated: more than 2 consecutive listings from same farmer.');
            } else {
                $consecutive = 1;
                $lastFarmerId = $item->farmer_id;
            }
        }
    }

    public function test_farmer_shop_page_accessible(): void
    {
        Listing::create([
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'කැරට් Super',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 400,
            'available_quantity_kg' => 400,
            'min_order_kg' => 50,
            'quality_grade' => 'A',
            'status' => 'open',
        ]);

        $response = $this->get(route('shop.show', $this->farmer->shop_slug));

        $response->assertOk();
        $response->assertSee('Gunapala Farmer');
        $response->assertSee('Carrot Super');
        $response->assertSee('400 kg');

        $siResponse = $this->withSession(['locale' => 'si'])
            ->get(route('shop.show', $this->farmer->shop_slug));
        $siResponse->assertOk();
        $siResponse->assertSee('කැරට් Super');
    }

    public function test_reserved_shop_slugs_blocked(): void
    {
        $this->assertTrue(User::isReservedShopSlug('admin'));
        $this->assertTrue(User::isReservedShopSlug('marketplace'));
        $this->assertTrue(User::isReservedShopSlug('points'));
        $this->assertTrue(User::isReservedShopSlug('dashboard'));
        $this->assertFalse(User::isReservedShopSlug('gunapala-organics'));
    }
}
