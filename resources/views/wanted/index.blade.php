@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $isTa = $locale === 'ta';
    $currency = \App\Support\LocaleHelper::currency($locale);
@endphp

@section('title', $isEn ? 'Wanted Board — Govipola' : ($isTa ? 'தேவை பலகை — Govipola' : 'තොග ඉල්ලීම් (Wanted Board) — Govipola'))

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
            <div>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/10 px-3 py-1 text-xs font-bold text-amber-600 dark:text-gold-400 border border-amber-500/20 mb-2">
                    📢 {{ $isEn ? 'Direct Buyer Demand' : ($isTa ? 'நேரடி வாங்குபவர் தேவை' : 'ගැනුම්කරුවන්ගේ සෘජු ඉල්ලුම') }}
                </span>
                <h1 class="text-3xl font-extrabold font-display text-gray-900 dark:text-white">
                    {{ $isEn ? 'Buyer Wanted Board' : ($isTa ? 'வாங்குபவர் தேவை பலகை' : 'තොග ඉල්ලීම් පුවරුව (Wanted Board)') }}
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ $isEn
                        ? 'Browse bulk harvest requests posted by buyers and submit direct supply offers.'
                        : 'ගැනුම්කරුවන්ට අවශ්‍ය අස්වනු ප්‍රමාණ පරීක්ෂා කර ගොවි මහත්වරුන්ට සෘජුවම මිල ඉදිරිපත් කළ හැක.' }}
                </p>
            </div>

            <div>
                <a href="{{ route('wanted.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-primary-700 px-5 py-3 text-sm font-bold text-white shadow-lg hover:bg-primary-800 transition">
                    ➕ {{ $isEn ? 'Post Wanted Request' : ($isTa ? 'புதிய தேவை இடுக' : 'නව තොග ඉල්ලීමක් පළ කරන්න') }}
                </a>
            </div>
        </div>

        <!-- Active Requests Grid -->
        @if ($requests->isEmpty())
            <x-empty-state icon="📢"
                :title="$isEn ? 'No open buyer requests right now' : 'දැනට විවෘත තොග ඉල්ලීම් නොමැත'"
                :description="$isEn ? 'Post your crop requirement and receive direct supply offers from farmers.' : 'ඔබට අවශ්‍ය කෘෂි අස්වැන්න පිළිබඳ ඉල්ලීමක් පළ කර ගොවි මහතුන්ගෙන් සෘජු මිල ගණන් ලබාගන්න.'"
                :actionUrl="route('wanted.create')"
                :actionLabel="$isEn ? '+ Post Wanted Request' : '➕ නව තොග ඉල්ලීමක් පළ කරන්න'" />
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($requests as $req)
                    <div
                        class="rounded-2xl bg-white dark:bg-darkbg-900 border border-gray-100 dark:border-gray-800 p-6 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span
                                    class="rounded-lg bg-primary-50 dark:bg-primary-950/60 px-3 py-1 text-xs font-bold text-primary-700 dark:text-gold-400">
                                    📍 {{ \App\Support\LocaleHelper::district($req->district) }}
                                </span>
                                <span class="text-xs text-gray-400 font-medium">
                                    {{ $isEn ? 'Needed by:' : 'අවශ්‍ය දිනය:' }} {{ $req->needed_by->format('Y-m-d') }}
                                </span>
                            </div>
                            <h3 class="text-xl font-bold font-display text-gray-900 dark:text-white mb-2">
                                {{ $req->localizedCropName($locale) }}
                            </h3>
                            <p class="text-sm text-gray-600 dark:text-gray-300 mb-2">
                                {{ $isEn ? 'Quantity Needed:' : 'අවශ්‍ය ප්‍රමාණය:' }} <strong
                                    class="font-bold text-primary-700 dark:text-gold-400">{{ number_format((float) $req->quantity_kg, 0) }}
                                    kg</strong>
                            </p>
                            @if ($req->target_price_per_kg)
                                <p class="text-xs text-gray-500 mb-4">
                                    {{ $isEn ? 'Target Price:' : 'බලාපොරොත්තු වන මිල:' }} <strong>{{ $currency }}
                                        {{ number_format((float) $req->target_price_per_kg, 2) }}/kg</strong>
                                </p>
                            @endif
                        </div>
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between">
                            <span class="text-xs text-gray-400">
                                {{ $isEn ? 'Offers:' : 'දීමනා:' }} {{ $req->offers()->count() }}
                            </span>
                            <a href="{{ route('wanted.show', $req) }}"
                                class="rounded-lg bg-primary-700 px-4 py-2 text-xs font-bold text-white hover:bg-primary-800 transition">
                                {{ $isEn ? 'Details & Offers →' : 'විස්තර සහ දීමනා →' }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
@endsection
