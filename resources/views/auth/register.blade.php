@extends('layouts.app')

@php $isEn = app()->getLocale() === 'en'; @endphp

@section('title', __('auth.register_title'))

@section('content')
<div class="max-w-2xl mx-auto px-4 py-10" 
     x-data="{
         isEn: {{ $isEn ? 'true' : 'false' }},
         role: '{{ old('role', (request()->query('role') === 'farmer' || request()->query('intent') === 'selling') ? 'farmer' : ((request()->query('role') === 'buyer' || request()->query('intent') === 'buying') ? 'buyer' : 'buyer')) }}',
         otpSent: false,
         otpLoading: false,
         otpCooldown: 0,
         otpTimer: null,
         otpError: '',
         otpMessage: '',
         otpCode: '{{ old('otp_code', '') }}',
         otpVerified: false,
         otpVerifying: false,
         otpVerifyMessage: '',
         otpVerifyError: '',
         verifiedPhone: '',
         phone: '{{ old('phone', '') }}',
         shopName: '{{ old('shop_name', '') }}',
         get shopSlug() {
             return this.shopName.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
         },
         onPhoneInput() {
             if (this.verifiedPhone && this.phone !== this.verifiedPhone) {
                 this.otpVerified = false;
                 this.otpSent = false;
                 this.otpCode = '';
                 this.otpVerifyMessage = '';
                 this.otpVerifyError = '';
             }
         },
         requestOtp() {
             if (!this.phone || this.phone.length < 9) {
                 this.otpError = this.isEn ? 'Please enter a valid mobile number.' : 'කරුණාකර වලංගු දුරකථන අංකයක් ඇතුළත් කරන්න.';
                 return;
             }
             this.otpLoading = true;
             this.otpError = '';
             this.otpMessage = '';
             this.otpVerified = false;
             this.otpVerifyMessage = '';
             this.otpVerifyError = '';
             
             fetch('{{ route('otp.send') }}', {
                 method: 'POST',
                 headers: {
                     'Content-Type': 'application/json',
                     'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').getAttribute('content'),
                     'Accept': 'application/json'
                 },
                 body: JSON.stringify({
                     phone: this.phone,
                     purpose: 'registration'
                 })
             })
             .then(res => res.json())
             .then(data => {
                 this.otpLoading = false;
                 if (data.success) {
                     this.otpSent = true;
                     this.otpMessage = data.message;
                     this.startCooldown();
                 } else {
                     this.otpError = (data.errors && data.errors.phone && data.errors.phone[0])
                         || data.message
                         || (this.isEn ? 'Failed to send OTP.' : 'OTP යැවීමට නොහැකි විය.');
                 }
             })
             .catch(err => {
                 this.otpLoading = false;
                 this.otpError = this.isEn ? 'Network error. Please try again.' : 'ජාල දෝෂයකි. කරුණාකර නැවත උත්සාහ කරන්න.';
             });
         },
         onOtpInput() {
             this.otpCode = String(this.otpCode || '').replace(/\D/g, '').slice(0, 6);
             this.otpVerifyError = '';
             if (this.otpCode.length < 6) {
                 this.otpVerified = false;
                 this.otpVerifyMessage = '';
                 return;
             }
             this.verifyOtpCode();
         },
         verifyOtpCode() {
             if (!this.phone || this.otpCode.length !== 6) {
                 this.otpVerifyError = this.isEn ? 'Please enter the 6-digit OTP code.' : 'කරුණාකර ඉලක්කම් 6යේ OTP කේතය ඇතුළත් කරන්න.';
                 return;
             }
             this.otpVerifying = true;
             this.otpVerifyError = '';
             this.otpVerifyMessage = '';

             fetch('{{ route('otp.verify') }}', {
                 method: 'POST',
                 headers: {
                     'Content-Type': 'application/json',
                     'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').getAttribute('content'),
                     'Accept': 'application/json'
                 },
                 body: JSON.stringify({
                     phone: this.phone,
                     otp_code: this.otpCode,
                     purpose: 'registration'
                 })
             })
             .then(res => res.json())
             .then(data => {
                 this.otpVerifying = false;
                 if (data.valid) {
                     this.otpVerified = true;
                     this.verifiedPhone = this.phone;
                     this.otpVerifyMessage = data.message || (this.isEn ? 'OTP verified!' : 'OTP කේතය සාර්ථකව තහවුරු විය!');
                 } else {
                     this.otpVerified = false;
                     this.otpVerifyError = data.message || (this.isEn ? 'Invalid OTP code. Please check again.' : 'වැරදි OTP කේතයකි. කරුණාකර නැවත පරීක්ෂා කරන්න.');
                 }
             })
             .catch(() => {
                 this.otpVerifying = false;
                 this.otpVerified = false;
                 this.otpVerifyError = this.isEn ? 'Error verifying OTP. Please try again.' : 'OTP තහවුරු කිරීමේදී දෝෂයක් ඇතිවිය. නැවත උත්සාහ කරන්න.';
             });
         },
         startCooldown() {
             this.otpCooldown = 60;
             if (this.otpTimer) clearInterval(this.otpTimer);
             this.otpTimer = setInterval(() => {
                 this.otpCooldown--;
                 if (this.otpCooldown <= 0) {
                     clearInterval(this.otpTimer);
                 }
             }, 1000);
         }
     }"
     x-init="if (phone && otpCode && otpCode.length === 6) { verifyOtpCode(); }">

    <!-- Header -->
    <div class="text-center mb-8">
        <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-700 text-white font-extrabold text-2xl shadow-lg mb-3">
            ගො
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">
            {{ __('auth.register_title') }}
        </h1>
        <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
            {{ $isEn ? "Join Sri Lanka's trusted agricultural price offer marketplace" : 'ශ්‍රී ලංකාවේ ප්‍රමුඛතම විශ්වාසනීය කෘෂිකාර්මික මිල යෝජනා වෙළඳපොළට එක්වන්න' }}
        </p>
    </div>

    <!-- Registration Card -->
    <div class="glass-card shadow-xl">
        <form method="POST" action="{{ route('register') }}" class="space-y-6">
            @csrf

            <!-- Honeypot Field for Bot Defence (Section 4.7) -->
            <div class="honeypot-field" aria-hidden="true">
                <input type="text" name="governance_trap" tabindex="-1" autocomplete="off">
            </div>

            <!-- Role Selector -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-2">
                    {{ __('home.signup_role_prompt') }}
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label :class="role === 'buyer' ? 'ring-2 ring-primary-600 bg-primary-50/70 dark:bg-primary-950/40 border-primary-500' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800'"
                           class="flex items-center gap-3 p-4 min-h-[44px] rounded-xl border cursor-pointer transition">
                        <input type="radio" name="role" value="buyer" x-model="role" class="text-primary-700 focus:ring-primary-600 w-4 h-4">
                        <div>
                            <div class="text-sm font-bold text-gray-900 dark:text-white">{{ __('home.role_buyer_title') }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ __('home.role_buyer_desc') }}</div>
                        </div>
                    </label>

                    <label :class="role === 'farmer' ? 'ring-2 ring-gold-500 bg-gold-50/70 dark:bg-gold-950/40 border-gold-500' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800'"
                           class="flex items-center gap-3 p-4 min-h-[44px] rounded-xl border cursor-pointer transition">
                        <input type="radio" name="role" value="farmer" x-model="role" class="text-gold-500 focus:ring-gold-500 w-4 h-4">
                        <div>
                            <div class="text-sm font-bold text-gray-900 dark:text-white">{{ __('home.role_seller_title') }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ __('home.role_seller_desc') }}</div>
                        </div>
                    </label>
                </div>
                @error('role')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Full Name -->
            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                    {{ $isEn ? 'Full Name *' : 'සම්පූර්ණ නම / Full Name *' }}
                </label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required 
                       placeholder="{{ $isEn ? 'e.g. Nimal Perera' : 'නිමල් පෙරේරා / Nimal Perera' }}"
                       class="input-field @error('name') border-red-500 ring-1 ring-red-500 @enderror">
                @error('name')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Phone Verification (OTP) Group -->
            <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-darkbg-800/60 space-y-3">
                <div>
                    <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                        {{ $isEn ? 'Mobile Phone *' : 'දුරකථන අංකය / Mobile Phone *' }}
                    </label>
                    <div class="flex gap-2">
                        <div class="relative flex-grow">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400 font-semibold text-sm">
                                🇱🇰
                            </span>
                            <input id="phone" name="phone" type="tel" x-model="phone" @input="onPhoneInput()" placeholder="0771234567" required 
                                   class="input-field pl-10 @error('phone') border-red-500 ring-1 ring-red-500 @enderror">
                        </div>
                        <button type="button" @click="requestOtp()" :disabled="otpLoading || otpCooldown > 0"
                                class="btn-primary !px-4 !text-xs whitespace-nowrap min-w-[120px]">
                            <span x-show="!otpLoading && otpCooldown === 0">{{ __('auth.send_otp') }}</span>
                            <span x-show="otpLoading" x-cloak>{{ $isEn ? 'Sending...' : 'යවමින්...' }}</span>
                            <span x-show="otpCooldown > 0" x-cloak x-text="otpCooldown + 's'"></span>
                        </button>
                    </div>
                    @error('phone')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <template x-if="otpMessage">
                        <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400 font-medium" x-text="otpMessage"></p>
                    </template>
                    <template x-if="otpError">
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400 font-medium" x-text="otpError"></p>
                    </template>
                </div>

                <!-- 6-digit OTP Input -->
                <div>
                    <label for="otp_code" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                        {{ $isEn ? 'Verification Code (6-Digit OTP) *' : 'තහවුරු කිරීමේ අංකය (6-Digit OTP) *' }}
                    </label>
                    <div class="flex gap-2">
                        <input id="otp_code" name="otp_code" type="text" maxlength="6" inputmode="numeric" required
                               x-model="otpCode" @input="onOtpInput()"
                               placeholder="123456"
                               :class="otpVerified ? 'border-emerald-500 ring-2 ring-emerald-500/40 bg-emerald-50/40 dark:bg-emerald-950/30' : ''"
                               class="input-field tracking-widest text-center text-lg font-bold font-mono flex-grow @error('otp_code') border-red-500 ring-1 ring-red-500 @enderror">
                        <button type="button" @click="verifyOtpCode()" :disabled="otpVerifying || otpCode.length !== 6 || otpVerified"
                                class="btn-secondary !px-4 !text-xs whitespace-nowrap min-w-[110px] font-bold">
                            <span x-show="!otpVerifying && !otpVerified">{{ $isEn ? 'Verify' : 'තහවුරු කරන්න' }}</span>
                            <span x-show="otpVerifying" x-cloak>{{ $isEn ? 'Checking...' : 'පරීක්ෂා කරමින්...' }}</span>
                            <span x-show="otpVerified" x-cloak class="text-emerald-700 dark:text-emerald-400">✓ {{ $isEn ? 'Verified' : 'තහවුරුයි' }}</span>
                        </button>
                    </div>
                    @error('otp_code')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <template x-if="otpVerifyMessage">
                        <p class="mt-1 text-xs text-emerald-700 dark:text-emerald-400 font-bold" x-text="'✅ ' + otpVerifyMessage"></p>
                    </template>
                    <template x-if="otpVerifyError">
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400 font-bold" x-text="'❌ ' + otpVerifyError"></p>
                    </template>
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                        {{ $isEn ? 'Enter the 6-digit code sent via WhatsApp or SMS to unlock registration below.' : 'ඔබගේ WhatsApp හෝ දුරකථනයට ලැබුණු ඉලක්කම් 6 ඇතුළත් කරන්න. නිවැරදි OTP තහවුරු වූ පසු පහත කොටස් විවෘත වේ.' }}
                    </p>
                </div>
            </div>

            <!-- Lock Banner shown until OTP is verified -->
            <div x-show="!otpVerified" class="rounded-xl border border-amber-300 dark:border-amber-700/70 bg-amber-50 dark:bg-amber-950/40 px-4 py-3 text-xs font-semibold text-amber-900 dark:text-amber-200 flex items-center gap-2">
                <span>🔒</span>
                <span>{{ $isEn ? 'Verify the 6-digit OTP sent to your mobile number before completing the form below.' : 'පහත විස්තර පිරවීමට සහ ලියාපදිංචි වීමට පෙර ඉහත දුරකථන අංකයට ලැබුණු ඉලක්කම් 6යේ OTP කේතය නිවැරදිව ඇතුළත් කර තහවුරු කරන්න.' }}</span>
            </div>

            <fieldset :disabled="!otpVerified" :class="!otpVerified ? 'opacity-45 pointer-events-none select-none' : ''" class="space-y-6 transition-opacity duration-200">
            <!-- NIC (Sri Lanka Identity Card) -->
            <div>
                <label for="nic" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                    {{ $isEn ? 'National Identity Card (NIC) *' : 'ජාතික හැඳුනුම්පත් අංකය (NIC) *' }}
                </label>
                <input id="nic" name="nic" type="text" value="{{ old('nic') }}" required 
                       placeholder="{{ $isEn ? '199012345678 or 901234567V' : '199012345678 හෝ 901234567V' }}"
                       class="input-field @error('nic') border-red-500 ring-1 ring-red-500 @enderror">
                @error('nic')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    🔒 {{ $isEn ? 'Your NIC is securely encrypted at rest.' : 'අංකය ආරක්ෂිතව සංකේතනය (encryption) කර තබාගනු ලැබේ.' }}
                </p>
            </div>

            <!-- District & City -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="district" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                        {{ $isEn ? 'District *' : 'දිස්ත්‍රික්කය / District *' }}
                    </label>
                    <select id="district" name="district" required class="input-field @error('district') border-red-500 ring-1 ring-red-500 @enderror">
                        <option value="">{{ $isEn ? 'Select District' : 'දිස්ත්‍රික්කය තෝරන්න' }}</option>
                        @foreach(__('common.districts') as $val => $label)
                            <option value="{{ $val }}" {{ old('district') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('district')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="city" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                        {{ $isEn ? 'City / Town *' : 'නගරය / City *' }}
                    </label>
                    <input id="city" name="city" type="text" value="{{ old('city') }}" required 
                           placeholder="{{ $isEn ? 'e.g. Dambulla' : 'දඹුල්ල / Dambulla' }}"
                           class="input-field @error('city') border-red-500 ring-1 ring-red-500 @enderror">
                    @error('city')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Farmer-Specific: Shop Details -->
            <div x-show="role === 'farmer'" x-cloak class="p-4 rounded-xl border border-gold-400/40 bg-gold-50/50 dark:bg-gold-950/20 space-y-3">
                <div>
                    <label for="shop_name" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                        {{ $isEn ? 'Farm / Shop Name *' : 'කඩයේ / ගොවිපොළේ නම (Shop Name) *' }}
                    </label>
                    <input id="shop_name" name="shop_name" type="text" x-model="shopName" 
                           placeholder="{{ $isEn ? 'e.g. Dambulla Fresh Harvest' : 'දඹුල්ල නැවුම් අස්වනු' }}"
                           class="input-field @error('shop_name') border-red-500 ring-1 ring-red-500 @enderror">
                    @error('shop_name')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <template x-if="shopSlug">
                        <p class="mt-1 text-xs text-primary-700 dark:text-gold-400 font-mono">
                            {{ $isEn ? 'Your shop link:' : 'ඔබගේ කඩයේ සබැඳිය:' }} govipola.lk/shop/<span class="font-bold" x-text="shopSlug"></span>
                        </p>
                    </template>
                </div>
            </div>

            <!-- Password Fields -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                        {{ $isEn ? 'Password *' : 'මුරපදය / Password *' }}
                    </label>
                    <input id="password" name="password" type="password" required autocomplete="new-password"
                           class="input-field @error('password') border-red-500 ring-1 ring-red-500 @enderror">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                        {{ $isEn ? 'Confirm Password *' : 'මුරපදය නැවත තහවුරු කරන්න *' }}
                    </label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                           class="input-field">
                </div>
            </div>

            <!-- Consent Checkbox (Legal requirement: Section 2 & Sri Lanka PDPA) -->
            <div class="pt-2">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="terms_consent" value="1" required 
                           class="mt-1 rounded border-gray-300 text-primary-700 focus:ring-primary-600 w-4 h-4">
                    <span class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                        @if($isEn)
                            I have read and agree to Govipola's
                            <a href="{{ route('legal.terms') }}" target="_blank" class="text-primary-700 dark:text-gold-400 font-bold underline">Terms of Service</a>,
                            <a href="{{ route('legal.privacy') }}" target="_blank" class="text-primary-700 dark:text-gold-400 font-bold underline">Privacy Policy</a>, and
                            <a href="{{ route('legal.points') }}" target="_blank" class="text-primary-700 dark:text-gold-400 font-bold underline">Points Policy</a>.
                            (Harvest payments take place directly between farmer and buyer.)
                        @else
                            මම ගොවිපොළ වේදිකාවේ 
                            <a href="{{ route('legal.terms') }}" target="_blank" class="text-primary-700 dark:text-gold-400 font-bold underline">සේවා කොන්දේසි</a>, 
                            <a href="{{ route('legal.privacy') }}" target="_blank" class="text-primary-700 dark:text-gold-400 font-bold underline">රහස්‍යතා ප්‍රතිපත්තිය</a> සහ 
                            <a href="{{ route('legal.points') }}" target="_blank" class="text-primary-700 dark:text-gold-400 font-bold underline">ලකුණු ප්‍රතිපත්තිය</a> 
                            කියවා තේරුම්ගත් අතර ඒවාට එකඟ වෙමි. (අස්වැන්න සඳහා ගෙවීම් ගොවියා සහ ගැනුම්කරු අතර සෘජුව සිදුවේ).
                        @endif
                    </span>
                </label>
                @error('terms_consent')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            </fieldset>

            <!-- Submit Button (44px min height, disabled until OTP verified) -->
            <button type="submit"
                    :disabled="!otpVerified"
                    :class="!otpVerified ? 'opacity-50 cursor-not-allowed' : ''"
                    class="w-full btn-primary py-3 text-sm font-bold shadow-md transition">
                {{ __('auth.verify_and_register') }}
            </button>
        </form>

        <!-- Login Switcher -->
        <div class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-800 text-center text-xs text-gray-600 dark:text-gray-400">
            <span>{{ $isEn ? 'Already registered?' : 'දැනටමත් ගිණුමක් තිබේද?' }}</span>
            <a href="{{ route('login') }}" class="font-bold text-primary-700 dark:text-gold-400 hover:underline ml-1">
                {{ __('auth.login_title') }}
            </a>
        </div>
    </div>
</div>
@endsection
