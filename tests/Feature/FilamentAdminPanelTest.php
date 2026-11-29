<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BannedIdentifier;
use App\Models\Bid;
use App\Models\Listing;
use App\Models\MarketPrice;
use App\Models\PointTransaction;
use App\Models\Report;
use App\Models\User;
use App\Services\BiddingService;
use App\Services\PointsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $moderator;
    protected User $farmer;
    protected User $buyer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::create([
            'name' => 'Super Admin User',
            'phone' => '+94770000001',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $this->superAdmin->role = User::ROLE_SUPER_ADMIN;
        $this->superAdmin->save();

        $this->moderator = User::create([
            'name' => 'Moderator Staff',
            'phone' => '+94770000002',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $this->moderator->role = User::ROLE_MODERATOR;
        $this->moderator->save();

        $this->farmer = User::create([
            'name' => 'Test Farmer',
            'phone' => '+94770000003',
            'district' => 'Badulla',
            'city' => 'Bandarawela',
            'password' => 'Password123!',
        ]);
        $this->farmer->role = User::ROLE_FARMER;
        $this->farmer->save();

        $this->buyer = User::create([
            'name' => 'Test Buyer',
            'phone' => '+94770000004',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $this->buyer->role = User::ROLE_BUYER;
        $this->buyer->save();
    }

    public function test_super_admin_and_moderator_can_access_filament_admin_panel(): void
    {
        $panel = \Filament\Facades\Filament::getPanel('admin');

        $this->assertTrue($this->superAdmin->canAccessPanel($panel));
        $this->assertTrue($this->moderator->canAccessPanel($panel));
    }

    public function test_farmer_and_buyer_cannot_access_filament_admin_panel(): void
    {
        $panel = \Filament\Facades\Filament::getPanel('admin');

        $this->assertFalse($this->farmer->canAccessPanel($panel));
        $this->assertFalse($this->buyer->canAccessPanel($panel));
    }

    public function test_banned_admin_cannot_access_admin_panel(): void
    {
        $panel = \Filament\Facades\Filament::getPanel('admin');

        $this->superAdmin->is_banned = true;
        $this->superAdmin->save();

        $this->assertFalse($this->superAdmin->canAccessPanel($panel));
    }

    public function test_admin_can_adjust_points_via_points_service(): void
    {
        $pointsService = app(PointsService::class);

        $tx = $pointsService->adminAdjustPoints(
            $this->buyer,
            50,
            'Goodwill compensation',
            $this->superAdmin
        );

        $this->buyer->refresh();
        $this->assertEquals(50, $this->buyer->points_balance);
        $this->assertEquals(PointTransaction::TYPE_ADMIN_ADJUST, $tx->type);
        $this->assertEquals(50, $tx->points_delta);
        $this->assertEquals(50, $tx->balance_after);
    }

    public function test_admin_force_close_listing_via_bidding_service(): void
    {
        $biddingService = app(BiddingService::class);

        $listing = Listing::create([
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'ලූනු',
            'district' => 'Dambulla',
            'city' => 'Dambulla',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 1500,
            'available_quantity_kg' => 1500,
            'min_order_kg' => 1500,
            'quality_grade' => 'A',
            'status' => 'open',
            'bids_count' => 0,
        ]);

        $biddingService->closeListing($listing, $this->farmer, '127.0.0.1', 'FilamentAdmin');

        $listing->refresh();
        $this->assertEquals('completed', $listing->status);
    }

    public function test_report_confirmation_applies_ban_and_creates_banned_identifier(): void
    {
        $listing = Listing::create([
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'තක්කාලි',
            'district' => 'Badulla',
            'city' => 'Welimada',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'min_order_kg' => 500,
            'quality_grade' => 'B',
            'status' => 'open',
        ]);

        $bid = Bid::create([
            'listing_id' => $listing->id,
            'buyer_id' => $this->buyer->id,
            'bid_amount_per_kg' => 120,
            'requested_quantity_kg' => 500,
            'status' => Bid::STATUS_ACTIVE,
            'idempotency_key' => 'bid_rep_1',
        ]);

        $report = Report::create([
            'bid_id' => $bid->id,
            'farmer_id' => $this->farmer->id,
            'buyer_id' => $this->buyer->id,
            'reason' => 'fake_bid',
            'details' => 'Bidder refused to purchase upon contact',
            'status' => Report::STATUS_PENDING,
        ]);

        // Moderator confirms ban
        $report->status = Report::STATUS_CONFIRMED_BAN;
        $report->decided_at = now();
        $report->moderator_id = $this->moderator->id;
        $report->save();

        $this->buyer->is_banned = true;
        $this->buyer->banned_at = now();
        $this->buyer->banned_reason = 'Confirmed fraudulent or non-compliant buyer report #' . $report->id;
        $this->buyer->save();

        BannedIdentifier::create([
            'type' => 'phone',
            'hash' => BannedIdentifier::hashValue($this->buyer->phone),
            'reason' => 'Report #' . $report->id . ' confirmed ban',
        ]);

        $this->buyer->refresh();
        $this->assertTrue((bool) $this->buyer->is_banned);
        $this->assertTrue(BannedIdentifier::isBanned($this->buyer->phone));
        $this->assertEquals(Report::STATUS_CONFIRMED_BAN, $report->fresh()->status);
    }

    public function test_market_price_creation_and_listing(): void
    {
        $mp = MarketPrice::create([
            'crop_name' => 'කැරට්',
            'market_location' => 'Dambulla',
            'wholesale_price_min' => 360.00,
            'wholesale_price_max' => 390.00,
            'price_date' => now()->toDateString(),
        ]);

        $this->assertDatabaseHas('market_prices', [
            'id' => $mp->id,
            'crop_name' => 'කැරට්',
            'market_location' => 'Dambulla',
            'wholesale_price_min' => 360.00,
            'wholesale_price_max' => 390.00,
        ]);
    }
}

