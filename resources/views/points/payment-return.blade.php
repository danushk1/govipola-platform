@extends('layouts.app')

@php
    $isConfirmed = ($credited ?? false) || ($alreadyPaid ?? false);
@endphp

@section('title', $isConfirmed
    ? (app()->getLocale() === 'si' ? 'ගෙවීම සාර්ථකයි — ලකුණු බැර විය' : 'Payment Confirmed')
    : (app()->getLocale() === 'si' ? 'ගෙවීම තහවුරු වෙමින් පවතී' : 'Payment Processing'))

@section('content')
<div class="min-h-[60vh] flex items-center justify-center px-4 py-12">
    <div class="glass-card max-w-md w-full text-center p-8 space-y-6">
        <div class="inline-flex h-16 w-16 items-center justify-center rounded-2xl {{ $isConfirmed ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600' : 'bg-amber-100 dark:bg-amber-950/60 text-amber-600' }}">
            @if($isConfirmed)
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            @else
                <svg class="w-8 h-8 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            @endif
        </div>

        @if($isConfirmed && isset($purchase))
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">
                    {{ app()->getLocale() === 'si' ? 'ගෙවීම සාර්ථකයි — ලකුණු බැර කරන ලදී!' : 'Payment Confirmed — Points Added!' }}
                </h1>
                <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 mt-2 leading-relaxed">
                    {{ app()->getLocale() === 'si'
                        ? 'ඔබගේ මාර්ගගත ගෙවීම ස්වයංක්‍රීයව තහවුරු වූ අතර අදාළ ලකුණු ප්‍රමාණය ඔබගේ ගිණුමට වහාම බැර කර ඇත.'
                        : 'Your online payment was verified automatically and the points have been added directly to your account with no manual approval needed.' }}
                </p>
            </div>

            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 space-y-1">
                <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400">
                    +{{ number_format((int) $purchase->points) }} {{ __('points.label') }}
                </div>
                <div class="text-xs text-gray-600 dark:text-gray-300">
                    Rs. {{ number_format((float) $purchase->amount_rs, 2) }} • Ref: <span class="font-mono">{{ $purchase->id }}</span>
                </div>
            </div>
        @else
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">
                    {{ app()->getLocale() === 'si' ? 'ගෙවීම සම්ප්‍රේෂණය විය' : 'Payment Submitted' }}
                </h1>
                <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 mt-2 leading-relaxed">
                    {{ app()->getLocale() === 'si'
                        ? 'ඔබගේ මාර්ගගත ගෙවීම් පණිවිඩය පද්ධතිය වෙත ලැබී ඇත. ආරක්ෂක සත්‍යාපනයෙන් (Server Webhook) පසු සාර්ථක ගෙවීම් සඳහා පමණක් ලකුණු ස්වයංක්‍රීයව බැරවනු ඇත.'
                        : 'Your return has been received. Points will be credited automatically as soon as the payment gateway confirms a successful transaction.' }}
                </p>
            </div>

            <div class="p-4 rounded-xl bg-gray-50 dark:bg-darkbg-900 text-xs text-gray-500 space-y-1">
                <p>🔒 Security Hardened: Point grants are strictly verified via payment gateway webhook or API check.</p>
            </div>
        @endif

        <a href="{{ !empty($returnTo) ? $returnTo : route('points.index') }}" class="btn-primary w-full text-sm">
            {{ !empty($returnTo)
                ? (app()->getLocale() === 'si' ? 'ආපසු පිටුවට යන්න' : 'Continue Back')
                : (app()->getLocale() === 'si' ? 'ලකුණු පුවරුවට පිවිසෙන්න' : 'View Points Balance') }}
        </a>
    </div>
</div>
@endsection
