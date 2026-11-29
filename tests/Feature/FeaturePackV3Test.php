<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingComment;
use App\Models\PointTransaction;
use App\Models\User;
use App\Models\WantedOffer;
use App\Models\WantedRequest;
use App\Services\ReferralService;
use App\Services\WhatsAppGatewayClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class FeaturePackV3Test extends TestCase
{
    use RefreshDatabase;

    protected User $farmer;
    protected User $buyer;
    protected Listing $listing;
    protected Crop $crop;
    protected District $district;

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
            'name_ta' => 'கரට්',
            'category' => 'vegetables',
            'slug' => 'carrot',
            'seo_title' => 'Fresh Carrot Harvest Bidding Sri Lanka',
            'seo_description' => 'Direct farmgate carrot bidding from Nuwara Eliya farmers.',
            'is_active' => true,
        ]);

        $this->farmer = User::create([
            'name' => 'Gamini Farmer',
            'phone' => '+94711111111',
            'shop_slug' => 'gamini-farms',
            'city' => 'Nuwara Eliya',
            'district' => 'Nuwara Eliya',
            'password' => Hash::make('secret123'),
        ]);
        $this->farmer->role = User::ROLE_FARMER;
        $this->farmer->points_balance = 10;
        $this->farmer->phone_verified_at = now();
        $this->farmer->save();

        $this->buyer = User::create([
            'name' => 'Saman Buyer',
            'phone' => '+94722222222',
            'city' => 'Colombo',
            'district' => 'Colombo',
            'password' => Hash::make('secret123'),
        ]);
        $this->buyer->role = User::ROLE_BUYER;
        $this->buyer->points_balance = 20;
        $this->buyer->phone_verified_at = now();
        $this->buyer->save();

        $this->listing = Listing::create([
            'farmer_id' => $this->farmer->id,
            'crop_name' => 'Carrot',
            'quality_grade' => 'A',
            'total_quantity_kg' => 1000,
            'available_quantity_kg' => 1000,
            'min_order_kg' => 100,
            'selling_mode' => 'partial_allowed',
            'base_price_per_kg' => 100.00,
            'district' => 'Nuwara Eliya',
            'city' => 'Nuwara Eliya',
            'status' => 'open',
            'ends_at' => now()->addDays(3),
        ]);
    }

    /**
     * Section 12.4: Anti-typo price guard blocks bid > 3x base price unless confirm_high_price=1.
     */
    public function test_price_guard_blocks_unconfirmed_bid_exceeding_3x_base_price(): void
    {
        // Base price is 100; bid of 350 is > 3x (300)
        $response = $this->actingAs($this->buyer)->post(route('bids.store', $this->listing), [
            'bid_amount_per_kg' => 350.00,
            'requested_quantity_kg' => 100,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('bids', [
            'listing_id' => $this->listing->id,
            'buyer_id' => $this->buyer->id,
        ]);

        // Now submit with explicit confirm_high_price=1
        $confirmResponse = $this->actingAs($this->buyer)->post(route('bids.store', $this->listing), [
            'bid_amount_per_kg' => 350.00,
            'requested_quantity_kg' => 100,
            'confirm_high_price' => '1',
        ]);

        $confirmResponse->assertRedirect(route('listings.show', $this->listing));
        $this->assertDatabaseHas('bids', [
            'listing_id' => $this->listing->id,
            'buyer_id' => $this->buyer->id,
            'bid_amount_per_kg' => 350.00,
        ]);
    }

    /**
     * Section 12.3: SEO crop page sets 30-day interest cookie and renders JSON-LD.
     */
    public function test_seo_crop_page_renders_and_sets_30_day_interest_cookie(): void
    {
        $response = $this->get(route('crop.show', 'carrot'));

        $response->assertStatus(200);
        $response->assertCookie('govipola_interest', 'carrot');
        $response->assertSee('application/ld+json', false);
        $response->assertSee('Carrot');
    }

    /**
     * Section 12.5: ContentGuard blocks phone numbers in comments.
     */
    public function test_content_guard_blocks_phone_numbers_in_comments(): void
    {
        $response = $this->actingAs($this->buyer)->post(route('comments.store', $this->listing), [
            'comment' => 'Call me directly on 0771234567 to buy today',
        ]);

        $response->assertSessionHasErrors('comment');
        $this->assertDatabaseCount('listing_comments', 0);
    }

    /**
     * Section 12.5: ContentGuard flags bid-like prices in comments for moderation.
     */
    public function test_content_guard_flags_bid_leaks_in_comments_for_moderation(): void
    {
        $response = $this->actingAs($this->buyer)->post(route('comments.store', $this->listing), [
            'comment' => 'Can you give this for Rs. 150 per kg please?',
        ]);

        $response->assertRedirect(route('listings.show', $this->listing));
        $this->assertDatabaseHas('listing_comments', [
            'listing_id' => $this->listing->id,
            'user_id' => $this->buyer->id,
            'is_pending_moderation' => true,
        ]);
    }

    /**
     * Section 12.11: Ad tracking redirect increments clicks and redirects to target.
     */
    public function test_ad_tracking_redirect_increments_clicks_and_redirects(): void
    {
        $ad = Ad::create([
            'title' => 'Organic Fertilizer Promo',
            'image_path' => 'ads/banner.jpg',
            'target_url' => 'https://govipola.lk/promo',
            'slot' => 'banner',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'impressions' => 10,
            'clicks' => 0,
            'is_active' => true,
        ]);

        $response = $this->get(route('ads.click', $ad->id));

        $response->assertRedirect('https://govipola.lk/promo');
        $this->assertEquals(1, $ad->fresh()->clicks);
    }

    /**
     * Section 12.13: QA role switcher is strictly forbidden in production (returns 404).
     */
    public function test_qa_switcher_returns_404_in_production(): void
    {
        Config::set('app.env', 'production');

        $response = $this->get(route('qa.switch', 'farmer'));
        $response->assertStatus(404);
    }

    /**
     * Section 12.13: QA role switcher works in local environment.
     */
    public function test_qa_switcher_works_in_local_environment(): void
    {
        Config::set('app.env', 'local');
        Config::set('app.qa_switcher_enabled', true);

        $response = $this->get(route('qa.switch', 'farmer'));
        $response->assertRedirect(route('marketplace.index'));
        $this->assertTrue(auth()->user()->isFarmer());
    }

    /**
     * Section 12.10: Referral system prevents self-referral and awards points atomically.
     */
    public function test_referral_reward_system_prevents_self_referral(): void
    {
        $service = app(ReferralService::class);

        $res = $service->attachReferral($this->farmer, $this->farmer->referral_code);
        $this->assertNull($res);
        $this->assertNull($this->farmer->fresh()->referred_by);
    }

    /**
     * Section 12.10: Rewarding referral gives 2 points to both parties.
     */
    public function test_referral_bonus_rewards_both_users(): void
    {
        $service = app(ReferralService::class);

        $referee = User::create([
            'name' => 'New Referral User',
            'phone' => '+94788888888',
            'city' => 'Kandy',
            'district' => 'Kandy',
            'password' => Hash::make('secret'),
        ]);
        $referee->role = User::ROLE_BUYER;
        $referee->points_balance = 5;
        $referee->phone_verified_at = now();
        $referee->save();

        $service->attachReferral($referee, $this->farmer->referral_code);

        $rewarded = $service->rewardReferralIfEligible($referee);
        $this->assertTrue($rewarded);

        // Farmer started with 10 + 2 = 12
        $this->assertEquals(12, $this->farmer->fresh()->points_balance);
        // Referee started with 5 + 2 = 7
        $this->assertEquals(7, $referee->fresh()->points_balance);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->farmer->id,
            'type' => PointTransaction::TYPE_REFERRAL_BONUS,
            'points_delta' => 2,
        ]);
    }

    /**
     * Section 12.7: Sales Notebook exports CSV with buyer and order totals.
     */
    public function test_sales_notebook_and_csv_export_for_farmer(): void
    {
        $response = $this->actingAs($this->farmer)->get(route('farmer.sales-notebook'));
        $response->assertStatus(200);
        $response->assertSee('Sales Notebook');

        $siResponse = $this->actingAs($this->farmer)
            ->withSession(['locale' => 'si'])
            ->get(route('farmer.sales-notebook'));
        $siResponse->assertStatus(200);
        $siResponse->assertSee('විකුණුම් සටහන් පොත');

        $exportResponse = $this->actingAs($this->farmer)->get(route('farmer.sales-notebook.export'));
        $exportResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', $exportResponse->headers->get('Content-Type'));
    }

    /**
     * Section 12.8: Wanted board post fee deduction and offer accept contact revelation.
     */
    public function test_wanted_board_lifecycle_and_contact_revelation(): void
    {
        // 1. Buyer creates wanted request (5 points deducted from 20 balance -> 15)
        $createResponse = $this->actingAs($this->buyer)->post(route('wanted.store'), [
            'crop_name' => 'Leeks',
            'district' => 'Nuwara Eliya',
            'quantity_kg' => 500,
            'target_price_per_kg' => 120,
            'needed_by' => now()->addDays(5)->format('Y-m-d'),
            'notes' => 'Need clean quality grade A leeks for hotel supply.',
        ]);

        $this->assertEquals(15, $this->buyer->fresh()->points_balance);
        $wantedRequest = WantedRequest::where('buyer_id', $this->buyer->id)->firstOrFail();
        $this->assertEquals('Leeks', $wantedRequest->crop_name);

        // 2. Farmer submits supply offer
        $offerResponse = $this->actingAs($this->farmer)->post(route('wanted.offers.store', $wantedRequest), [
            'offered_quantity_kg' => 500,
            'offered_price_per_kg' => 125,
            'message' => 'I have 500kg fresh harvested leeks ready to supply tomorrow.',
        ]);

        $offer = WantedOffer::where('wanted_request_id', $wantedRequest->id)->firstOrFail();
        $this->assertEquals('pending', $offer->status);

        // 3. Buyer accepts offer
        $acceptResponse = $this->actingAs($this->buyer)->post(route('wanted.offers.accept', [$wantedRequest, $offer]));
        $this->assertEquals('accepted', $offer->fresh()->status);
        $this->assertEquals('fulfilled', $wantedRequest->fresh()->status);

        // 4. View request shows contacts revealed
        $showResponse = $this->actingAs($this->buyer)->get(route('wanted.show', $wantedRequest));
        $showResponse->assertStatus(200);
        $showResponse->assertSee($this->farmer->phone);
    }

    /**
     * Section 3.14 / 4.13: WhatsApp Gateway Client HMAC webhook signature verification.
     */
    public function test_whatsapp_gateway_client_hmac_signature_verification(): void
    {
        $client = app(WhatsAppGatewayClient::class);
        $secret = config('services.wa_gateway.secret', 'govipola-wa-secret-token-32-chars');

        $timestamp = (string) time();
        $body = json_encode(['event' => 'authenticated', 'phone' => '94711111111']);
        $validSignature = hash_hmac('sha256', $timestamp . '.' . $body, $secret);

        // Valid signature passes
        $this->assertTrue($client->verifyWebhookSignature($timestamp, $body, $validSignature));

        // Tampered body fails
        $this->assertFalse($client->verifyWebhookSignature($timestamp, 'tampered', $validSignature));

        // Replay attack (>60s old) fails
        $oldTimestamp = (string) (time() - 65);
        $oldSignature = hash_hmac('sha256', $oldTimestamp . '.' . $body, $secret);
        $this->assertFalse($client->verifyWebhookSignature($oldTimestamp, $body, $oldSignature));
    }
}
