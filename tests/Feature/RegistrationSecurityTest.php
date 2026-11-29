<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_send_endpoint_never_leaks_debug_code_in_http_response_or_register_page(): void
    {
        config(['services.whatsapp.driver' => 'wa_gateway']);
        Http::fake([
            'http://127.0.0.1:3000/send' => Http::response(['success' => true], 200),
        ]);

        $response = $this->postJson(route('otp.send'), [
            'phone' => '0712512849',
            'purpose' => 'registration',
        ]);

        $response->assertStatus(200);
        $response->assertJsonMissingPath('debug_code');
        $this->assertStringNotContainsString('Debug Code', $response->getContent());

        // Register Blade page must not contain Debug Code UI logic and must lock fields behind otpVerified
        $page = $this->get(route('register'));
        $page->assertStatus(200);
        $page->assertDontSee('Debug Code:');
        $page->assertSee(':disabled="!otpVerified"', false);
        $page->assertSee('/otp/verify', false);
    }

    public function test_otp_verify_endpoint_validates_without_consuming_and_allows_subsequent_registration(): void
    {
        // Send OTP internally via OtpService (testing env preserves debug_code in service return only)
        $otpResult = app(OtpService::class)->sendOtp('0712512849', '127.0.0.1', null, 'registration');
        $plainCode = $otpResult['debug_code'];

        // 1. Wrong OTP returns 422 valid: false
        $wrong = $this->postJson(route('otp.verify'), [
            'phone' => '0712512849',
            'otp_code' => '000000',
            'purpose' => 'registration',
        ]);
        $wrong->assertStatus(422);
        $wrong->assertJson(['valid' => false]);

        // 2. Correct OTP returns 200 valid: true without consuming it before form submit
        $ok = $this->postJson(route('otp.verify'), [
            'phone' => '0712512849',
            'otp_code' => $plainCode,
            'purpose' => 'registration',
        ]);
        $ok->assertStatus(200);
        $ok->assertJson(['valid' => true]);

        // 3. Complete registration using that same OTP -> succeeds and marks OTP as used
        $reg = $this->post(route('register.submit'), [
            'role' => 'buyer',
            'name' => 'Test Verified Buyer',
            'phone' => '0712512849',
            'otp_code' => $plainCode,
            'nic' => '199412345678',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'terms_consent' => '1',
        ]);

        $reg->assertRedirect(route('marketplace.index'));
        $this->assertDatabaseHas('users', ['phone' => '+94712512849']);

        // Replay of the OTP is now blocked
        $this->assertFalse(app(OtpService::class)->checkOtpWithoutConsuming('0712512849', $plainCode, 'registration'));
    }

    public function test_one_account_per_phone_and_one_account_per_nic_enforced_strictly(): void
    {
        $existing = new User([
            'name' => 'First User',
            'phone' => '+94719998888',
            'district' => 'Kandy',
            'city' => 'Kandy',
            'password' => 'Password123!',
        ]);
        $existing->setNic('901234567v'); // normalized to 901234567V
        $existing->role = User::ROLE_BUYER;
        $existing->save();

        // 1. Sending registration OTP to an already-registered phone fails immediately
        $otpBlocked = $this->postJson(route('otp.send'), [
            'phone' => '0719998888',
            'purpose' => 'registration',
        ]);
        $otpBlocked->assertStatus(422);

        // 2. Registering a second account with a different phone but SAME NIC (even different case '901234567V') is rejected
        $otp2 = app(OtpService::class)->sendOtp('0778887777', '127.0.0.1', null, 'registration');
        $dupNic = $this->post(route('register.submit'), [
            'role' => 'buyer',
            'name' => 'Duplicate NIC Attempt',
            'phone' => '0778887777',
            'otp_code' => $otp2['debug_code'],
            'nic' => '901234567V',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms_consent' => '1',
        ]);

        $dupNic->assertSessionHasErrors('nic');
        $this->assertEquals(1, User::count());

        // 3. Database unique constraint also prevents duplicate nic_hash at DB level
        $this->expectException(QueryException::class);
        $second = new User([
            'name' => 'DB Level Dup',
            'phone' => '+94778887777',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $second->setNic('901234567V');
        $second->save();
    }
}
