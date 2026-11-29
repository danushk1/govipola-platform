@extends('layouts.app')

@section('title', app()->getLocale() === 'si' ? 'මාර්ගගත ගෙවීම් ද්වාරය' : 'Online Payment Checkout')

@section('content')
<div class="min-h-[65vh] flex items-center justify-center px-4 py-12">
    <div class="glass-card max-w-lg w-full text-center p-8 space-y-5">
        <div class="inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-primary-100 dark:bg-primary-950/60 text-primary-700 dark:text-gold-400">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>

        <div class="space-y-1">
            @if(!empty($isSandbox))
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 dark:bg-amber-900/50 px-3 py-1 text-[11px] font-bold text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-700">
                    🧪 Sandbox Test Environment
                </span>
            @endif
            <h1 class="text-xl font-extrabold text-gray-900 dark:text-white pt-2">
                {{ $gatewayLabel ?? 'Online Payment Gateway' }}
            </h1>
            <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                {{ app()->getLocale() === 'si'
                    ? 'ආරක්ෂිත මාර්ගගත ගෙවීම් ද්වාරය හරහා ඔබේ ඇණවුම සම්පූර්ණ කරන්න. සාර්ථක ගෙවීමකින් පසු පමණක් ලකුණු බැර වේ.'
                    : 'Complete your purchase through the secure payment gateway. Points are credited only after verified payment confirmation.' }}
            </p>
        </div>

        <div class="rounded-xl bg-gray-50 dark:bg-darkbg-900 border border-gray-200 dark:border-gray-700 p-4 text-left text-xs space-y-1.5">
            <div class="flex justify-between">
                <span class="text-gray-500 dark:text-gray-400">Item:</span>
                <span class="font-bold text-gray-900 dark:text-white">{{ $params['items'] ?? 'Govipola Points' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500 dark:text-gray-400">Amount:</span>
                <span class="font-mono font-bold text-primary-700 dark:text-gold-400">LKR {{ $params['amount'] ?? '0.00' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500 dark:text-gray-400">Order Reference:</span>
                <span class="font-mono text-gray-700 dark:text-gray-300">{{ $params['order_id'] ?? '' }}</span>
            </div>
        </div>

        @if(request()->getHost() === '127.0.0.1' && !empty($isSandbox))
            @php $localhostUrl = 'http://localhost:' . request()->getPort() . '/points'; @endphp
            <div class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-400 p-3.5 text-left text-xs text-amber-900 dark:text-amber-200 space-y-2">
                @if(app()->getLocale() === 'si')
                    <p class="font-bold">⚠️ ඔබ පිවිස සිටින්නේ <code>127.0.0.1</code> මඟිනි (localhost නොවේ)!</p>
                    <p>ඔබගේ Gateway ගිණුමේ අනුමත කර ඇත්තේ <code>localhost</code> domain එක නිසා <code>127.0.0.1</code> සිට යන විට <em>Unauthorized payment request</em> පෙන්වයි. කරුණාකර පහත link එකෙන් <code>localhost</code> හරහා පිවිස ගෙවීම සිදු කරන්න:</p>
                @else
                    <p class="font-bold">⚠️ You are browsing via <code>127.0.0.1</code> (instead of <code>localhost</code>)!</p>
                    <p>Your sandbox gateway domain allows <code>localhost</code>, so requests from <code>127.0.0.1</code> may show <em>Unauthorized payment request</em>. Please open the link below via <code>localhost</code> to complete payment:</p>
                @endif
                <a href="{{ $localhostUrl }}" class="inline-block rounded-lg bg-amber-500 hover:bg-amber-400 text-soil-950 font-bold px-3 py-1.5 transition">
                    👉 Open {{ $localhostUrl }}
                </a>
            </div>
        @endif

        <!-- Secure Payment Gateway Checkout Form (Strict Server Webhook Verification Only) -->
        <form id="gateway-checkout-form" method="POST" action="{{ $checkoutUrl }}">
            @foreach($params as $k => $v)
                @if($k !== 'action_url')
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endif
            @endforeach
            <button type="submit" class="btn-primary w-full !text-sm !py-3">
                🔒 {{ app()->getLocale() === 'si' ? 'ආරක්ෂිත ගෙවීම ඉදිරියට යන්න' : 'Proceed to Secure Payment Gateway' }}
            </button>
        </form>

        <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50 p-3 text-[11px] text-emerald-800 dark:text-emerald-300">
            🛡️ Points are never added until the payment gateway cryptographically confirms the transaction via server webhook.
        </div>

        <a href="{{ route('points.index') }}" class="inline-block text-xs text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white underline">
            ← {{ app()->getLocale() === 'si' ? 'ආපසු යන්න' : 'Cancel and go back' }}
        </a>
    </div>
</div>
@endsection
