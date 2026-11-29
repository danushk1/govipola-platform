@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $isTa = $locale === 'ta';
    $currency = \App\Support\LocaleHelper::currency($locale);
@endphp

@section('title', $isEn ? 'Daily Wholesale Market Prices — Govipola' : ($isTa ? 'தினசரி மொத்த சந்தை விலைகள் — Govipola' : 'දෛනික තොග වෙළඳපොල මිල ගණන් (Daily Market Prices)'))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-primary-800 to-primary-950 rounded-2xl p-6 sm:p-8 text-white shadow-lg mb-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gold-500/20 text-gold-400 text-xs font-semibold uppercase tracking-wider mb-2">
                    📊 {{ $isEn ? 'Official Benchmark Price Guide' : ($isTa ? 'அதிகாரப்பூர்வ விலை வழிகாட்டி' : 'නිල මූලාශ්‍ර මිල මාර්ගෝපදේශය') }}
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    {{ $isEn ? 'Major Economic Center Wholesale Prices' : ($isTa ? 'முக்கிய பொருளாதார மைய மொத்த விலைகள்' : 'ප්‍රධාන ආර්ථික මධ්‍යස්ථාන තොග මිල ගණන්') }}
                </h1>
                <p class="text-white/80 text-sm mt-1 max-w-2xl">
                    {{ $isEn
                        ? 'Check daily wholesale vegetable and fruit price ranges across Dambulla, Meegoda, Pettah, and Keppetipola economic centers.'
                        : ($isTa
                            ? 'தம்புள்ளை, மீகொட மற்றும் முக்கிய மொத்த சந்தைகளின் தினசரி காய்கறி விலைகளைப் பார்க்கவும்.'
                            : 'දඹුල්ල, මීගොඩ ඇතුළු දිවයිනේ ප්‍රධාන තොග වෙළඳපලවල දෛනික එළවළු සහ පලතුරු තොග මිල විචලනයන් සජීවීව පරීක්ෂා කරන්න.') }}
                </p>
            </div>
            <div class="text-xs text-white/70 bg-white/10 rounded-xl p-3 border border-white/15 max-w-xs">
                💡 <strong>{{ $isEn ? 'Tip for Farmers:' : ($isTa ? 'விவசாயிகளுக்கான குறிப்பு:' : 'ගොවි මහතුන් සඳහා උපදෙසක්:') }}</strong>
                {{ $isEn
                    ? 'Use these live wholesale price benchmarks as guidance before accepting or comparing bids.'
                    : 'ඔබේ අස්වැන්න සඳහා අවම ලංසු මිල නියම කිරීමට පෙර මෙම තොග මිල ගණන් පදනම් කරගන්න.' }}
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white dark:bg-darkbg-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 mb-6 shadow-sm">
        <form method="GET" action="{{ route('market-prices.index') }}" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="flex-1 w-full relative">
                <input type="text" name="crop" value="{{ $searchCrop ?? '' }}" 
                       placeholder="{{ $isEn ? 'Search crop (e.g. Carrot, Tomato, Onion)...' : ($isTa ? 'பயிரைத் தேடுங்கள்...' : 'බෝගය සොයන්න (උදා: කැරට්, තක්කාලි, ලූනු)...') }}" 
                       class="input-text w-full text-sm pl-4 pr-10 py-2.5">
            </div>

            <div class="w-full sm:w-64">
                <select name="location" class="input-text w-full text-sm py-2.5" @change="$el.form.submit()">
                    <option value="">{{ $isEn ? 'All Economic Centers' : ($isTa ? 'அனைத்து சந்தைகளும்' : 'සියලු වෙළඳ මධ්‍යස්ථාන') }}</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc }}" {{ ($selectedLocation ?? '') === $loc ? 'selected' : '' }}>
                            {{ $loc }} {{ $isEn ? 'Economic Center' : 'ආර්ථික මධ්‍යස්ථානය' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <button type="submit" class="btn-primary w-full sm:w-auto text-sm py-2.5 px-5">
                    {{ $isEn ? 'Search' : ($isTa ? 'தேடு' : 'සොයන්න') }}
                </button>
                @if(!empty($searchCrop) || !empty($selectedLocation))
                    <a href="{{ route('market-prices.index') }}" class="btn-secondary text-sm py-2.5 px-4 text-center">
                        {{ $isEn ? 'Clear' : ($isTa ? 'அழி' : 'ඉවත් කරන්න') }}
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Prices Grid -->
    @if($prices->isEmpty())
        <div class="text-center py-16 bg-white dark:bg-darkbg-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-8 shadow-sm">
            <span class="text-4xl">🌾</span>
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mt-3">{{ $isEn ? 'No price records found' : 'මිල දත්ත හමු නොවීය' }}</h3>
            <p class="text-gray-500 dark:text-gray-400 text-sm mt-1 max-w-sm mx-auto">
                {{ $isEn ? 'No market prices matched your search. Try another crop or center.' : 'ඔබ සෙවූ නිර්ණායකවලට අදාළව මිල සටහන් වී නොමැත. කරුණාකර වෙනත් බෝගයක් හෝ මධ්‍යස්ථානයක් තෝරන්න.' }}
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach($prices as $price)
                <div class="bg-white dark:bg-darkbg-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 shadow-sm hover:shadow-md transition">
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-50 text-primary-800 dark:bg-primary-900/30 dark:text-primary-300">
                            {{ $price->market_location }}
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            {{ \Carbon\Carbon::parse($price->price_date)->format('Y-m-d') }}
                        </span>
                    </div>

                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">
                        {{ $price->localizedCropName($locale) }}
                    </h3>

                    <div class="bg-gray-50 dark:bg-darkbg-900/50 rounded-lg p-3 border border-gray-100 dark:border-gray-800">
                        <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">
                            {{ $isEn ? 'Wholesale Range (per kg):' : 'තොග මිල පරාසය (Rs/kg):' }}
                        </div>
                        <div class="flex items-baseline justify-between">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-300">
                                {{ $currency }} {{ number_format($price->wholesale_price_min, 2) }}
                            </span>
                            <span class="text-xs text-gray-400">—</span>
                            <span class="text-base font-extrabold text-primary-700 dark:text-primary-400">
                                {{ $currency }} {{ number_format($price->wholesale_price_max, 2) }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3 text-right">
                        <a href="{{ route('marketplace.index', ['crop' => $price->localizedCropName('en')]) }}" 
                           class="text-xs font-semibold text-primary-700 hover:text-primary-800 dark:text-gold-400 dark:hover:underline">
                            {{ $isEn ? 'View Open Harvests' : 'ලංසු තැබූ අස්වනු බලන්න' }} &rarr;
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $prices->links() }}
        </div>
    @endif
</div>
@endsection
