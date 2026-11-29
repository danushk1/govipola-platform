<?php

namespace Tests\Feature;

use App\Models\Bid;
use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\MarketPrice;
use App\Models\Rating;
use App\Models\SavedAlert;
use App\Models\User;
use App\Notifications\ListingMatchingAlertNotification;
use App\Services\ListingService;
use App\Services\Notify\NotificationGatewayManager;
use App\Services\QrCodeService;
use App\Services\RatingService;
use App\Services\SavedAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PlatformExtrasTest extends TestCase
{
    use RefreshDatabase;

    protected User $farmer;
    protected User $buyer;
    protected User $thirdParty;

    protected function setUp(): void
    {
        parent::setUp();

        District::create(['name_en' => 'Badulla', 'name_si' => 'බදුල්ල', 'name_ta' => 'பதுளை', 'province' => 'Uva']);
        District::create(['name_en' => 'Matale', 'name_si' => 'මාතලේ', 'name_ta' => 'மாத்தளை', 'province' => 'Central']);

        Crop::create(['name_si' => 'තක්කාලි', 'name_en' => 'Tomato', 'name_ta' => 'தக்காளி', 'category' => 'Vegetables']);
        Crop::create(['name_si' => 'කැරට්', 'name_en' => 'Carrot', 'name_ta' => 'கேரட்', 'category' => 'Vegetables']);

        $this->farmer = new User([
            'name' => 'සුනිල් ගොවි මහතා',
            'phone' => '+94711111111',
            'district' => 'Badulla',
            'city' => 'Welimada',
            'password' => 'secret123',
            'shop_name' => 'සුනිල් ගොවිපල',
            'shop_slug' => 'sunil-farm',
        ]);
        $this->farmer->role = User::ROLE_FARMER;
        $this->farmer->points_balance = 100;
        $this->farmer->save();

        $this->buyer = new User([
            'name' => 'කමල් ගැනුම්කරු',
            'phone' => '+94772222222',
            'district' => 'Colombo',
            'city' => 'Pettah',
            'password' => 'secret123',
        ]);
        $this->buyer->role = User::ROLE_BUYER;
        $this->buyer->points_balance = 50;
        $this->buyer->save();

        $this->thirdParty = new User([
            'name' => 'නිමල් වෙළෙන්දා',
            'phone' => '+94773333333',
            'district' => 'Kandy',
            'city' => 'Kandy',
            'password' => 'secret123',
        ]);
        $this->thirdParty->role = User::ROLE_BUYER;
        $this->thirdParty->points_balance = 10;
        $this->thirdParty->save();
    }

    public function test_rating_submission_lifecycle(): void
    {
        $listing = Listing::create([
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'තක්කාලි',
            'district' => 'Badulla',
            'city' => 'Welimada',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 1000,
            'available_quantity_kg' => 0,
            'min_order_kg' => 1000,
            'quality_grade' => 'A',
            'status' => 'completed',
        ]);

        $wonBid = Bid::create([
            'listing_id' => $listing->id,
            'buyer_id' => $this->buyer->id,
            'bid_amount_per_kg' => 180,
            'requested_quantity_kg' => 1000,
            'status' => Bid::STATUS_WON,
            'idempotency_key' => 'bid_rate_won_1',
        ]);

        $ratingService = app(RatingService::class);

        // Buyer rates farmer 5 stars
        $rating = $ratingService->submitRating(
            bid: $wonBid,
            rater: $this->buyer,
            score: 5,
            comment: 'නැවුම් උසස් තත්ත්වයේ තක්කාලි. ඉතා හොඳින් ඇසුරුම් කර තිබුණි.'
        );

        $this->assertDatabaseHas('ratings', [
            'id' => $rating->id,
            'bid_id' => $wonBid->id,
            'rater_id' => $this->buyer->id,
            'ratee_id' => $this->farmer->id,
            'score' => 5,
            'is_approved' => true,
        ]);

        $this->farmer->refresh();
        $this->assertEquals(5.0, $this->farmer->averageRating());
        $this->assertEquals(1, $this->farmer->ratingsCount());

        // Buyer cannot rate same bid twice
        $this->expectException(\InvalidArgumentException::class);
        $ratingService->submitRating(
            bid: $wonBid,
            rater: $this->buyer,
            score: 4
        );
    }

    public function test_third_party_cannot_rate_transaction(): void
    {
        $listing = Listing::create([
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'තක්කාලි',
            'district' => 'Badulla',
            'city' => 'Welimada',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 500,
            'available_quantity_kg' => 0,
            'min_order_kg' => 500,
            'quality_grade' => 'A',
            'status' => 'completed',
        ]);

        $wonBid = Bid::create([
            'listing_id' => $listing->id,
            'buyer_id' => $this->buyer->id,
            'bid_amount_per_kg' => 150,
            'requested_quantity_kg' => 500,
            'status' => Bid::STATUS_WON,
            'idempotency_key' => 'bid_rate_won_2',
        ]);

        $ratingService = app(RatingService::class);

        $this->expectException(\InvalidArgumentException::class);
        $ratingService->submitRating(
            bid: $wonBid,
            rater: $this->thirdParty,
            score: 3
        );
    }

    public function test_saved_alerts_creation_and_matching_notification(): void
    {
        Notification::fake();

        $alertService = app(SavedAlertService::class);

        // Buyer subscribes to alert for Carrot in Matale
        $alert = $alertService->createAlert(
            user: $this->buyer,
            cropName: 'කැරට්',
            district: 'Matale'
        );

        $this->assertDatabaseHas('saved_alerts', [
            'id' => $alert->id,
            'user_id' => $this->buyer->id,
            'crop_name' => 'කැරට්',
            'district' => 'Matale',
        ]);

        // Farmer posts new listing matching the alert
        $listingService = app(ListingService::class);
        $listing = $listingService->createListing($this->farmer, [
            'crop_name' => 'කැරට්',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 2000,
            'quality_grade' => 'A',
        ]);

        Notification::assertSentTo(
            $this->buyer,
            ListingMatchingAlertNotification::class,
            function (ListingMatchingAlertNotification $notification) use ($listing) {
                return $notification->listing->id === $listing->id;
            }
        );
    }

    public function test_public_market_prices_accessible(): void
    {
        MarketPrice::create([
            'crop_name' => 'තක්කාලි',
            'market_location' => 'Dambulla',
            'wholesale_price_min' => 140.00,
            'wholesale_price_max' => 165.00,
            'price_date' => now()->toDateString(),
        ]);

        $response = $this->get(route('market-prices.index'));
        $response->assertStatus(200);
        $response->assertSee('Tomato');
        $response->assertSee('Dambulla');

        $siResponse = $this->withSession(['locale' => 'si'])
            ->get(route('market-prices.index'));
        $siResponse->assertStatus(200);
        $siResponse->assertSee('තක්කාලි');

        // Test Guidance API
        $apiResponse = $this->get(route('market-prices.guidance', ['crop' => 'තක්කාලි']));
        $apiResponse->assertStatus(200);
        $apiResponse->assertJson([
            'found' => true,
            'crop_name' => 'තක්කාලි',
            'market_location' => 'Dambulla',
            'price_min' => 140.0,
            'price_max' => 165.0,
        ]);
    }

    public function test_shop_qr_code_generation(): void
    {
        $qrService = app(QrCodeService::class);

        $svg = $qrService->generateSvg('https://govipola.lk/shop/sunil-farm', 200);
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);

        $dataUri = $qrService->generateDataUri('https://govipola.lk/shop/sunil-farm', 200);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $dataUri);
    }

    public function test_sms_and_whatsapp_notify_gateway_drivers(): void
    {
        $notifyManager = app(NotificationGatewayManager::class);

        $smsSent = $notifyManager->sendSms('+94771234567', 'Test SMS Message');
        $this->assertTrue($smsSent);

        $waSent = $notifyManager->sendWhatsApp('+94771234567', 'Test WhatsApp Message');
        $this->assertTrue($waSent);
    }

    public function test_pwa_manifest_and_offline_assets_served(): void
    {
        $manifestResponse = $this->get('/manifest.webmanifest');
        $manifestResponse->assertStatus(200);
        $manifestResponse->assertSee('Govipola');
        $manifestResponse->assertSee('apple-touch-icon-180.png');

        $offlineResponse = $this->get('/offline.html');
        $offlineResponse->assertStatus(200);
        $offlineResponse->assertSee('offline');

        $this->assertFileExists(public_path('apple-touch-icon.png'));
        $this->assertFileExists(public_path('images/icons/apple-touch-icon-180.png'));
        $this->assertFileExists(public_path('images/icons/apple-touch-icon-167.png'));
        $this->assertFileExists(public_path('images/icons/apple-touch-icon-152.png'));

        $homeResponse = $this->get(route('marketplace.index'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('apple-mobile-web-app-capable', false);
        $homeResponse->assertSee('apple-touch-icon-180.png', false);
        $homeResponse->assertSee('Add to Home Screen', false);
    }

    public function test_farmer_verified_badge(): void
    {
        $this->assertFalse($this->farmer->isVerifiedFarmer());

        $this->farmer->is_verified = true;
        $this->farmer->save();

        $this->assertTrue($this->farmer->isVerifiedFarmer());
    }

    public function test_reverse_proxy_https_headers_generate_https_asset_urls_for_ngrok(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'demo-tunnel.ngrok-free.app',
            'Host' => 'demo-tunnel.ngrok-free.app',
        ])->get('/');

        $response->assertStatus(200);
        $response->assertSee('https://demo-tunnel.ngrok-free.app/build/assets/', false);
    }
}

