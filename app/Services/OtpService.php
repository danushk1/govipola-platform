<?php

namespace App\Services;

use App\Models\BannedIdentifier;
use App\Models\OtpCode;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OtpService
{
    public const MAX_ATTEMPTS = 5;
    public const EXPIRY_MINUTES = 5;

    /**
     * Generate and dispatch a 6-digit cryptographically secure OTP.
     * Checks banned identifiers and rate limits before issuing.
     *
     * @return array{success: bool, message: string, debug_code: ?string}
     */
    public function sendOtp(
        string $phone,
        string $ip,
        ?string $device = null,
        string $purpose = 'auth'
    ): array {
        $normalizedPhone = User::normalizePhone($phone);

        // 1. Strict ban check before OTP dispatch
        if (BannedIdentifier::isBanned(phone: $normalizedPhone, ip: $ip, device: $device)) {
            AuditLogger::log(
                action: 'otp.blocked_banned_identity',
                subject: null,
                oldValues: null,
                newValues: ['phone' => $normalizedPhone, 'ip' => $ip, 'purpose' => $purpose]
            );

            throw new RuntimeException('This phone number or device has been banned from the Govipola platform.');
        }

        // 2. Rate limiting check (max 3 sends per 10 minutes per phone)
        $recentSends = OtpCode::where('phone', $normalizedPhone)
            ->where('created_at', '>=', Carbon::now()->subMinutes(10))
            ->count();

        if ($recentSends >= 3) {
            throw new RuntimeException('Too many OTP requests. Please wait 10 minutes before requesting another code.');
        }

        // 3. Invalidate any existing unused OTPs for this phone and purpose
        OtpCode::where('phone', $normalizedPhone)
            ->where('purpose', $purpose)
            ->where('is_used', false)
            ->delete();

        // 4. Generate 6-digit cryptographically secure random number
        $code = (string) random_int(100000, 999999);
        $hashedCode = hash('sha256', $code);

        // 5. Store hashed OTP
        $otpRecord = OtpCode::create([
            'phone' => $normalizedPhone,
            'hashed_code' => $hashedCode,
            'purpose' => $purpose,
            'expires_at' => Carbon::now()->addMinutes(self::EXPIRY_MINUTES),
            'attempts_count' => 0,
            'is_used' => false,
            'ip_address' => $ip,
            'created_at' => Carbon::now(),
        ]);

        AuditLogger::log(
            action: 'otp.dispatched',
            subject: null,
            oldValues: null,
            newValues: ['phone' => $normalizedPhone, 'purpose' => $purpose]
        );

        // 6. Delivery via WhatsApp Gateway and/or SMS Gateway
        $channel = $this->deliverOtp($normalizedPhone, $code);

        // In live environments when WhatsApp delivery fails and no real SMS gateway is configured, fail loudly instead of silently returning success
        $smsDriver = (string) config('services.sms.driver', 'log');
        $waDriver = (string) config('services.whatsapp.driver', 'wa_gateway');
        if (
            ! app()->environment('testing')
            && $channel === 'log'
            && $waDriver !== 'log'
            && ($smsDriver === 'log' || empty(config('services.sms.url')))
        ) {
            $otpRecord->delete();
            $gatewayError = app(WhatsAppGatewayClient::class)->getLastError();
            $msg = app()->getLocale() === 'si'
                ? 'WhatsApp මගින් OTP කේතය යැවීමට නොහැකි විය. මෙම අංකය WhatsApp හි ලියාපදිංචි වී ඇත්දැයි පරීක්ෂා කරන්න.'
                : 'Could not deliver OTP via WhatsApp. Please verify this number is active on WhatsApp.';
            if ($gatewayError) {
                Log::warning("OTP delivery failed loudly [{$normalizedPhone}]: {$gatewayError}");
            }
            throw new RuntimeException($gatewayError ? "{$msg} ({$gatewayError})" : $msg);
        }

        // Strictly never expose plain OTP in local/production web environments (only PHPUnit unit tests)
        $debugCode = app()->environment('testing') ? $code : null;

        return [
            'success' => true,
            'message' => 'OTP sent successfully to ' . $normalizedPhone,
            'channel' => $channel,
            'debug_code' => $debugCode,
        ];
    }

    /**
     * Check an OTP code for multi-step registration UI without consuming is_used yet.
     * Enforces expiry, max attempts (5), and constant-time comparison.
     */
    public function checkOtpWithoutConsuming(string $phone, string $plainCode, string $purpose = 'registration'): bool
    {
        $normalizedPhone = User::normalizePhone($phone);

        $record = OtpCode::where('phone', $normalizedPhone)
            ->where('purpose', $purpose)
            ->where('is_used', false)
            ->latest('id')
            ->first();

        if (! $record || Carbon::now()->isAfter($record->expires_at) || $record->attempts_count >= self::MAX_ATTEMPTS) {
            return false;
        }

        $computedHash = hash('sha256', trim($plainCode));

        if (hash_equals($record->hashed_code, $computedHash)) {
            return true;
        }

        $record->increment('attempts_count');

        AuditLogger::log(
            action: 'otp.verification_failed_invalid',
            subject: null,
            oldValues: null,
            newValues: ['phone' => $normalizedPhone, 'success' => false]
        );

        return false;
    }

    /**
     * Verify an incoming OTP in constant time.
     */
    public function verifyOtp(string $phone, string $plainCode, string $purpose = 'auth'): bool
    {
        $normalizedPhone = User::normalizePhone($phone);

        $record = OtpCode::where('phone', $normalizedPhone)
            ->where('purpose', $purpose)
            ->where('is_used', false)
            ->latest('id')
            ->first();

        if (! $record) {
            AuditLogger::log(
                action: 'otp.verification_failed_missing',
                subject: null,
                oldValues: null,
                newValues: ['phone' => $normalizedPhone]
            );
            return false;
        }

        $isValid = $record->verify($plainCode);

        AuditLogger::log(
            action: $isValid ? 'otp.verified_success' : 'otp.verification_failed_invalid',
            subject: null,
            oldValues: null,
            newValues: ['phone' => $normalizedPhone, 'success' => $isValid]
        );

        return $isValid;
    }

    /**
     * Dispatch OTP via live WhatsApp Gateway and configured SMS Gateway.
     */
    protected function deliverOtp(string $phone, string $code): string
    {
        $waMessage = "🔐 *Govipola — තහවුරු කිරීමේ කේතය (OTP)*\n\n"
            . "ඔබගේ OTP අංකය: *{$code}*\n\n"
            . "මෙය මිනිත්තු 5ක් සඳහා වලංගු වේ. මෙම කේතය කිසිවෙකු සමඟ බෙදා නොගන්න.";

        $smsMessage = "Govipola Bidding: Your verification code is {$code}. Valid for 5 minutes. Do not share.";

        $manager = app(\App\Services\Notify\NotificationGatewayManager::class);

        $waSent = false;
        try {
            $waSent = $manager->sendWhatsApp($phone, $waMessage, ['event' => 'otp']);
        } catch (\Throwable $e) {
            Log::warning("WhatsApp OTP dispatch failed [{$phone}]: " . $e->getMessage());
        }

        $smsSent = false;
        try {
            $smsSent = $manager->sendSms($phone, $smsMessage, ['event' => 'otp']);
        } catch (\Throwable $e) {
            Log::info("SMS DISPATCH [{$phone}]: {$smsMessage}");
        }

        if ($waSent) {
            return 'whatsapp';
        }

        return $smsSent ? 'sms' : 'log';
    }
}
