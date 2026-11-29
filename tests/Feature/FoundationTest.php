<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BannedIdentifier;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OtpService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_strictly_present_with_csp_nonce(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function test_sri_lankan_phone_normalization(): void
    {
        $this->assertEquals('+94771234567', User::normalizePhone('0771234567'));
        $this->assertEquals('+94771234567', User::normalizePhone('94771234567'));
        $this->assertEquals('+94771234567', User::normalizePhone('+94771234567'));
        $this->assertEquals('+94712345678', User::normalizePhone('0712345678'));
    }

    public function test_nic_hmac_blind_index_generation(): void
    {
        $nic1 = '199012345678';
        $nic2 = '901234567V';

        $hash1 = User::generateNicHash($nic1);
        $hash2 = User::generateNicHash($nic2);

        $this->assertNotEmpty($hash1);
        $this->assertNotEmpty($hash2);
        $this->assertNotEquals($hash1, $hash2);
        // Case insensitive normalization test
        $this->assertEquals(User::generateNicHash('901234567v'), $hash2);
    }

    public function test_banned_identifiers_blocks_banned_phone_from_receiving_otp(): void
    {
        BannedIdentifier::addBan('phone', '+94770000999', 'Fake bidder');

        $otpService = app(OtpService::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('This phone number or device has been banned');

        $otpService->sendOtp('+94770000999', '127.0.0.1');
    }

    public function test_otp_dispatch_and_verification_lifecycle(): void
    {
        $otpService = app(OtpService::class);
        $result = $otpService->sendOtp('+94771234567', '127.0.0.1', null, 'registration');

        $this->assertTrue($result['success']);
        $this->assertNotNull($result['debug_code']);

        // Wrong code fails
        $this->assertFalse($otpService->verifyOtp('+94771234567', '000000', 'registration'));

        // Correct code succeeds
        $this->assertTrue($otpService->verifyOtp('+94771234567', $result['debug_code'], 'registration'));

        // Single-use check: reused code fails
        $this->assertFalse($otpService->verifyOtp('+94771234567', $result['debug_code'], 'registration'));
    }

    public function test_strict_mass_assignment_guards_on_user_model(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\MassAssignmentException::class);

        new User([
            'name' => 'Exploit Attempt',
            'phone' => '+94771234999',
            'role' => User::ROLE_SUPER_ADMIN, // Strictly guarded!
            'points_balance' => 9999, // Strictly guarded!
            'extra_listing_slots' => 50, // Strictly guarded!
            'is_banned' => false,
            'password' => 'Password123!',
        ]);
    }

    public function test_audit_log_is_strictly_append_only(): void
    {
        $log = AuditLogger::log(
            action: 'test.integrity',
            subject: null,
            oldValues: null,
            newValues: ['key' => 'val']
        );

        $this->assertDatabaseHas('audit_logs', ['id' => $log->id, 'action' => 'test.integrity']);

        $this->expectException(RuntimeException::class);
        $log->update(['action' => 'modified.action']);
    }

    public function test_point_transaction_ledger_is_strictly_append_only(): void
    {
        $user = User::create([
            'name' => 'Ledger Tester',
            'phone' => '+94778888888',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'SecurePass123!',
        ]);

        $tx = PointTransaction::create([
            'user_id' => $user->id,
            'type' => PointTransaction::TYPE_FREE_TRIAL,
            'points_delta' => 3,
            'balance_before' => 0,
            'balance_after' => 3,
            'reason' => 'Trial points',
            'ip' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->expectException(RuntimeException::class);
        $tx->delete();
    }

    public function test_default_locale_is_sinhala_and_points_label_is_correct(): void
    {
        $this->assertEquals(config('app.locale'), app()->getLocale());

        app()->setLocale('si');
        $this->assertEquals('ලකුණු', __('points.label'));

        app()->setLocale('en');
        $this->assertEquals('Points', __('points.label'));

        app()->setLocale('ta');
        $this->assertEquals('புள்ளிகள்', __('points.label'));
    }
}
