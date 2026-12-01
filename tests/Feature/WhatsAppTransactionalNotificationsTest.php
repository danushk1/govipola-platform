<?php

namespace Tests\Feature;

use App\Models\Bid;
use App\Models\Crop;
use App\Models\Listing;
use App\Models\PointPack;
use App\Models\PointPurchase;
use App\Models\User;
use App\Services\BiddingService;
use App\Services\PointsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WhatsAppTransactionalNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function enableMockedWaGateway(): void
    {
        config(['services.whatsapp.driver' => 'wa_gateway']);
        config(['services.wa_gateway.base_url' => 'http://127.0.0.1:3000']);

        Http::fake([
            'http://127.0.0.1:3000/send' => Http::response(['success' => true], 200),
        ]);
    }

    public function test_bid_placed_approve_and_other_bidders_thank_you_send_whatsapp_messages(): void
    {
        $this->enableMockedWaGateway();

        $crop = Crop::firstOrCreate(
            ['slug' => 'tomato-wa-test'],
            ['name_en' => 'Tomato', 'name_si' => 'තක්කාලි', 'name_ta' => 'தக்காளி', 'is_active' => true]
        );

        $farmer = User::create([
            'name' => 'Farmer Ruwan',
            'phone' => '+94771001001',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'Password123!',
        ]);
        $farmer->role = User::ROLE_FARMER;
        $farmer->save();

        $buyerWinner = User::create([
            'name' => 'Buyer Saman',
            'phone' => '+94772002002',
            'district' => 'Colombo',
            'city' => 'Pettah',
            'password' => 'Password123!',
        ]);
        $buyerWinner->points_balance = 20;
        $buyerWinner->save();

        $buyerOther = User::create([
            'name' => 'Buyer Kasun',
            'phone' => '+94773003003',
            'district' => 'Gampaha',
            'city' => 'Negombo',
            'password' => 'Password123!',
        ]);
        $buyerOther->points_balance = 20;
        $buyerOther->save();

        $listing = Listing::create([
            'farmer_id' => $farmer->id,
            'crop_id' => $crop->id,
            'crop_name' => 'Tomato',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'min_order_kg' => 500,
            'quality_grade' => 'A',
            'status' => 'open',
            'ends_at' => now()->addDays(2),
        ]);

        $biddingService = app(BiddingService::class);

        // 1. Place two bids -> Farmer receives WhatsApp notifications
        $bidOther = $biddingService->placeOrUpdateBid($listing, $buyerOther, [
            'bid_amount_per_kg' => 180.00,
            'requested_quantity_kg' => 500,
        ], '127.0.0.1', 'PHPUnit');

        $bidWinner = $biddingService->placeOrUpdateBid($listing, $buyerWinner, [
            'bid_amount_per_kg' => 240.00,
            'requested_quantity_kg' => 500,
        ], '127.0.0.1', 'PHPUnit');

        // 2. Farmer approves Winner's bid -> Winner gets approval WhatsApp + Kasun gets Thank-You WhatsApp
        $biddingService->acceptBid($listing->fresh(), $bidWinner, $farmer, '127.0.0.1', 'PHPUnit');

        // Verify all 4 dispatched WhatsApp calls hit /send
        Http::assertSent(function ($request) {
            $data = json_decode($request->body(), true);
            return $request->url() === 'http://127.0.0.1:3000/send'
                && ($data['phone'] ?? '') === '+94771001001'
                && str_contains($data['message'] ?? '', 'නව මිල යෝජනාවක්')
                && str_contains($data['message'] ?? '', '240.00');
        });

        Http::assertSent(function ($request) {
            $data = json_decode($request->body(), true);
            return $request->url() === 'http://127.0.0.1:3000/send'
                && ($data['phone'] ?? '') === '+94772002002'
                && str_contains($data['message'] ?? '', 'අනුමත')
                && str_contains($data['message'] ?? '', '+94771001001');
        });

        Http::assertSent(function ($request) {
            $data = json_decode($request->body(), true);
            return $request->url() === 'http://127.0.0.1:3000/send'
                && ($data['phone'] ?? '') === '+94773003003'
                && str_contains($data['message'] ?? '', 'ස්තූතියි')
                // Confidentiality: NEVER leak winning price 240.00 or Buyer Saman to other bidder
                && ! str_contains($data['message'] ?? '', '240.00')
                && ! str_contains($data['message'] ?? '', 'Buyer Saman');
        });
    }

    public function test_bank_slip_upload_and_approval_send_whatsapp_notifications(): void
    {
        $this->enableMockedWaGateway();
        Storage::fake('public');

        $buyer = User::create([
            'name' => 'Bank Slip User',
            'phone' => '+94774004004',
            'district' => 'Kandy',
            'city' => 'Kandy',
            'password' => 'Password123!',
        ]);

        $admin = User::create([
            'name' => 'Finance Admin',
            'phone' => '+94775005005',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();

        $pack = PointPack::first() ?? PointPack::create([
            'name' => 'Starter Pack',
            'points' => 15,
            'price_rs' => 150.00,
            'is_active' => true,
            'sort' => 1,
        ]);
        $fakeSlip = UploadedFile::fake()->image('slip_receipt.jpg');

        $this->actingAs($buyer);
        $this->post(route('points.upload-slip'), [
            'pack_id' => $pack->id,
            'idempotency_key' => 'wa_slip_test_001',
            'slip_file' => $fakeSlip,
        ])->assertRedirect(route('points.index'));

        $purchase = PointPurchase::where('user_id', $buyer->id)->firstOrFail();

        // Approve bank slip via PointsService (shared by both Filament & Finance controller)
        app(PointsService::class)->approveBankSlipPurchase($purchase->id, $admin, 'Verified deposit');

        // 1. WhatsApp sent when bank slip was uploaded
        Http::assertSent(function ($request) use ($pack) {
            $data = json_decode($request->body(), true);
            return $request->url() === 'http://127.0.0.1:3000/send'
                && ($data['phone'] ?? '') === '+94774004004'
                && str_contains($data['message'] ?? '', 'බැංකු තැන්පතු පත්‍රිකාව ලැබී ඇත')
                && str_contains($data['message'] ?? '', (string) $pack->points);
        });

        // 2. WhatsApp sent when bank slip was approved and points credited
        Http::assertSent(function ($request) use ($pack) {
            $data = json_decode($request->body(), true);
            return $request->url() === 'http://127.0.0.1:3000/send'
                && ($data['phone'] ?? '') === '+94774004004'
                && str_contains($data['message'] ?? '', 'අනුමත කරන ලදී')
                && str_contains($data['message'] ?? '', "+{$pack->points} Points");
        });
    }

    public function test_otp_dispatch_sends_code_via_whatsapp_gateway(): void
    {
        $this->enableMockedWaGateway();

        $response = $this->postJson(route('otp.send'), [
            'phone' => '0714739658',
            'purpose' => 'registration',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'channel' => 'whatsapp',
        ]);

        Http::assertSent(function ($request) {
            $data = json_decode($request->body(), true);
            return $request->url() === 'http://127.0.0.1:3000/send'
                && ($data['phone'] ?? '') === '+94714739658'
                && str_contains($data['message'] ?? '', 'OTP')
                && preg_match('/\*\d{6}\*/', $data['message'] ?? '') === 1;
        });
    }
}
