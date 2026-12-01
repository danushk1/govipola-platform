<?php

namespace Tests\Feature;

use App\Models\PointTransaction;
use App\Models\User;
use App\Services\OtpService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmerRegistrationTrialPointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_registration_grants_free_trial_points_and_ledger_entry(): void
    {
        $expectedPoints = app(SettingsService::class)->getFreeTrialPoints();
        $otpResult = app(OtpService::class)->sendOtp('0712512899', '127.0.0.1', null, 'registration');

        $response = $this->post(route('register.submit'), [
            'role' => User::ROLE_FARMER,
            'name' => 'Test Verified Farmer',
            'phone' => '0712512899',
            'otp_code' => $otpResult['debug_code'],
            'nic' => '199512345678',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'shop_name' => 'Dambulla Fresh Farm',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'terms_consent' => '1',
        ]);

        $response->assertRedirect(route('farmer.dashboard'));

        $farmer = User::where('phone', '+94712512899')->firstOrFail();
        $this->assertSame(User::ROLE_FARMER, $farmer->role);
        $this->assertSame($expectedPoints, $farmer->points_balance);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $farmer->id,
            'type' => PointTransaction::TYPE_FREE_TRIAL,
            'points_delta' => $expectedPoints,
            'balance_before' => 0,
            'balance_after' => $expectedPoints,
            'reference_type' => 'user_registration',
            'reference_id' => $farmer->id,
        ]);
    }
}
