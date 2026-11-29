@extends('ad::layouts.portal')

@section('title', __('ads::ads.sign_in_title'))

@section('content')
<div class="ads-grid ads-grid-2">
    <div class="ads-card">
        <h1 style="margin-top:0; font-size:22px;">{{ __('ads::ads.sign_in_title') }}</h1>
        <p style="color:var(--ads-muted); font-size:14px;">{{ __('ads::ads.portal_subtitle') }}</p>

        @if ($webUser)
            <div style="padding:14px; border-radius:10px; background:var(--ads-soft); margin-bottom:16px;">
                <strong>Signed in as {{ $webUser->name }} ({{ $webUser->phone }})</strong>
                <p style="font-size:13px; margin:6px 0 10px;">Activate your business advertiser profile immediately without creating a separate account.</p>
                <form method="POST" action="{{ route('ads.auth.attach') }}">
                    @csrf
                    <div class="ads-field">
                        <label class="ads-label">{{ __('ads::ads.company_name') }}</label>
                        <input type="text" name="business_name" class="ads-input" required value="{{ old('business_name', $webUser->name . ' Agri') }}">
                    </div>
                    <div class="ads-field">
                        <label class="ads-label">{{ __('ads::ads.contact_name') }}</label>
                        <input type="text" name="contact_name" class="ads-input" required value="{{ old('contact_name', $webUser->name) }}">
                    </div>
                    <div class="ads-field">
                        <label class="ads-label">{{ __('ads::ads.contact_phone') }}</label>
                        <input type="text" name="contact_phone" class="ads-input" required value="{{ old('contact_phone', $webUser->phone) }}">
                    </div>
                    <div class="ads-field">
                        <label class="ads-label">{{ __('ads::ads.br_number') }}</label>
                        <input type="text" name="br_number" class="ads-input" value="{{ old('br_number') }}">
                    </div>
                    <button type="submit" class="ads-btn ads-btn-primary">{{ __('ads::ads.save_profile') }}</button>
                </form>
            </div>
        @endif

        <form method="POST" action="{{ route('ads.auth.send-otp') }}" style="margin-bottom:16px;">
            @csrf
            <div class="ads-field">
                <label class="ads-label">{{ __('ads::ads.contact_phone') }}</label>
                <input type="tel" name="phone" class="ads-input" placeholder="0771234567" required value="{{ old('phone', session('otp_sent_phone')) }}">
            </div>
            <button type="submit" class="ads-btn">{{ __('ads::ads.send_otp') }}</button>
        </form>

        <form method="POST" action="{{ route('ads.auth.verify-otp') }}">
            @csrf
            <div class="ads-field">
                <label class="ads-label">{{ __('ads::ads.contact_phone') }}</label>
                <input type="tel" name="phone" class="ads-input" required value="{{ old('phone', session('otp_sent_phone')) }}">
            </div>
            <div class="ads-field">
                <label class="ads-label">{{ __('ads::ads.otp_code') }}</label>
                <input type="text" name="otp" class="ads-input" maxlength="6" placeholder="123456" required>
            </div>
            <div class="ads-grid ads-grid-2">
                <div class="ads-field">
                    <label class="ads-label">{{ __('ads::ads.company_name') }}</label>
                    <input type="text" name="business_name" class="ads-input" value="{{ old('business_name') }}">
                </div>
                <div class="ads-field">
                    <label class="ads-label">{{ __('ads::ads.contact_name') }}</label>
                    <input type="text" name="contact_name" class="ads-input" value="{{ old('contact_name') }}">
                </div>
            </div>
            <button type="submit" class="ads-btn ads-btn-primary">{{ __('ads::ads.verify_otp') }}</button>
        </form>
    </div>

    <div class="ads-card">
        <h2 style="margin-top:0; font-size:18px;">Why Advertise on Govipola?</h2>
        <ul style="padding-left:18px; color:var(--ads-muted); font-size:14px; line-height:1.8;">
            <li>Reach Sri Lankan commercial farmers and wholesale produce buyers across every district.</li>
            <li>Target specific districts, crop pages (Carrot, Big Onion, Chilli, etc.), user roles, and languages.</li>
            <li>Flexible pricing per day, week, or month with live quotes and downloadable PDF invoices.</li>
            <li>Pay online via PayHere or upload a Bank Transfer slip.</li>
        </ul>
        <p style="font-size:12px; color:var(--ads-muted); margin-top:16px;">{{ $privacyNote }}</p>
    </div>
</div>
@endsection
