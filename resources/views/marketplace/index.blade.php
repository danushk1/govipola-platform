@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $brand = $brand ?? app(\App\Services\BrandManager::class);
    $wordmark = $brand->wordmark($locale);
    $heroBadge = $brand->get('badge', $locale);
    $heroSlogan = $brand->get('slogan', $locale);
    $heroSubline = $brand->get('subline', $locale);
    $ctaSell = $brand->get('cta_sell', $locale);
    $ctaBuy = $brand->get('cta_buy', $locale);
    $produceTileLabel = $brand->get('tile_produce_label', $locale);
    $vehiclesTileLabel = $brand->get('tile_vehicles_label', $locale);
    $produceDesc = $brand->get('category_produce_desc', $locale);
    $vehiclesDesc = $brand->get('category_vehicles_desc', $locale);
    $activeVertical = $activeVertical ?? 'all';
    $allPlaceholder = __('home.search_placeholder_all', ['brand' => $wordmark]);

    // Highlight trailing clause of slogan in brand green when period-delimited (preserving localization)
    $sloganDotPos = mb_strpos($heroSlogan, '. ');
    if ($sloganDotPos !== false) {
        $sloganLead = mb_substr($heroSlogan, 0, $sloganDotPos + 1);
        $sloganAccent = trim(mb_substr($heroSlogan, $sloganDotPos + 1));
    } else {
        $sloganLead = $heroSlogan;
        $sloganAccent = null;
    }
@endphp

@section('title', $brand->get('seo_title', $locale))
@section('meta_description', $brand->get('seo_description', $locale))

@section('content')

    {{-- 1. Panoramic Sunlit Hero Matching Approved Multi-Category Design --}}
    <section
        class="relative overflow-hidden border-b border-emerald-900/10 dark:border-gray-800 bg-cream-100 dark:bg-darkbg-950">
        {{-- Ambient Scenic Field Background with Left Readability Wash --}}
        <img src="{{ asset('images/hero-farmer.jpg') }}" alt="" aria-hidden="true"
            class="pointer-events-none select-none absolute inset-0 h-full w-full object-cover object-right opacity-35 dark:opacity-20">
        <div aria-hidden="true"
            class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#f8fbf8]/95 via-[#f8fbf8]/88 to-emerald-950/15 dark:from-darkbg-950/95 dark:via-darkbg-900/90 dark:to-darkbg-950/75">
        </div>

        <div class="relative mx-auto max-w-7xl px-4 py-8 sm:py-11 sm:px-6 lg:px-8">
            <div class="grid gap-6 lg:grid-cols-12 lg:items-center">
                <div class="relative mx-auto max-w-7xl px-3.5 py-5 sm:py-11 sm:px-6 lg:px-8">
                    <div class="grid gap-4 sm:gap-6 lg:grid-cols-12 lg:items-center">

                        {{-- Hero Left: Single Green Pill Badge, Stylized Slogan, Subline, White Pill Search Bar & CTAs --}}
                        <div class="lg:col-span-7 space-y-5">
                            <div class="lg:col-span-7 space-y-3.5 sm:space-y-5">
                                {{-- Strictly ONE hero badge --}}
                                <span data-hero-badge="primary"
                                    class="inline-flex items-center gap-2 rounded-full bg-primary-700 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm">
                                    class="inline-flex items-center gap-1.5 sm:gap-2 rounded-full bg-primary-700 px-3 py-1 sm:px-3.5 sm:py-1.5 text-[11px] sm:text-xs font-bold text-white shadow-sm">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                                        viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 3v18m0-18c-3.5 0-6 2.5-6 6 0 2.5 1.8 4.6 6 5m0-11c3.5 0 6 2.5 6 6 0 2.5-1.8 4.6-6 5" />
                                    </svg>
                                    <span>{{ $heroBadge }}</span>
                                </span>

                                <div class="space-y-3">
                                    <h1
                                        class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.12] text-gray-900 dark:text-white">
                                        <div class="space-y-2 sm:space-y-3">
                                            <h1
                                                class="text-2xl sm:text-5xl font-extrabold tracking-tight leading-[1.15] text-gray-900 dark:text-white">
                                                @if ($sloganAccent)
                                                    {{ $sloganLead }} <span
                                                        class="text-primary-700 dark:text-emerald-400">{{ $sloganAccent }}</span>
                                                @else
                                                    {{ $heroSlogan }}
                                                @endif
                                            </h1>
                                            <p
                                                class="text-sm sm:text-base font-medium text-gray-700 dark:text-gray-200 max-w-xl leading-relaxed">
                                            <p
                                                class="text-xs sm:text-base font-medium text-gray-700 dark:text-gray-200 max-w-xl leading-relaxed">
                                                {{ $heroSubline }}
                                            </p>
                                        </div>

                                        {{-- Pill Search Bar with Category Selector (All categories / Produce / Vehicles) --}}
                                        <form method="GET" action="{{ route('marketplace.index') }}#harvests"
                                            x-data="heroSearchSelector({
                                                initialVertical: @js($activeVertical),
                                                placeholders: {
                                                    all: @js($allPlaceholder),
                                                    produce: @js(__('home.search_placeholder_produce')),
                                                    vehicles: @js(__('home.search_placeholder_vehicles'))
                                                }
                                            })"
                                            class="flex flex-col sm:flex-row items-stretch sm:items-center gap-1.5 rounded-2xl sm:rounded-full bg-white dark:bg-darkbg-900 p-1.5 border border-gray-200 dark:border-gray-700 shadow-lg max-w-2xl">
                                            class="flex flex-col sm:flex-row items-stretch sm:items-center gap-1.5 rounded-2xl sm:rounded-full bg-white dark:bg-darkbg-900 p-1.5 border border-gray-200 dark:border-gray-700 shadow-md sm:shadow-lg max-w-2xl">
                                            <div class="shrink-0 sm:pl-1">
                                                <label for="hero-vertical-select"
                                                    class="sr-only">{{ __('home.categories') }}</label>
                                                <select id="hero-vertical-select" name="vertical" x-model="selectedVertical"
                                                    class="w-full sm:w-auto min-h-[44px] rounded-xl sm:rounded-full border-0 bg-cream-100/80 dark:bg-darkbg-800 px-3.5 py-2 text-xs sm:text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-primary-600">
                                                    class="w-full sm:w-auto min-h-[40px] sm:min-h-[44px] rounded-xl sm:rounded-full border-0 bg-cream-100/90 dark:bg-darkbg-800 px-3 py-1.5 sm:px-3.5 sm:py-2 text-xs sm:text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-primary-600">
                                                    <option value="all">{{ __('home.all_categories') }}</option>
                                                    <option value="produce">{{ __('home.produce_label') }}</option>
                                                    <option value="vehicles">{{ __('home.vehicles_label') }}</option>
                                                </select>
                                            </div>

                                            <div class="relative flex-1 min-w-0">
                                                <label for="hero-search-input"
                                                    class="sr-only">{{ __('home.search_button') }}</label>
                                                <input id="hero-search-input" type="text" name="q"
                                                    value="{{ $filters['q'] ?? '' }}" :placeholder="currentPlaceholder"
                                                    placeholder="{{ $allPlaceholder }}"
                                                    class="w-full min-h-[44px] rounded-xl sm:rounded-full border-0 bg-transparent px-3.5 py-2 text-sm text-gray-900 dark:text-white placeholder:text-gray-500 focus:ring-0">
                                                <div class="flex items-center gap-1.5 flex-1 min-w-0">
                                                    <div class="relative flex-1 min-w-0">
                                                        <label for="hero-search-input"
                                                            class="sr-only">{{ __('home.search_button') }}</label>
                                                        <input id="hero-search-input" type="text" name="q"
                                                            value="{{ $filters['q'] ?? '' }}"
                                                            :placeholder="currentPlaceholder"
                                                            placeholder="{{ $allPlaceholder }}"
                                                            class="w-full min-h-[44px] rounded-xl sm:rounded-full border-0 bg-transparent px-3 sm:px-3.5 py-2 text-sm text-gray-900 dark:text-white placeholder:text-gray-500 focus:ring-0">
                                                    </div>

                                                    <button type="submit" aria-label="{{ __('home.search_button') }}"
                                                        title="{{ __('home.search_button') }}"
                                                        class="inline-flex items-center justify-center gap-1.5 rounded-xl sm:rounded-full bg-primary-700 hover:bg-primary-800 text-white min-h-[44px] min-w-[44px] px-3.5 font-bold text-sm shadow-sm cursor-pointer shrink-0 transition">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                            stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                                        </svg>
                                                    </button>
                                                </div>

                                                <button type="submit" aria-label="{{ __('home.search_button') }}"
                                                    title="{{ __('home.search_button') }}"
                                                    class="inline-flex items-center justify-center gap-2 rounded-xl sm:rounded-full bg-primary-700 hover:bg-primary-800 text-white min-h-[44px] min-w-[44px] px-5 sm:px-3.5 font-bold text-sm shadow-sm cursor-pointer shrink-0 transition">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                        stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                                    </svg>
                                                    <span class="sm:hidden">{{ __('home.search_button') }}</span>
                                                </button>
                                        </form>

                                        {{-- Primary CTAs --}}
                                        <div class="flex flex-wrap items-center gap-3 pt-1">
                                            {{-- Primary CTAs (Clean 2-column row on mobile, inline flex on desktop) --}}
                                            <div
                                                class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 sm:gap-3 pt-0.5">
                                                @guest
                                                    <a href="{{ route('register', ['intent' => 'selling', 'role' => 'farmer']) }}"
                                                        class="btn-primary !min-h-[44px] !px-6 text-sm font-bold shadow-md">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor"
                                                            stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                            class="btn-primary !min-h-[44px] !px-3 sm:!px-6 text-xs sm:text-sm font-bold shadow-md text-center">
                                                            <svg class="w-4 h-4 shrink-0 hidden sm:inline" fill="none"
                                                                stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                                                                aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                                            </svg>
                                                            <span>{{ $ctaSell }}</span>
                                                            <span class="truncate">{{ $ctaSell }}</span>
                                                    </a>
                                                    <a href="{{ route('register', ['intent' => 'buying', 'role' => 'buyer']) }}"
                                                        class="btn-secondary !min-h-[44px] !px-6 text-sm font-bold !border-primary-700/60 !text-primary-800 dark:!text-emerald-300 shadow-sm">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor"
                                                            stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                            class="btn-secondary !min-h-[44px] !px-3 sm:!px-6 text-xs sm:text-sm font-bold !border-primary-700/60 !text-primary-800 dark:!text-emerald-300 shadow-sm text-center">
                                                            <svg class="w-4 h-4 shrink-0 hidden sm:inline" fill="none"
                                                                stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                                                                aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                                                            </svg>
                                                            <span>{{ $ctaBuy }}</span>
                                                            <span class="truncate">{{ $ctaBuy }}</span>
                                                    </a>
                                                @else
                                                    <a href="{{ auth()->user()->isFarmer() ? route('listings.create') : route('register', ['intent' => 'selling', 'role' => 'farmer']) }}"
                                                        class="btn-primary !min-h-[44px] !px-6 text-sm font-bold shadow-md">
                                                        <span>{{ $ctaSell }}</span>
                                                        class="btn-primary !min-h-[44px] !px-3 sm:!px-6 text-xs sm:text-sm font-bold shadow-md text-center">
                                                        <span class="truncate">{{ $ctaSell }}</span>
                                                    </a>
                                                    <a href="{{ route('bids.my') }}"
                                                        class="btn-secondary !min-h-[44px] !px-6 text-sm font-bold !border-primary-700/60 !text-primary-800 dark:!text-emerald-300 shadow-sm">
                                                        <span>{{ $ctaBuy }}</span>
                                                        class="btn-secondary !min-h-[44px] !px-3 sm:!px-6 text-xs sm:text-sm font-bold !border-primary-700/60 !text-primary-800 dark:!text-emerald-300 shadow-sm text-center">
                                                        <span class="truncate">{{ $ctaBuy }}</span>
                                                    </a>
                                                @endguest
                                            </div>
                                        </div>

                                        {{-- Hero Right: Stacked Full-Bleed Real Photo Cards with High-Contrast Bottom Overlay --}}
                                        <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3.5">
                                            {{-- Hero Right: Compact 2-Column Side-by-Side Photo Tiles on Mobile, Stacked on Desktop --}}
                                            <div class="lg:col-span-5 grid grid-cols-2 lg:grid-cols-1 gap-2.5 sm:gap-3.5">
                                                <a href="{{ route('marketplace.index', ['vertical' => 'produce']) }}#harvests"
                                                    class="group relative overflow-hidden rounded-2xl border-2 border-white/85 dark:border-gray-700 shadow-xl h-40 sm:h-44 block">
                                                    class="group relative overflow-hidden rounded-2xl border-2 border-white/85 dark:border-gray-700 shadow-md sm:shadow-xl h-28 sm:h-44 block">
                                                    <img src="{{ $brand->tileImageUrl('produce') }}"
                                                        alt="{{ $brand->tileAlt('produce', $locale) }}"
                                                        fetchpriority="high"
                                                        class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-500">
                                                    <div
                                                        class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent">
                                                    </div>
                                                    <div
                                                        class="absolute inset-x-0 bottom-0 p-4 flex items-end justify-between gap-2">
                                                        <div>
                                                            <div
                                                                class="text-base font-extrabold text-white drop-shadow-sm">
                                                                {{ $produceTileLabel }}</div>
                                                            <span
                                                                class="text-[11px] font-semibold text-emerald-200">{{ __('home.browse_produce') }}</span>
                                                            <div
                                                                class="absolute inset-x-0 bottom-0 p-2.5 sm:p-4 flex items-end justify-between gap-1.5 sm:gap-2">
                                                                <div class="min-w-0">
                                                                    <div
                                                                        class="text-xs sm:text-base font-extrabold text-white drop-shadow-sm truncate">
                                                                        {{ $produceTileLabel }}</div>
                                                                    <span
                                                                        class="text-[10px] sm:text-[11px] font-semibold text-emerald-200 line-clamp-1">{{ __('home.browse_produce') }}</span>
                                                                </div>
                                                                <span
                                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-gray-900 shadow-md group-hover:bg-primary-700 group-hover:text-white transition"
                                                                    aria-hidden="true">
                                                                    <span
                                                                        class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-full bg-white text-gray-900 text-xs sm:text-base shadow-md group-hover:bg-primary-700 group-hover:text-white transition"
                                                                        aria-hidden="true">
                                                                        &rarr;
                                                                    </span>
                                                            </div>
                                                </a>

                                                <a href="{{ route('marketplace.index', ['vertical' => 'vehicles']) }}#vehicles"
                                                    class="group relative overflow-hidden rounded-2xl border-2 border-white/85 dark:border-gray-700 shadow-xl h-40 sm:h-44 block">
                                                    class="group relative overflow-hidden rounded-2xl border-2 border-white/85 dark:border-gray-700 shadow-md sm:shadow-xl h-28 sm:h-44 block">
                                                    <img src="{{ $brand->tileImageUrl('vehicles') }}"
                                                        alt="{{ $brand->tileAlt('vehicles', $locale) }}"
                                                        class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-500">
                                                    <div
                                                        class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent">
                                                    </div>
                                                    <div
                                                        class="absolute inset-x-0 bottom-0 p-4 flex items-end justify-between gap-2">
                                                        <div>
                                                            <div
                                                                class="text-base font-extrabold text-white drop-shadow-sm">
                                                                {{ $vehiclesTileLabel }}</div>
                                                            <span
                                                                class="text-[11px] font-semibold text-emerald-200">{{ __('home.browse_vehicles') }}</span>
                                                            <div
                                                                class="absolute inset-x-0 bottom-0 p-2.5 sm:p-4 flex items-end justify-between gap-1.5 sm:gap-2">
                                                                <div class="min-w-0">
                                                                    <div
                                                                        class="text-xs sm:text-base font-extrabold text-white drop-shadow-sm truncate">
                                                                        {{ $vehiclesTileLabel }}</div>
                                                                    <span
                                                                        class="text-[10px] sm:text-[11px] font-semibold text-emerald-200 line-clamp-1">{{ __('home.browse_vehicles') }}</span>
                                                                </div>
                                                                <span
                                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-gray-900 shadow-md group-hover:bg-primary-700 group-hover:text-white transition"
                                                                    aria-hidden="true">
                                                                    <span
                                                                        class="flex h-7 w-7 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-full bg-white text-gray-900 text-xs sm:text-base shadow-md group-hover:bg-primary-700 group-hover:text-white transition"
                                                                        aria-hidden="true">
                                                                        &rarr;
                                                                    </span>
                                                            </div>
                                                </a>
                                            </div>
                                        </div>
                                </div>
    </section>

    {{-- 2. Explore Your Marketplace: Emerald Split Category Cards --}}
    <section id="categories" class="mx-auto max-w-7xl px-4 pt-6 sm:pt-8 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-2 mb-4">
            <h2 class="text-lg sm:text-2xl font-extrabold text-gray-900 dark:text-white">
                {{ __('home.explore_marketplace') }}
            </h2>
            <a href="{{ route('marketplace.index') }}#harvests"
                class="inline-flex items-center min-h-[36px] text-xs sm:text-sm font-bold text-primary-700 dark:text-gold-400 hover:underline">
                {{ __('home.view_all') }} &rarr;
            </a>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            {{-- Split Card 1: Vegetables & Fruits --}}
            <div
                class="rounded-2xl overflow-hidden shadow-md bg-[#0e5628] text-white grid grid-cols-12 min-h-[160px] border border-emerald-900/30">
                <div class="col-span-5 relative min-h-[140px]">
                    <img src="{{ $brand->tileImageUrl('produce') }}" alt="{{ $brand->tileAlt('produce', $locale) }}"
                        loading="lazy" class="absolute inset-0 h-full w-full object-cover">
                    <div aria-hidden="true"
                        class="absolute inset-0 bg-gradient-to-r from-transparent via-transparent to-[#0e5628]"></div>
                </div>
                <div
                    class="col-span-7 p-4 sm:p-5 flex flex-col justify-between bg-gradient-to-br from-[#0e5628] to-[#083b1b]">
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-white">{{ $produceTileLabel }}</h3>
                        <div
                            class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-medium text-emerald-100/95">
                            @if ($produceCategories->isNotEmpty())
                                @foreach ($produceCategories as $pCat)
                                    <a href="{{ route('marketplace.index', ['vertical' => 'produce', 'category_slug' => $pCat->slug]) }}#harvests"
                                        class="hover:text-white hover:underline underline-offset-2 py-0.5">
                                        {{ $pCat->localizedName($locale) }}
                                    </a>
                                    @if (!$loop->last)
                                        <span class="text-emerald-300/60" aria-hidden="true">&middot;</span>
                                    @endif
                                @endforeach
                            @else
                                @foreach (['vegetables' => 'Vegetables', 'fruits' => 'Fruits', 'paddy' => 'Paddy', 'other-crops' => 'Other Crops'] as $pSlug => $pLabel)
                                    <a href="{{ route('marketplace.index', ['vertical' => 'produce', 'category_slug' => $pSlug]) }}#harvests"
                                        class="hover:text-white hover:underline underline-offset-2 py-0.5">
                                        {{ $pLabel }}
                                    </a>
                                    @if (!$loop->last)
                                        <span class="text-emerald-300/60" aria-hidden="true">&middot;</span>
                                    @endif
                                @endforeach
                            @endif
                        </div>
                    </div>
                    <div class="pt-3">
                        <a href="{{ route('marketplace.index', ['vertical' => 'produce']) }}#harvests"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-1.5 min-h-[38px] text-xs font-extrabold text-[#0e5628] shadow-sm hover:bg-emerald-50 transition">
                            <span>{{ __('home.browse_all') }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Split Card 2: Vehicles --}}
            <div
                class="rounded-2xl overflow-hidden shadow-md bg-[#0e5628] text-white grid grid-cols-12 min-h-[160px] border border-emerald-900/30">
                <div class="col-span-5 relative min-h-[140px]">
                    <img src="{{ $brand->tileImageUrl('vehicles') }}" alt="{{ $brand->tileAlt('vehicles', $locale) }}"
                        loading="lazy" class="absolute inset-0 h-full w-full object-cover">
                    <div aria-hidden="true"
                        class="absolute inset-0 bg-gradient-to-r from-transparent via-transparent to-[#0e5628]"></div>
                </div>
                <div
                    class="col-span-7 p-4 sm:p-5 flex flex-col justify-between bg-gradient-to-br from-[#0e5628] to-[#083b1b]">
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-white">{{ $vehiclesTileLabel }}</h3>
                        <div
                            class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-medium text-emerald-100/95">
                            @if ($vehicleCategories->isNotEmpty())
                                @foreach ($vehicleCategories as $vCat)
                                    <a href="{{ route('marketplace.index', ['vertical' => 'vehicles', 'category_slug' => $vCat->slug]) }}#harvests"
                                        class="hover:text-white hover:underline underline-offset-2 py-0.5">
                                        {{ $vCat->localizedName($locale) }}
                                    </a>
                                    @if (!$loop->last)
                                        <span class="text-emerald-300/60" aria-hidden="true">&middot;</span>
                                    @endif
                                @endforeach
                            @else
                                @foreach (['tractors' => __('home.cat_tractors'), 'lorries' => __('home.cat_lorries'), 'pickups' => __('home.cat_pickups'), 'three-wheelers' => __('home.cat_three_wheelers')] as $vSlug => $vLabel)
                                    <a href="{{ route('marketplace.index', ['vertical' => 'vehicles', 'category_slug' => $vSlug]) }}#harvests"
                                        class="hover:text-white hover:underline underline-offset-2 py-0.5">
                                        {{ $vLabel }}
                                    </a>
                                    @if (!$loop->last)
                                        <span class="text-emerald-300/60" aria-hidden="true">&middot;</span>
                                    @endif
                                @endforeach
                            @endif
                        </div>
                    </div>
                    <div class="pt-3">
                        <a href="{{ route('marketplace.index', ['vertical' => 'vehicles']) }}#vehicles"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-1.5 min-h-[38px] text-xs font-extrabold text-[#0e5628] shadow-sm hover:bg-emerald-50 transition">
                            <span>{{ __('home.browse_all') }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Daily Produce Prices Bar (Home & Produce ONLY; hidden when vertical=vehicles) --}}
    @if ($activeVertical !== 'vehicles')
        <x-produce-price-strip :prices="$marketPrices" />
    @endif

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-4">
        <x-ad-slot slot-key="home_top_banner" page-type="home_feed" :crop="$filters['crop'] ?? null" :district="$filters['district'] ?? null" />
    </div>

    {{-- 4. Filter Bar (Desktop + Mobile Bottom Sheet Filters) & Showcase / Paginated Directory --}}
    @php
        $preservedQuery = array_filter(
            [
                'q' => $filters['q'] ?? null,
                'district' => $filters['district'] ?? null,
                'sort' => ($filters['sort'] ?? 'recommended') !== 'recommended' ? $filters['sort'] : null,
            ],
            fn($v) => $v !== null && $v !== '',
        );

        $allCategoriesUrl = route('marketplace.index', $preservedQuery) . '#harvests';
        $produceOnlyUrl =
            route('marketplace.index', array_merge($preservedQuery, ['vertical' => 'produce'])) . '#harvests';
        $vehiclesOnlyUrl =
            route('marketplace.index', array_merge($preservedQuery, ['vertical' => 'vehicles'])) . '#harvests';
    @endphp
    <section id="harvests" class="mx-auto max-w-7xl px-4 pt-5 sm:pt-7 sm:px-6 lg:px-8 space-y-6 overflow-x-clip"
        x-data="mobileFilterSheet()">

        {{-- Responsive Filter Strip Preserving Combined Filters --}}
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200/80 dark:border-gray-800 bg-white dark:bg-darkbg-800 px-4 py-2.5 shadow-xs">
            <div class="flex flex-wrap items-center gap-2">
                {{-- Responsive Filter Strip Preserving Combined Filters (Single scrollable row on mobile) --}}
                <div
                    class="flex items-center justify-between gap-2 sm:gap-3 rounded-2xl border border-gray-200/80 dark:border-gray-800 bg-white dark:bg-darkbg-800 px-3 sm:px-4 py-2 sm:py-2.5 shadow-xs">
                    <div class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto flex-nowrap min-w-0 py-0.5">
                        <a href="{{ $allCategoriesUrl }}"
                            class="inline-flex items-center min-h-[40px] rounded-full px-3.5 py-1 text-xs font-bold transition {{ $activeVertical === 'all' && empty($filters['category_slug']) ? 'bg-primary-700 text-white' : 'bg-cream-100 dark:bg-darkbg-900 text-gray-700 dark:text-gray-200 hover:bg-primary-50' }}">
                            class="inline-flex items-center shrink-0 whitespace-nowrap min-h-[38px] sm:min-h-[40px] rounded-full px-3 sm:px-3.5 py-1 text-xs font-bold transition {{ $activeVertical === 'all' && empty($filters['category_slug']) ? 'bg-primary-700 text-white' : 'bg-cream-100 dark:bg-darkbg-900 text-gray-700 dark:text-gray-200 hover:bg-primary-50' }}">
                            {{ __('home.all_categories') }}
                        </a>
                        <a href="{{ $produceOnlyUrl }}"
                            class="inline-flex items-center min-h-[40px] rounded-full px-3.5 py-1 text-xs font-bold transition {{ $activeVertical === 'produce' ? 'bg-primary-700 text-white' : 'bg-cream-100 dark:bg-darkbg-900 text-gray-700 dark:text-gray-200 hover:bg-primary-50' }}">
                            class="inline-flex items-center shrink-0 whitespace-nowrap min-h-[38px] sm:min-h-[40px] rounded-full px-3 sm:px-3.5 py-1 text-xs font-bold transition {{ $activeVertical === 'produce' ? 'bg-primary-700 text-white' : 'bg-cream-100 dark:bg-darkbg-900 text-gray-700 dark:text-gray-200 hover:bg-primary-50' }}">
                            {{ __('home.produce_label') }}
                        </a>
                        <a href="{{ $vehiclesOnlyUrl }}"
                            class="inline-flex items-center min-h-[40px] rounded-full px-3.5 py-1 text-xs font-bold transition {{ $activeVertical === 'vehicles' ? 'bg-primary-700 text-white' : 'bg-cream-100 dark:bg-darkbg-900 text-gray-700 dark:text-gray-200 hover:bg-primary-50' }}">
                            class="inline-flex items-center shrink-0 whitespace-nowrap min-h-[38px] sm:min-h-[40px] rounded-full px-3 sm:px-3.5 py-1 text-xs font-bold transition {{ $activeVertical === 'vehicles' ? 'bg-primary-700 text-white' : 'bg-cream-100 dark:bg-darkbg-900 text-gray-700 dark:text-gray-200 hover:bg-primary-50' }}">
                            {{ __('home.vehicles_label') }}
                        </a>
                    </div>

                    <form method="GET" action="{{ route('marketplace.index') }}#harvests"
                        class="hidden md:flex flex-wrap items-center gap-2">
                        <input type="hidden" name="vertical" value="{{ $activeVertical }}">
                        @if (!empty($filters['q']))
                            <input type="hidden" name="q" value="{{ $filters['q'] }}">
                        @endif

                        <label for="desktop-category-filter" class="sr-only">{{ __('home.categories') }}</label>
                        <select id="desktop-category-filter" name="category_slug" @change="submitOnChange($event)"
                            class="min-h-[40px] rounded-xl border border-gray-200 dark:border-gray-700 bg-cream-100 dark:bg-darkbg-900 px-3 py-1.5 text-xs font-semibold text-gray-800 dark:text-gray-200">
                            <option value="">{{ __('home.all_categories') }}</option>
                            @if ($activeVertical !== 'vehicles')
                                @foreach ($produceCategories as $pCat)
                                    <option value="{{ $pCat->slug }}" @selected(($filters['category_slug'] ?? '') === $pCat->slug)>
                                        {{ $pCat->localizedName($locale) }}
                                    </option>
                                @endforeach
                            @endif
                            @if ($activeVertical !== 'produce')
                                @foreach ($vehicleCategories as $vCat)
                                    <option value="{{ $vCat->slug }}" @selected(($filters['category_slug'] ?? '') === $vCat->slug)>
                                        {{ $vCat->localizedName($locale) }}
                                    </option>
                                @endforeach
                            @endif
                        </select>

                        <label for="desktop-district-filter" class="sr-only">District</label>
                        <select id="desktop-district-filter" name="district" @change="submitOnChange($event)"
                            class="min-h-[40px] rounded-xl border border-gray-200 dark:border-gray-700 bg-cream-100 dark:bg-darkbg-900 px-3 py-1.5 text-xs font-semibold text-gray-800 dark:text-gray-200">
                            <option value="">All Districts</option>
                            @foreach ($districts as $dist)
                                <option value="{{ $dist->name_en }}" @selected(($filters['district'] ?? '') === $dist->name_en)>
                                    {{ $locale === 'si' ? ($dist->name_si ?: $dist->name_en) : ($locale === 'ta' ? ($dist->name_ta ?: $dist->name_en) : $dist->name_en) }}
                                </option>
                            @endforeach
                        </select>

                        <label for="desktop-sort-filter" class="sr-only">Sort</label>
                        <select id="desktop-sort-filter" name="sort" @change="submitOnChange($event)"
                            class="min-h-[40px] rounded-xl border border-gray-200 dark:border-gray-700 bg-cream-100 dark:bg-darkbg-900 px-3 py-1.5 text-xs font-semibold text-gray-800 dark:text-gray-200">
                            <option value="recommended" @selected(($filters['sort'] ?? 'recommended') === 'recommended')>Recommended</option>
                            <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest</option>
                            <option value="ending_soon" @selected(($filters['sort'] ?? '') === 'ending_soon')>Ending Soon</option>
                            <option value="most_bids" @selected(($filters['sort'] ?? '') === 'most_bids')>
                                {{ app()->getLocale() === 'si' ? 'වැඩිම මිල යෝජනා' : 'Most Offers' }}</option>
                        </select>

                        <button type="submit"
                            class="btn-primary !min-h-[40px] !px-4 !py-1.5 text-xs font-bold cursor-pointer">
                            {{ __('home.apply_filters') }}
                        </button>
                    </form>

                    <button type="button" @click="openSheet()"
                        class="md:hidden inline-flex items-center gap-1.5 min-h-[44px] rounded-xl border border-gray-300 dark:border-gray-700 bg-cream-100 dark:bg-darkbg-900 px-4 py-2 text-xs font-bold text-gray-800 dark:text-white cursor-pointer">
                        class="md:hidden shrink-0 inline-flex items-center gap-1.5 min-h-[40px] rounded-xl border border-gray-300 dark:border-gray-700 bg-cream-100 dark:bg-darkbg-900 px-3 py-1.5 text-xs font-bold text-gray-800 dark:text-white cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                        </svg>
                        <span>{{ __('home.filters_button') }}</span>
                    </button>
                </div>

                {{-- Mobile Bottom Sheet Drawer (< 768px) --}}
                <div x-show="open" x-cloak
                    class="md:hidden fixed inset-0 z-50 flex items-end justify-center bg-black/50 backdrop-blur-xs"
                    @keydown.escape.window="closeSheet()">
                    <div @click.outside="closeSheet()"
                        class="w-full max-w-lg rounded-t-3xl bg-white dark:bg-darkbg-900 border-t border-gray-200 dark:border-gray-700 p-5 pb-8 shadow-2xl space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-extrabold text-gray-900 dark:text-white">
                                {{ __('home.filters_button') }}</h3>
                            <button type="button" @click="closeSheet()"
                                class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-full bg-gray-100 dark:bg-darkbg-800 text-gray-600 dark:text-gray-300 cursor-pointer"
                                aria-label="Close filters">
                                ✕
                            </button>
                        </div>

                        <form method="GET" action="{{ route('marketplace.index') }}#harvests" class="space-y-3">
                            @if (!empty($filters['q']))
                                <input type="hidden" name="q" value="{{ $filters['q'] }}">
                            @endif
                            <div>
                                <label for="mobile-vertical-filter"
                                    class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('home.categories') }}</label>
                                <select id="mobile-vertical-filter" name="vertical"
                                    class="w-full min-h-[44px] rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-3 py-2 text-sm text-gray-900 dark:text-white">
                                    <option value="all" @selected($activeVertical === 'all')>{{ __('home.all_categories') }}
                                    </option>
                                    <option value="produce" @selected($activeVertical === 'produce')>{{ __('home.produce_label') }}
                                    </option>
                                    <option value="vehicles" @selected($activeVertical === 'vehicles')>
                                        {{ __('home.vehicles_label') }}</option>
                                </select>
                            </div>

                            <div>
                                <label for="mobile-category-filter"
                                    class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Sub-category</label>
                                <select id="mobile-category-filter" name="category_slug"
                                    class="w-full min-h-[44px] rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-3 py-2 text-sm text-gray-900 dark:text-white">
                                    <option value="">{{ __('home.all_categories') }}</option>
                                    @foreach ($produceCategories as $pCat)
                                        <option value="{{ $pCat->slug }}" @selected(($filters['category_slug'] ?? '') === $pCat->slug)>
                                            {{ $pCat->localizedName($locale) }}</option>
                                    @endforeach
                                    @foreach ($vehicleCategories as $vCat)
                                        <option value="{{ $vCat->slug }}" @selected(($filters['category_slug'] ?? '') === $vCat->slug)>
                                            {{ $vCat->localizedName($locale) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="mobile-district-filter"
                                    class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">District</label>
                                <select id="mobile-district-filter" name="district"
                                    class="w-full min-h-[44px] rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-3 py-2 text-sm text-gray-900 dark:text-white">
                                    <option value="">All Districts</option>
                                    @foreach ($districts as $dist)
                                        <option value="{{ $dist->name_en }}" @selected(($filters['district'] ?? '') === $dist->name_en)>
                                            {{ $locale === 'si' ? ($dist->name_si ?: $dist->name_en) : ($locale === 'ta' ? ($dist->name_ta ?: $dist->name_en) : $dist->name_en) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="mobile-sort-filter"
                                    class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Sort</label>
                                <select id="mobile-sort-filter" name="sort"
                                    class="w-full min-h-[44px] rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-3 py-2 text-sm text-gray-900 dark:text-white">
                                    <option value="recommended" @selected(($filters['sort'] ?? 'recommended') === 'recommended')>Recommended</option>
                                    <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest</option>
                                    <option value="ending_soon" @selected(($filters['sort'] ?? '') === 'ending_soon')>Ending Soon</option>
                                    <option value="most_bids" @selected(($filters['sort'] ?? '') === 'most_bids')>
                                        {{ app()->getLocale() === 'si' ? 'වැඩිම මිල යෝජනා' : 'Most Offers' }}</option>
                                </select>
                            </div>

                            <div class="flex items-center gap-3 pt-2">
                                <a href="{{ route('marketplace.index') }}"
                                    class="btn-secondary flex-1 !min-h-[44px] text-xs font-bold">
                                    {{ __('home.clear_filters') }}
                                </a>
                                <button type="submit"
                                    class="btn-primary flex-1 !min-h-[44px] text-xs font-bold cursor-pointer">
                                    {{ __('home.apply_filters') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                @if ($hasActiveFilter ?? false)
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-lg sm:text-2xl font-extrabold text-gray-900 dark:text-white">
                                @if ($activeVertical === 'vehicles')
                                    {{ __('home.latest_vehicles') }}
                                @elseif ($activeVertical === 'produce')
                                    {{ __('home.latest_produce') }}
                                @else
                                    {{ __('home.all_categories') }}
                                @endif
                                @if (!empty($filters['district']))
                                    <span class="text-sm font-semibold text-primary-700 dark:text-emerald-300">·
                                        {{ $filters['district'] }}</span>
                                @endif
                                <span
                                    class="ml-1 rounded-full bg-primary-50 dark:bg-primary-950/60 border border-primary-200 dark:border-primary-800 px-2.5 py-0.5 text-xs font-bold text-primary-800 dark:text-emerald-300">
                                    {{ $listings->total() }}
                                </span>
                            </h2>
                            <a href="{{ route('marketplace.index') }}"
                                class="inline-flex items-center min-h-[44px] text-xs font-bold text-red-700 dark:text-red-400 hover:underline">
                                {{ __('home.clear_filters') }}
                            </a>
                        </div>

                        @if ($listings->isEmpty())
                            <x-empty-state icon="" :title="$activeVertical === 'vehicles' ? __('home.empty_vehicles_title') : __('home.empty_produce_title')" :description="$activeVertical === 'vehicles' ? __('home.empty_vehicles_desc') : __('home.empty_produce_desc')" :actionUrl="route('marketplace.index')"
                                :actionLabel="__('home.browse_all')" />
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
                                    @foreach ($listings as $item)
                                        @if ($item->isVehicle())
                                            <x-vehicle-card :listing="$item" />
                                        @else
                                            <x-listing-card :listing="$item" />
                                        @endif
                                        <x-ad-slot slot-key="home_native_feed" page-type="home_feed" :index="$loop->iteration"
                                            :crop="$filters['crop'] ?? null" :district="$filters['district'] ?? null" />
                                    @endforeach
                                </div>
                                <div class="pt-4">{{ $listings->withQueryString()->links() }}</div>
                        @endif
                    </div>
                @else
                    {{-- Side-by-Side Latest Produce & Latest Vehicles Showcase Matching Image 1 --}}
                    <div class="grid gap-6 lg:grid-cols-12 items-start">
                        {{-- Left Column: Latest Produce --}}
                        <div class="lg:col-span-6 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h2
                                    class="inline-flex items-center gap-2 text-lg sm:text-xl font-extrabold text-gray-900 dark:text-white">
                                    <span
                                        class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/50 text-primary-700 dark:text-emerald-300">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 3v18m0-18c-3.5 0-6 2.5-6 6 0 2.5 1.8 4.6 6 5m0-11c3.5 0 6 2.5 6 6 0 2.5-1.8 4.6-6 5" />
                                        </svg>
                                    </span>
                                    <span>{{ __('home.latest_produce') }}</span>
                                </h2>
                                <a href="{{ route('marketplace.index', ['vertical' => 'produce']) }}#harvests"
                                    class="inline-flex items-center min-h-[36px] text-xs font-bold text-primary-700 dark:text-gold-400 hover:underline">
                                    {{ __('home.view_all') }} &rarr;
                                </a>
                            </div>

                            @if ($latestProduce->isEmpty())
                                <x-empty-state icon="" :title="__('home.empty_produce_title')" :description="__('home.empty_produce_desc')" />
                            @else
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="grid grid-cols-2 gap-2.5 sm:gap-3.5">
                                        @foreach ($latestProduce->take(4) as $produceItem)
                                            <x-listing-card :listing="$produceItem" />
                                            <x-ad-slot slot-key="home_native_feed" page-type="home_feed"
                                                :index="$loop->iteration" :crop="$filters['crop'] ?? null" :district="$filters['district'] ?? null" />
                                        @endforeach
                                    </div>
                            @endif
                        </div>

                        {{-- Right Column: Latest Vehicles --}}
                        <div id="vehicles" class="lg:col-span-6 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h2
                                    class="inline-flex items-center gap-2 text-lg sm:text-xl font-extrabold text-gray-900 dark:text-white">
                                    <span
                                        class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/50 text-primary-700 dark:text-emerald-300">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                                        </svg>
                                    </span>
                                    <span>{{ __('home.latest_vehicles') }}</span>
                                </h2>
                                <a href="{{ route('marketplace.index', ['vertical' => 'vehicles']) }}#harvests"
                                    class="inline-flex items-center min-h-[36px] text-xs font-bold text-primary-700 dark:text-gold-400 hover:underline">
                                    {{ __('home.view_all') }} &rarr;
                                </a>
                            </div>

                            @if ($latestVehicles->isEmpty())
                                <x-empty-state icon="" :title="__('home.empty_vehicles_title')" :description="__('home.empty_vehicles_desc')" />
                            @else
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="grid grid-cols-2 gap-2.5 sm:gap-3.5">
                                        @foreach ($latestVehicles->take(4) as $vehicleItem)
                                            <x-vehicle-card :listing="$vehicleItem" />
                                        @endforeach
                                    </div>
                            @endif
                        </div>
                    </div>

                    {{-- Paginated Full Marketplace Directory (All Categories Scroll Below Showcase) --}}
                    @if ($listings->isNotEmpty())
                        <div id="all-listings" class="pt-6 border-t border-gray-200/80 dark:border-gray-800 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-lg sm:text-2xl font-extrabold text-gray-900 dark:text-white">
                                    {{ __('home.all_categories') }}
                                    <span
                                        class="ml-1 rounded-full bg-primary-50 dark:bg-primary-950/60 border border-primary-200 dark:border-primary-800 px-2.5 py-0.5 text-xs font-bold text-primary-800 dark:text-emerald-300">
                                        {{ $listings->total() }}
                                    </span>
                                </h2>
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                    Showing {{ $listings->firstItem() ?? 0 }}&ndash;{{ $listings->lastItem() ?? 0 }} of
                                    {{ $listings->total() }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
                                    @foreach ($listings as $item)
                                        @if ($item->isVehicle())
                                            <x-vehicle-card :listing="$item" />
                                        @else
                                            <x-listing-card :listing="$item" />
                                        @endif
                                    @endforeach
                                </div>

                                @if ($listings->hasPages())
                                    <div class="pt-2">{{ $listings->fragment('all-listings')->links() }}</div>
                                @endif
                            </div>
                    @endif
                @endif

                <x-ad-slot slot-key="listing_sidebar_card" page-type="home_feed" :crop="$filters['crop'] ?? null" :district="$filters['district'] ?? null" />
    </section>

    {{-- 5. Horizontal "How It Works" Mint Banner Strip (Matching Image 1) --}}
    <section id="how-it-works" class="mx-auto max-w-7xl px-4 pt-8 sm:pt-10 sm:px-6 lg:px-8">
        <div
            class="rounded-2xl bg-[#eaf4ec] dark:bg-darkbg-800 border border-emerald-200/80 dark:border-gray-700 px-5 py-5 sm:px-7 flex flex-col lg:flex-row lg:items-center justify-between gap-5 shadow-xs">
            <div class="shrink-0 max-w-xs">
                <h2 class="text-base sm:text-lg font-extrabold text-gray-900 dark:text-white">
                    {{ __('home.how_it_works', ['brand' => $wordmark]) }}
                </h2>
                <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5">
                    {{ $heroSubline }}
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3 lg:flex lg:items-center lg:gap-5 flex-1 justify-end">
                <div class="flex items-center gap-3">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white dark:bg-darkbg-900 text-primary-700 dark:text-emerald-400 shadow-xs border border-emerald-200 dark:border-gray-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-gray-900 dark:text-white">
                            {{ __('home.how_step_1_title') }}</div>
                        <p class="text-[11px] text-gray-600 dark:text-gray-300 line-clamp-1">
                            {{ __('home.how_step_1_desc') }}</p>
                    </div>
                </div>

                <span class="hidden lg:inline text-primary-700/60 dark:text-emerald-400 font-bold"
                    aria-hidden="true">&rarr;</span>

                <div class="flex items-center gap-3">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white dark:bg-darkbg-900 text-primary-700 dark:text-emerald-400 shadow-xs border border-emerald-200 dark:border-gray-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-gray-900 dark:text-white">
                            {{ __('home.how_step_2_title') }}</div>
                        <p class="text-[11px] text-gray-600 dark:text-gray-300 line-clamp-1">
                            {{ __('home.how_step_2_desc') }}</p>
                    </div>
                </div>

                <span class="hidden lg:inline text-primary-700/60 dark:text-emerald-400 font-bold"
                    aria-hidden="true">&rarr;</span>

                <div class="flex items-center gap-3">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white dark:bg-darkbg-900 text-primary-700 dark:text-emerald-400 shadow-xs border border-emerald-200 dark:border-gray-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-gray-900 dark:text-white">
                            {{ __('home.how_step_3_title') }}</div>
                        <p class="text-[11px] text-gray-600 dark:text-gray-300 line-clamp-1">
                            {{ __('home.how_step_3_desc') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <template id="gv-card-skeleton-template">
        <div
            class="animate-pulse rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-darkbg-800 p-4 space-y-3">
            <div class="aspect-[16/10] w-full rounded-xl bg-gray-200 dark:bg-gray-700"></div>
            <div class="h-4 w-2/3 rounded bg-gray-200 dark:bg-gray-700"></div>
            <div class="h-3 w-1/2 rounded bg-gray-200 dark:bg-gray-700"></div>
            <div class="h-10 w-full rounded-xl bg-gray-200 dark:bg-gray-700"></div>
        </div>
    </template>
@endsection
