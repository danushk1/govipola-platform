<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\NewOfferReceivedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GuestOfferSecurityAndFarmerNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createOpenListing(): array
    {
        $crop = Crop::firstOrCreate(
            ['slug' => 'carrot-guest-test'],
            ['name_en' => 'Carrot', 'name_si' => 'කැරට්', 'name_ta' => 'கேரட்', 'is_active' => true]
        );

        $farmer = User::create([
            'name' => 'Farmer Priyantha',
            'phone' => '+94771112233',
            'district' => 'Matale',
            'city' => 'Galewela',
            'password' => Hash::make('FarmerPass123!'),
        ]);
        $farmer->role = User::ROLE_FARMER;
        $farmer->save();

        $listing = Listing::create([
            'farmer_id' => $farmer->id,
            'crop_id' => $crop->id,
            'crop_name' => 'Carrot',
            'district' => 'Matale',
            'city' => 'Galewela',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'min_order_kg' => 500,
            'quality_grade' => 'A',
            'status' => 'open',
            'ends_at' => now()->addDays(2),
        ]);

        return [$farmer, $listing];
    }

    public function test_guest_offer_blocks_already_registered_phone_and_requires_password(): void
    {
        [, $listing] = $this->createOpenListing();

        $existing = User::create([
            'name' => 'Existing Buyer',
            'phone' => '+94712223344',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => Hash::make('ExistingPass123!'),
        ]);
        $existing->role = User::ROLE_BUYER;
        $existing->save();

        // 1. Existing phone number must be rejected (never silently logged in)
        $dupResponse = $this->post(route('bids.store', $listing), [
            'name' => 'Imposter',
            'phone' => '0712223344',
            'nic' => '199612345678',
            'password' => 'NewPass123!',
            'city' => 'Kandy',
            'district' => 'Kandy',
            'bid_amount_per_kg' => 200,
            'requested_quantity_kg' => 500,
        ]);

        $dupResponse->assertSessionHasErrors('phone');
        $this->assertGuest();

        // 2. Missing password must be rejected
        $noPassResponse = $this->post(route('bids.store', $listing), [
            'name' => 'Brand New Buyer',
            'phone' => '0719991122',
            'nic' => '199712345678',
            'city' => 'Kandy',
            'district' => 'Kandy',
            'bid_amount_per_kg' => 200,
            'requested_quantity_kg' => 500,
        ]);

        $noPassResponse->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_new_guest_offer_saves_password_and_notifies_farmer_in_app_and_whatsapp(): void
    {
        config(['services.whatsapp.driver' => 'wa_gateway']);
        config(['services.wa_gateway.base_url' => 'http://127.0.0.1:3000']);
        Http::fake([
            'http://127.0.0.1:3000/send' => Http::response(['success' => true], 200),
        ]);

        [$farmer, $listing] = $this->createOpenListing();

        $response = $this->post(route('bids.store', $listing), [
            'name' => 'Kamal Perera',
            'phone' => '0718889900',
            'nic' => '199812345678',
            'password' => 'KamalPass123!',
            'city' => 'Kandy',
            'district' => 'Kandy',
            'bid_amount_per_kg' => 220,
            'requested_quantity_kg' => 500,
        ]);

        $response->assertRedirect(route('listings.show', $listing));

        // New buyer saved with their chosen password so they can log in later
        $newBuyer = User::where('phone', '+94718889900')->firstOrFail();
        $this->assertTrue(Hash::check('KamalPass123!', $newBuyer->password));

        // Farmer received in-app database notification
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $farmer->id,
            'type' => NewOfferReceivedNotification::class,
        ]);

        // Farmer received WhatsApp message
        Http::assertSent(function ($request) use ($farmer) {
            $data = json_decode($request->body(), true);

            return $request->url() === 'http://127.0.0.1:3000/send'
                && ($data['phone'] ?? null) === $farmer->phone
                && str_contains($data['message'] ?? '', 'නව මිල යෝජනාවක්');
        });
    }
}
