<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\SendOtpRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Models\BannedIdentifier;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OtpService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $phone = User::normalizePhone($request->input('phone'));
        $ip = $request->ip();
        $device = $request->header('X-Device-Hash') ?: $request->cookie('device_hash');

        // Check ban lists
        if (BannedIdentifier::isBanned(phone: $phone, ip: $ip, device: $device)) {
            AuditLogger::log(
                action: 'auth.login_blocked_banned',
                subject: null,
                oldValues: null,
                newValues: ['phone' => $phone, 'ip' => $ip]
            );

            return back()
                ->withInput($request->only('phone'))
                ->withErrors(['phone' => __('auth.account_banned')]);
        }

        $user = User::where('phone', $phone)->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            AuditLogger::log(
                action: 'auth.login_failed',
                subject: $user,
                oldValues: null,
                newValues: ['phone' => $phone, 'ip' => $ip]
            );

            return back()
                ->withInput($request->only('phone'))
                ->withErrors(['phone' => __('auth.failed')]);
        }

        if ($user->is_banned) {
            AuditLogger::log(
                action: 'auth.login_attempt_banned_user',
                subject: $user,
                oldValues: null,
                newValues: ['phone' => $phone, 'banned_reason' => $user->banned_reason]
            );

            return back()
                ->withInput($request->only('phone'))
                ->withErrors(['phone' => __('auth.account_banned')]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Update login metadata
        $user->forceFill([
            'last_login_ip' => $ip,
            'device_hash' => $device ? hash('sha256', $device) : null,
        ])->saveQuietly();

        AuditLogger::log(
            action: 'auth.login_successful',
            subject: $user,
            oldValues: null,
            newValues: ['ip' => $ip, 'role' => $user->role],
            actor: $user
        );

        if ($user->isFarmer()) {
            return redirect()->intended(route('farmer.dashboard'));
        }

        return redirect()->intended(route('marketplace.index'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function sendOtp(SendOtpRequest $request, OtpService $otpService): JsonResponse
    {
        $phone = $request->input('phone');
        $purpose = $request->input('purpose', 'registration');
        $ip = $request->ip();
        $device = $request->header('X-Device-Hash') ?: $request->cookie('device_hash');

        if ($purpose === 'registration') {
            $normalizedPhone = User::normalizePhone($phone);
            if (User::where('phone', $normalizedPhone)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => __('auth.phone_taken'),
                ], 422);
            }
        }

        try {
            $result = $otpService->sendOtp($phone, $ip, $device, $purpose);
            return response()->json([
                'success' => true,
                'message' => __('auth.otp_sent_success'),
                'channel' => $result['channel'] ?? 'log',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function verifyOtp(Request $request, OtpService $otpService): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^(?:0|94|\+94)?(?:7[01245678]\d{7})$/'],
            'otp_code' => ['required', 'digits:6'],
            'purpose' => ['nullable', 'string', 'in:auth,registration,guest_bid'],
        ]);

        $valid = $otpService->checkOtpWithoutConsuming(
            $validated['phone'],
            $validated['otp_code'],
            $validated['purpose'] ?? 'registration'
        );

        if (! $valid) {
            return response()->json([
                'valid' => false,
                'message' => __('auth.invalid_otp'),
            ], 422);
        }

        return response()->json([
            'valid' => true,
            'message' => app()->getLocale() === 'si'
                ? 'OTP කේතය සාර්ථකව තහවුරු විය. දැන් පහත විස්තර පුරවන්න.'
                : 'OTP verified successfully. You may now complete the registration form.',
        ]);
    }

    public function register(
        RegisterRequest $request,
        OtpService $otpService,
        SettingsService $settings
    ): RedirectResponse {
        $phone = User::normalizePhone($request->input('phone'));
        $otpCode = $request->input('otp_code');

        // Verify phone OTP first
        if (! $otpCode || ! $otpService->verifyOtp($phone, $otpCode, 'registration')) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'otp_code']))
                ->withErrors(['otp_code' => __('auth.invalid_otp')]);
        }

        $ip = $request->ip();
        $device = $request->header('X-Device-Hash') ?: $request->cookie('device_hash');
        $deviceHash = $device ? hash('sha256', $device) : null;
        $role = $request->input('role');
        $nic = User::normalizeNic((string) $request->input('nic'));
        $nicHash = User::generateNicHash($nic);

        $shopSlug = null;
        if ($role === User::ROLE_FARMER && $request->input('shop_name')) {
            $baseSlug = Str::slug($request->input('shop_name'));
            $shopSlug = $baseSlug;
            $counter = 1;
            while (User::where('shop_slug', $shopSlug)->exists() || User::isReservedShopSlug($shopSlug)) {
                $shopSlug = $baseSlug . '-' . $counter;
                $counter++;
            }
        }

        $user = DB::transaction(function () use (
            $request,
            $phone,
            $nic,
            $nicHash,
            $shopSlug,
            $role,
            $ip,
            $deviceHash,
            $settings
        ) {
            $newUser = new User([
                'name' => $request->input('name'),
                'phone' => $phone,
                'nic_encrypted' => $nic,
                'nic_hash' => $nicHash,
                'district' => $request->input('district'),
                'city' => $request->input('city'),
                'shop_name' => $request->input('shop_name'),
                'shop_slug' => $shopSlug,
                'device_hash' => $deviceHash,
                'consent_version' => 'v1.0',
                'consent_at' => now(),
                'consent_ip' => $ip,
                'last_login_ip' => $ip,
                'password' => Hash::make($request->input('password')),
            ]);

            // Set guarded properties safely inside domain service
            $newUser->role = $role;
            $newUser->phone_verified_at = now();

            // Grant free trial points to first-time buyer or farmer/seller
            if (in_array($role, [User::ROLE_BUYER, User::ROLE_FARMER], true)) {
                $trialPoints = $settings->getFreeTrialPoints();
                $newUser->points_balance = $trialPoints;
            }

            $newUser->save();

            // Record initial trial points ledger transaction
            if (in_array($role, [User::ROLE_BUYER, User::ROLE_FARMER], true) && $newUser->points_balance > 0) {
                PointTransaction::create([
                    'user_id' => $newUser->id,
                    'type' => PointTransaction::TYPE_FREE_TRIAL,
                    'points_delta' => $newUser->points_balance,
                    'balance_before' => 0,
                    'balance_after' => $newUser->points_balance,
                    'reference_type' => 'user_registration',
                    'reference_id' => $newUser->id,
                    'reason' => sprintf('First-time %s OTP verified welcome trial points', $role),
                    'ip' => $ip,
                    'user_agent' => substr($request->userAgent() ?? '', 0, 500),
                    'created_at' => now(),
                ]);
            }

            return $newUser;
        }, 3);

        Auth::login($user);
        $request->session()->regenerate();

        AuditLogger::log(
            action: 'auth.registered',
            subject: $user,
            oldValues: null,
            newValues: [
                'role' => $user->role,
                'phone' => $user->phone,
                'points_balance' => $user->points_balance,
            ],
            actor: $user
        );

        if ($user->isFarmer()) {
            return redirect()->route('farmer.dashboard')->with('success', __('auth.welcome_farmer'));
        }

        return redirect()->route('marketplace.index')->with('success', __('auth.welcome_buyer'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            AuditLogger::log(
                action: 'auth.logout',
                subject: $user,
                oldValues: null,
                newValues: null,
                actor: $user
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('marketplace.index');
    }

    public function switchLanguage(Request $request, string $locale): RedirectResponse
    {
        if (in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED_LOCALES, true)) {
            session(['locale' => $locale]);
            \Illuminate\Support\Facades\Cookie::queue(
                \App\Http\Middleware\SetLocale::COOKIE_NAME,
                $locale,
                \App\Http\Middleware\SetLocale::COOKIE_MINUTES
            );
            app()->setLocale($locale);
        }

        return back();
    }
}
