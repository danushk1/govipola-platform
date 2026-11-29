<?php

namespace Modules\Advertising\Http\Controllers;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Services\AdAccessService;
use Modules\Advertising\Services\AdSettingsService;

class AdvertiserAuthController extends Controller
{
    public function __construct(
        protected OtpService $otpService,
        protected AdAccessService $accessService,
        protected AdSettingsService $settings
    ) {}

    public function showAuth(Request $request): View|RedirectResponse
    {
        $this->applyLocale($request);

        if (Auth::guard('advertiser')->check()) {
            return redirect()->route('ads.dashboard');
        }

        $webUser = Auth::guard('web')->user();
        if ($webUser instanceof User) {
            $existing = AdAdvertiser::where('user_id', $webUser->id)->first();
            if ($existing) {
                Auth::guard('advertiser')->login($existing);

                return redirect()->route('ads.dashboard');
            }
        }

        return view('ad::portal.auth', [
            'webUser' => $webUser,
            'privacyNote' => __('ads::ads.privacy_cookie_note'),
        ]);
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $this->applyLocale($request);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:9', 'max:20'],
        ]);

        $phone = User::normalizePhone($validated['phone']);
        $result = $this->otpService->sendOtp(
            phone: $phone,
            ip: $request->ip() ?? '127.0.0.1',
            device: $request->userAgent(),
            purpose: 'advertiser_auth'
        );

        if (! ($result['sent'] ?? false)) {
            return back()->withInput()->withErrors(['phone' => $result['message'] ?? 'Unable to send OTP right now.']);
        }

        return back()
            ->withInput(['phone' => $validated['phone']])
            ->with('otp_sent_phone', $phone)
            ->with('success', __('ads::ads.otp_sent'));
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $this->applyLocale($request);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'otp' => ['required', 'string', 'digits:6'],
            'business_name' => ['nullable', 'string', 'max:160'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'br_number' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $phone = User::normalizePhone($validated['phone']);
        $verified = $this->otpService->verifyOtp($phone, $validated['otp'], 'advertiser_auth');

        if (! $verified) {
            return back()
                ->withInput()
                ->with('otp_sent_phone', $phone)
                ->withErrors(['otp' => 'Invalid or expired OTP code.']);
        }

        $webUser = Auth::guard('web')->user();

        $advertiser = AdAdvertiser::where('contact_phone', $phone)->first();

        if (! $advertiser) {
            $advertiser = AdAdvertiser::create([
                'user_id' => ($webUser instanceof User) ? $webUser->id : null,
                'business_name' => trim((string) ($validated['business_name'] ?: ($webUser?->name ? $webUser->name . ' Enterprises' : 'Agri Business'))),
                'contact_name' => trim((string) ($validated['contact_name'] ?: ($webUser?->name ?? 'Advertiser'))),
                'contact_phone' => $phone,
                'contact_email' => $validated['contact_email'] ?? null,
                'br_number' => $validated['br_number'] ?? null,
                'address' => $validated['address'] ?? null,
                'status' => 'active',
                'phone_verified_at' => now(),
            ]);
        } else {
            if (! $advertiser->phone_verified_at) {
                $advertiser->phone_verified_at = now();
            }
            if ($webUser instanceof User && ! $advertiser->user_id) {
                $advertiser->user_id = $webUser->id;
            }
            $advertiser->save();
        }

        if ($advertiser->user_id && $webUser instanceof User) {
            $this->accessService->grantAdvertiserRole($webUser);
        }

        if (! $advertiser->isActive()) {
            return back()->withErrors(['phone' => __('ads::ads.account_suspended')]);
        }

        Auth::guard('advertiser')->login($advertiser);
        $request->session()->regenerate();

        return redirect()->route('ads.dashboard');
    }

    public function registerFromWebUser(Request $request): RedirectResponse
    {
        $this->applyLocale($request);
        $webUser = Auth::guard('web')->user();

        if (! $webUser instanceof User) {
            return redirect()->route('ads.auth');
        }

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:160'],
            'contact_name' => ['required', 'string', 'min:2', 'max:120'],
            'contact_phone' => ['required', 'string', 'min:9', 'max:20'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'br_number' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $phone = User::normalizePhone($validated['contact_phone']);
        $advertiser = AdAdvertiser::firstOrCreate(
            ['user_id' => $webUser->id],
            [
                'business_name' => trim($validated['business_name']),
                'contact_name' => trim($validated['contact_name']),
                'contact_phone' => $phone,
                'contact_email' => $validated['contact_email'] ?? null,
                'br_number' => $validated['br_number'] ?? null,
                'address' => $validated['address'] ?? null,
                'status' => 'active',
                'phone_verified_at' => now(),
            ]
        );

        $this->accessService->grantAdvertiserRole($webUser);
        Auth::guard('advertiser')->login($advertiser);

        return redirect()->route('ads.dashboard')->with('success', __('ads::ads.profile_title') . ' saved.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $this->applyLocale($request);

        /** @var AdAdvertiser $advertiser */
        $advertiser = $request->attributes->get('current_advertiser') ?? Auth::guard('advertiser')->user();

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:160'],
            'contact_name' => ['required', 'string', 'min:2', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'br_number' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $advertiser->update([
            'business_name' => trim($validated['business_name']),
            'contact_name' => trim($validated['contact_name']),
            'contact_email' => $validated['contact_email'] ?? null,
            'br_number' => $validated['br_number'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        return back()->with('success', __('ads::ads.profile_title') . ' updated.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('advertiser')->logout();

        return redirect()->route('ads.auth');
    }

    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        if (in_array($locale, ['en', 'si', 'ta'], true)) {
            $request->session()->put('ads_locale', $locale);
            $request->session()->put('locale', $locale);
        }

        return back();
    }

    protected function applyLocale(Request $request): void
    {
        $locale = $request->session()->get('ads_locale') ?: $request->session()->get('locale', app()->getLocale());
        if (in_array($locale, ['en', 'si', 'ta'], true)) {
            app()->setLocale($locale);
        }
    }
}
