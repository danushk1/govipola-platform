@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $currency = \App\Support\LocaleHelper::currency($locale);
    $cropTitle = $wantedRequest->localizedCropName($locale);
@endphp

@section('title', ($isEn ? "Wanted: {$cropTitle}" : "තොග ඉල්ලීම: {$cropTitle}") . ' — Govipola')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <a href="{{ route('wanted.index') }}" class="text-xs font-bold text-primary-700 dark:text-gold-400 hover:underline">
            ← {{ $isEn ? 'Back to Wanted Board' : 'තොග ඉල්ලීම් පුවරුව වෙත' }}
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl bg-green-500/10 border border-green-500/20 p-4 text-xs font-bold text-green-700 mb-6">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl bg-red-500/10 border border-red-500/20 p-4 text-xs font-bold text-red-600 mb-6">
            {{ session('error') }}
        </div>
    @endif

    <!-- Request Details Card -->
    <div class="rounded-3xl bg-white dark:bg-darkbg-900 border border-gray-100 dark:border-gray-800 p-6 sm:p-8 shadow-sm mb-8">
        <div class="flex items-center justify-between mb-4">
            <span class="rounded-full bg-primary-100 dark:bg-primary-950/60 px-3.5 py-1 text-xs font-bold text-primary-800 dark:text-gold-400">
                📍 {{ \App\Support\LocaleHelper::district($wantedRequest->district) }}
            </span>
            <span class="text-xs font-bold px-3 py-1 rounded-full {{ $wantedRequest->status === 'open' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                {{ $isEn ? 'Status:' : 'තත්ත්වය:' }} {{ strtoupper($wantedRequest->status) }}
            </span>
        </div>

        <h1 class="text-2xl sm:text-3xl font-extrabold font-display text-gray-900 dark:text-white mb-4">
            {{ $cropTitle }} ({{ number_format((float)$wantedRequest->quantity_kg, 0) }} kg)
        </h1>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 py-4 border-y border-gray-100 dark:border-gray-800 text-xs">
            <div>
                <span class="text-gray-400 block">{{ $isEn ? 'Buyer:' : 'ගැනුම්කරු:' }}</span>
                <strong class="text-gray-800 dark:text-gray-200">{{ $wantedRequest->buyer?->maskedName() }}</strong>
            </div>
            <div>
                <span class="text-gray-400 block">{{ $isEn ? 'Needed By:' : 'අවශ්‍ය දිනය:' }}</span>
                <strong class="text-gray-800 dark:text-gray-200">{{ $wantedRequest->needed_by->format('Y-m-d') }}</strong>
            </div>
            <div>
                <span class="text-gray-400 block">{{ $isEn ? 'Target Price:' : 'බලාපොරොත්තු වන මිල:' }}</span>
                <strong class="text-primary-700 dark:text-gold-400">
                    {{ $wantedRequest->target_price_per_kg ? $currency . ' ' . number_format((float)$wantedRequest->target_price_per_kg, 2) . '/kg' : ($isEn ? 'Open' : 'විවෘතයි') }}
                </strong>
            </div>
        </div>

        @if($wantedRequest->notes)
            <div class="mt-4 text-xs text-gray-600 dark:text-gray-300">
                <span class="font-bold text-gray-700 dark:text-gray-200 block mb-1">{{ $isEn ? 'Special Notes:' : 'විශේෂ සටහන්:' }}</span>
                {{ $wantedRequest->notes }}
            </div>
        @endif
    </div>

    <!-- Farmer Offer Submission Form -->
    @auth
        @if(auth()->user()->isFarmer() && $wantedRequest->status === 'open')
            <div class="rounded-3xl bg-harvest-500/10 border border-harvest-500/20 p-6 sm:p-8 shadow-sm mb-8">
                <h3 class="text-lg font-bold font-display text-gray-900 dark:text-white mb-2">
                    👨‍🌾 {{ $isEn ? 'Submit Farmer Supply Offer' : 'ගොවි මහතාගේ මිල සහ ප්‍රමාණ දීමනාව ඉදිරිපත් කරන්න' }}
                </h3>
                <p class="text-xs text-gray-500 mb-6">
                    {{ $isEn ? 'Phone numbers of both parties are revealed once the buyer accepts your offer.' : 'ගැනුම්කරු මෙම දීමනාව පිළිගත් පසු දෙපාර්ශවයේම දුරකථන අංක හුවමාරු වේ.' }}
                </p>

                <form method="POST" action="{{ route('wanted.offers.store', $wantedRequest) }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">{{ $isEn ? 'Available Quantity (kg) *' : 'ඔබට සැපයිය හැකි ප්‍රමාණය (kg) *' }}</label>
                            <input type="number" step="any" name="offered_quantity_kg" value="{{ old('offered_quantity_kg', $wantedRequest->quantity_kg) }}" required
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-primary-700">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">{{ $isEn ? "Your Offer Price ({$currency} / kg) *" : "ඔබේ මිල ({$currency} / kg) *" }}</label>
                            <input type="number" step="any" name="offered_price_per_kg" value="{{ old('offered_price_per_kg') }}" required placeholder="{{ $isEn ? 'e.g. 175.00' : 'උදා: 175.00' }}"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-primary-700">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">{{ $isEn ? 'Message (Phone numbers not allowed)' : 'පණිවිඩය (දුරකථන අංක ඇතුළත් කිරීම තහනම්)' }}</label>
                        <textarea name="message" rows="2" placeholder="{{ $isEn ? 'Harvest quality, transport options...' : 'අස්වැන්නේ තත්ත්වය, ප්‍රවාහන විස්තර...' }}"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-primary-700">{{ old('message') }}</textarea>
                    </div>

                    <button type="submit" class="rounded-xl bg-primary-700 px-6 py-3 text-xs font-bold text-white hover:bg-primary-800 shadow transition">
                        {{ $isEn ? 'Submit Offer' : 'දීමනාව ඉදිරිපත් කරන්න' }}
                    </button>
                </form>
            </div>
        @endif
    @endauth

    <!-- Offers List -->
    <div class="rounded-3xl bg-white dark:bg-darkbg-900 border border-gray-100 dark:border-gray-800 p-6 sm:p-8 shadow-sm">
        <h3 class="text-lg font-bold font-display text-gray-900 dark:text-white mb-6">
            {{ $isEn ? "Received Offers ({$wantedRequest->offers->count()})" : "ලැබී ඇති දීමනා ({$wantedRequest->offers->count()})" }}
        </h3>

        @if($wantedRequest->offers->isEmpty())
            <p class="text-xs text-gray-500 text-center py-6">{{ $isEn ? 'No offers submitted yet.' : 'තවමත් කිසිදු දීමනාවක් ලැබී නොමැත.' }}</p>
        @else
            <div class="space-y-4">
                @foreach($wantedRequest->offers as $offer)
                    <div class="rounded-2xl border border-gray-100 dark:border-gray-800 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 {{ $offer->status === 'accepted' ? 'bg-green-500/10 border-green-500/30' : '' }}">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-sm font-bold text-gray-900 dark:text-white">
                                    👨‍🌾 {{ $offer->farmer?->shop_name ?: $offer->farmer?->name }}
                                </span>
                                @if($offer->farmer?->isVerifiedFarmer())
                                    <span class="text-xs font-bold text-green-700 bg-green-100 dark:bg-green-950 px-2 py-0.5 rounded-full">✓ Verified</span>
                                @endif
                                <span class="text-xs text-gray-400">({{ $offer->farmer?->district }})</span>
                            </div>

                            <p class="text-xs text-gray-600 dark:text-gray-300">
                                {{ $isEn ? 'Qty:' : 'ප්‍රමාණය:' }} <strong>{{ number_format((float)$offer->offered_quantity_kg, 0) }} kg</strong> · 
                                {{ $isEn ? 'Price:' : 'මිල:' }} <strong class="text-primary-700 dark:text-gold-400">{{ $currency }} {{ number_format((float)$offer->offered_price_per_kg, 2) }}/kg</strong>
                            </p>

                            @if($offer->message)
                                <p class="text-xs text-gray-500 mt-1 italic">"{{ $offer->message }}"</p>
                            @endif

                            @if($offer->status === 'accepted')
                                <div class="mt-3 p-3 rounded-xl bg-white/80 dark:bg-darkbg-800 text-xs font-bold text-green-800 dark:text-green-300">
                                    📞 {{ $isEn ? 'Farmer Phone:' : 'ගොවි මහතාගේ දුරකථන අංකය:' }} {{ $offer->farmer?->phone }}
                                </div>
                            @endif
                        </div>

                        <div>
                            @auth
                                @if(auth()->id() === $wantedRequest->buyer_id && $wantedRequest->status === 'open' && $offer->status === 'pending')
                                    <form method="POST" action="{{ route('wanted.offers.accept', [$wantedRequest, $offer]) }}">
                                        @csrf
                                        <button class="rounded-xl bg-green-600 hover:bg-green-700 px-4 py-2 text-xs font-bold text-white shadow transition">
                                            ✅ {{ $isEn ? 'Accept Offer' : 'පිළිගන්න (Accept)' }}
                                        </button>
                                    </form>
                                @endif
                            @endauth
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
