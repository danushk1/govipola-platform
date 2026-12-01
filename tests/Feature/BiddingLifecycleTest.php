<?php

namespace Tests\Feature;

use App\Models\BannedIdentifier;
use App\Models\Bid;
use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\PointTransaction;
use App\Models\Report;
use App\Models\User;
use App\Notifications\BidAcceptedWinnerNotification;
use App\Notifications\ListingSoldToHigherBidNotification;
use App\Notifications\OutbidNotification;
use App\Services\BiddingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BiddingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $farmer;
    protected User $buyer1;
    protected User $buyer2;
    protected Listing $listing;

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
            'name_en' => 'Carrot',
            'name_si' => 'කැරට්',
            'name_ta' => 'கரட்',
            'category' => 'vegetables',
            'is_active' => true,
        ]);

        $this->farmer = User::create([
            'name' => 'Somadasa Farmer',
            'phone' => '+94771112233',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'shop_slug' => 'somadasa-farms',
            'password' => 'Password123!',
        ]);
        $this->farmer->role = User::ROLE_FARMER;
        $this->farmer->save();

        $this->buyer1 = User::create([
            'name' => 'Nimal Trader',
            'phone' => '+94772223344',
            'district' => 'Colombo',
            'city' => 'Pettah',
            'password' => 'Password123!',
        ]);
        $this->buyer1->role = User::ROLE_BUYER;
        $this->buyer1->points_balance = 10;
        $this->buyer1->save();

        PointTransaction::create([
            'user_id' => $this->buyer1->id,
            'type' => PointTransaction::TYPE_PURCHASE,
            'points_delta' => 10,
            'balance_before' => 0,
            'balance_after' => 10,
            'reason' => 'Initial test points',
            'created_at' => now(),
        ]);

        $this->buyer2 = User::create([
            'name' => 'Kamal Supermarket',
            'phone' => '+94773334455',
            'district' => 'Gampaha',
            'city' => 'Negombo',
            'password' => 'Password123!',
        ]);
        $this->buyer2->role = User::ROLE_BUYER;
        $this->buyer2->points_balance = 10;
        $this->buyer2->save();

        PointTransaction::create([
            'user_id' => $this->buyer2->id,
            'type' => PointTransaction::TYPE_PURCHASE,
            'points_delta' => 10,
            'balance_before' => 0,
            'balance_after' => 10,
            'reason' => 'Initial test points',
            'created_at' => now(),
        ]);

        $this->listing = Listing::create([
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'කැරට්',
            'district' => 'Nuwara Eliya',
            'city' => 'Kandapola',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 1000,
            'available_quantity_kg' => 1000,
            'min_order_kg' => 100,
            'quality_grade' => 'A',
            'status' => 'open',
            'bids_count' => 0,
        ]);
    }

    public function test_buyer_can_place_bid_and_point_is_deducted(): void
    {
        $this->actingAs($this->buyer1);

        $response = $this->post(route('bids.store', $this->listing), [
            'bid_amount_per_kg' => 250.00,
            'requested_quantity_kg' => 300,
        ]);

        $response->assertRedirect(route('listings.show', $this->listing));

        $this->assertDatabaseHas('bids', [
            'listing_id' => $this->listing->id,
            'buyer_id' => $this->buyer1->id,
            'bid_amount_per_kg' => 250.00,
            'requested_quantity_kg' => 300,
            'status' => Bid::STATUS_ACTIVE,
        ]);

        $this->buyer1->refresh();
        $this->assertEquals(9, $this->buyer1->points_balance);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->buyer1->id,
            'type' => PointTransaction::TYPE_BID,
            'points_delta' => -1,
            'balance_after' => 9,
        ]);

        $this->listing->refresh();
        $this->assertEquals(1, $this->listing->bids_count);
    }

    public function test_buyer_cannot_bid_without_sufficient_points(): void
    {
        $brokeBuyer = User::create([
            'name' => 'Broke Buyer',
            'phone' => '+94774445566',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $brokeBuyer->points_balance = 0;
        $brokeBuyer->save();

        $this->actingAs($brokeBuyer);

        $response = $this->post(route('bids.store', $this->listing), [
            'bid_amount_per_kg' => 200.00,
            'requested_quantity_kg' => 100,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('bids', [
            'buyer_id' => $brokeBuyer->id,
        ]);
    }

    public function test_farmer_cannot_bid_on_own_listing(): void
    {
        $this->actingAs($this->farmer);

        $response = $this->post(route('bids.store', $this->listing), [
            'bid_amount_per_kg' => 300.00,
            'requested_quantity_kg' => 100,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('bids', [
            'buyer_id' => $this->farmer->id,
        ]);
    }

    public function test_semi_blind_leaderboard_masks_prices_for_public_and_competitors(): void
    {
        $biddingService = app(BiddingService::class);

        // Buyer 1 bids Rs. 200
        $biddingService->placeOrUpdateBid($this->listing, $this->buyer1, [
            'bid_amount_per_kg' => 200.00,
            'requested_quantity_kg' => 300,
        ], '127.0.0.1', 'TestAgent');

        // Buyer 2 bids Rs. 250 (Rank #1)
        $biddingService->placeOrUpdateBid($this->listing, $this->buyer2, [
            'bid_amount_per_kg' => 250.00,
            'requested_quantity_kg' => 400,
        ], '127.0.0.1', 'TestAgent');

        // 1. Public / Guest view
        $publicBoard = $biddingService->buildLeaderboard($this->listing, null);
        $this->assertCount(2, $publicBoard);
        $this->assertEquals(1, $publicBoard[0]['rank']);
        $this->assertEquals('රු. *** 🔒', $publicBoard[0]['bid_amount_display']);
        $this->assertNull($publicBoard[0]['bid_amount_per_kg']);
        $this->assertNull($publicBoard[0]['phone']);
        $this->assertFalse($publicBoard[0]['can_accept']);

        // 2. Buyer 1 view (Competitor)
        $buyer1Board = $biddingService->buildLeaderboard($this->listing, $this->buyer1);
        // Rank #1 (Buyer 2) is competitor -> Masked!
        $this->assertEquals('රු. *** 🔒', $buyer1Board[0]['bid_amount_display']);
        $this->assertNull($buyer1Board[0]['bid_amount_per_kg']);
        $this->assertFalse($buyer1Board[0]['is_self']);

        // Rank #2 (Buyer 1 self) -> Visible to self!
        $this->assertEquals(2, $buyer1Board[1]['rank']);
        $this->assertTrue($buyer1Board[1]['is_self']);
        $this->assertEquals('රු. 200.00', $buyer1Board[1]['bid_amount_display']);
        $this->assertEquals(200.00, $buyer1Board[1]['bid_amount_per_kg']);

        // 3. Farmer view (Owner)
        $farmerBoard = $biddingService->buildLeaderboard($this->listing, $this->farmer);
        $this->assertEquals(250.00, $farmerBoard[0]['bid_amount_per_kg']);
        $this->assertEquals('රු. 250.00', $farmerBoard[0]['bid_amount_display']);
        $this->assertEquals($this->buyer2->phone, $farmerBoard[0]['phone']);
        $this->assertTrue($farmerBoard[0]['can_accept']);
    }

    public function test_higher_bid_outbids_previous_top_bidder_and_triggers_notification(): void
    {
        Notification::fake();
        $biddingService = app(BiddingService::class);

        // Buyer 1 bids Rs. 200 (becomes #1)
        $biddingService->placeOrUpdateBid($this->listing, $this->buyer1, [
            'bid_amount_per_kg' => 200.00,
            'requested_quantity_kg' => 200,
        ], '127.0.0.1', 'TestAgent');

        Notification::assertNotSentTo($this->buyer1, OutbidNotification::class);
        Notification::assertSentTo($this->farmer, \App\Notifications\NewOfferReceivedNotification::class);

        // Buyer 2 bids Rs. 250 (outbids Buyer 1 and takes #1)
        $biddingService->placeOrUpdateBid($this->listing, $this->buyer2, [
            'bid_amount_per_kg' => 250.00,
            'requested_quantity_kg' => 200,
        ], '127.0.0.1', 'TestAgent');

        // Buyer 1 should receive OutbidNotification
        Notification::assertSentTo(
            $this->buyer1,
            OutbidNotification::class,
            function (OutbidNotification $notification) {
                return $notification->newRank === 2
                    && $notification->listing->id === $this->listing->id;
            }
        );
    }

    public function test_farmer_can_accept_bid_for_partial_lot(): void
    {
        Notification::fake();
        $biddingService = app(BiddingService::class);

        $bid = $biddingService->placeOrUpdateBid($this->listing, $this->buyer1, [
            'bid_amount_per_kg' => 220.00,
            'requested_quantity_kg' => 400,
        ], '127.0.0.1', 'TestAgent');

        $acceptedBid = $biddingService->acceptBid($this->listing, $bid, $this->farmer, '127.0.0.1', 'TestAgent');

        $this->assertEquals(Bid::STATUS_WON, $acceptedBid->status);
        $this->assertNotNull($acceptedBid->accepted_at);

        $this->listing->refresh();
        $this->assertEquals(600, (float) $this->listing->available_quantity_kg); // 1000 - 400
        $this->assertEquals('open', $this->listing->status);

        Notification::assertSentTo(
            $this->buyer1,
            BidAcceptedWinnerNotification::class,
            function (BidAcceptedWinnerNotification $notification) {
                return $notification->farmer->phone === $this->farmer->phone
                    && (float) $notification->bid->bid_amount_per_kg === 220.00;
            }
        );
    }

    public function test_accepting_bid_that_exhausts_stock_completes_listing_and_notifies_losers(): void
    {
        Notification::fake();
        $biddingService = app(BiddingService::class);

        // Buyer 1 bids for entire 1000 kg at Rs. 250
        $bid1 = $biddingService->placeOrUpdateBid($this->listing, $this->buyer1, [
            'bid_amount_per_kg' => 250.00,
            'requested_quantity_kg' => 1000,
        ], '127.0.0.1', 'TestAgent');

        // Buyer 2 bids for 500 kg at Rs. 200
        $bid2 = $biddingService->placeOrUpdateBid($this->listing, $this->buyer2, [
            'bid_amount_per_kg' => 200.00,
            'requested_quantity_kg' => 500,
        ], '127.0.0.1', 'TestAgent');

        // Farmer accepts Bid 1 (exhausts all 1000 kg)
        $biddingService->acceptBid($this->listing, $bid1, $this->farmer, '127.0.0.1', 'TestAgent');

        $this->listing->refresh();
        $this->assertEquals(0, (float) $this->listing->available_quantity_kg);
        $this->assertEquals('completed', $this->listing->status);

        $bid1->refresh();
        $this->assertEquals(Bid::STATUS_WON, $bid1->status);

        $bid2->refresh();
        $this->assertEquals(Bid::STATUS_LOST, $bid2->status);

        // Winner receives BidAcceptedWinnerNotification
        Notification::assertSentTo($this->buyer1, BidAcceptedWinnerNotification::class);

        // Losing bidder receives ListingSoldToHigherBidNotification WITHOUT winning price
        Notification::assertSentTo(
            $this->buyer2,
            ListingSoldToHigherBidNotification::class,
            function (ListingSoldToHigherBidNotification $notification) {
                $payload = $notification->toArray($this->buyer2);
                $this->assertArrayNotHasKey('winning_price', $payload);
                $this->assertArrayNotHasKey('winner_phone', $payload);
                return true;
            }
        );
    }

    public function test_farmer_can_close_listing_early(): void
    {
        Notification::fake();
        $biddingService = app(BiddingService::class);

        $bid = $biddingService->placeOrUpdateBid($this->listing, $this->buyer1, [
            'bid_amount_per_kg' => 200.00,
            'requested_quantity_kg' => 300,
        ], '127.0.0.1', 'TestAgent');

        $biddingService->closeListing($this->listing, $this->farmer, '127.0.0.1', 'TestAgent');

        $this->listing->refresh();
        $this->assertEquals('completed', $this->listing->status);

        $bid->refresh();
        $this->assertEquals(Bid::STATUS_LOST, $bid->status);

        Notification::assertSentTo($this->buyer1, ListingSoldToHigherBidNotification::class);
    }

    public function test_farmer_reports_and_rejects_buyer_restoring_stock(): void
    {
        $biddingService = app(BiddingService::class);

        $bid = $biddingService->placeOrUpdateBid($this->listing, $this->buyer1, [
            'bid_amount_per_kg' => 250.00,
            'requested_quantity_kg' => 1000,
        ], '127.0.0.1', 'TestAgent');

        // Accept and exhaust
        $biddingService->acceptBid($this->listing, $bid, $this->farmer, '127.0.0.1', 'TestAgent');

        $this->listing->refresh();
        $this->assertEquals(0, (float) $this->listing->available_quantity_kg);
        $this->assertEquals('completed', $this->listing->status);

        // Buyer fails to contact / pay -> Farmer reports and rejects
        $report = $biddingService->reportAndRejectBuyer(
            $this->listing,
            $bid,
            $this->farmer,
            'unreachable',
            'Buyer phone switched off, did not collect harvest.',
            '127.0.0.1',
            'TestAgent'
        );

        $this->assertInstanceOf(Report::class, $report);
        $this->assertEquals('unreachable', $report->reason);

        // Bid marked rejected
        $bid->refresh();
        $this->assertEquals(Bid::STATUS_REJECTED_FAKE, $bid->status);

        // Stock restored to 1000 kg and listing re-opened
        $this->listing->refresh();
        $this->assertEquals(1000, (float) $this->listing->available_quantity_kg);
        $this->assertEquals('open', $this->listing->status);

        // Buyer receives 1 strike
        $this->buyer1->refresh();
        $this->assertEquals(1, $this->buyer1->complaint_strikes);
        $this->assertFalse((bool) $this->buyer1->is_banned);
    }

    public function test_buyer_accumulating_three_strikes_is_automatically_banned(): void
    {
        $biddingService = app(BiddingService::class);

        // Start buyer with 2 strikes
        $this->buyer1->complaint_strikes = 2;
        $this->buyer1->save();

        $bid = $biddingService->placeOrUpdateBid($this->listing, $this->buyer1, [
            'bid_amount_per_kg' => 200.00,
            'requested_quantity_kg' => 100,
        ], '127.0.0.1', 'TestAgent');

        // Report 3rd strike
        $biddingService->reportAndRejectBuyer(
            $this->listing,
            $bid,
            $this->farmer,
            'fake_bid',
            'Refused to settle agreed amount',
            '127.0.0.1',
            'TestAgent'
        );

        $this->buyer1->refresh();
        $this->assertEquals(3, $this->buyer1->complaint_strikes);
        $this->assertTrue((bool) $this->buyer1->is_banned);
        $this->assertNotNull($this->buyer1->banned_at);

        // Identifier banned in banned_identifiers
        $this->assertTrue(BannedIdentifier::isBanned($this->buyer1->phone));
    }
}
