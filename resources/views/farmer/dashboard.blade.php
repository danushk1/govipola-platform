@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $currency = \App\Support\LocaleHelper::currency($locale);
@endphp

@section('title', $isEn ? 'Farmer Management Desk' : 'ගොවි කළමනාකරණ පුවරුව (Farmer Desk)')

@section('content')
<x-sidebar-shell role="farmer">
<div class="space-y-6" x-data="{ reportBidId: null, reportListingSlug: null, boostListingId: null, listingFilter: 'all' }">
    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="rounded-md bg-harvest-100 dark:bg-harvest-950/60 px-2.5 py-1 text-xs font-bold text-harvest-800 dark:text-harvest-300">
                    👨‍🌾 {{ __('common.nav.farmer_dashboard') }}
                </span>
            </div>
            <h1 class="mt-2 font-display text-xl sm:text-3xl font-extrabold text-soil-900 dark:text-white">
                {{ $isEn ? 'Harvests & Incoming Offers' : 'අස්වනු සහ මිල යෝජනා කළමනාකරණය' }}
            </h1>
            <p class="hidden sm:block mt-1 text-sm text-soil-600 dark:text-mist-300">
                {{ $isEn
                    ? 'Review offer counts, top offer prices, buyer phone numbers, and approve deals easily.'
                    : 'ලැබී ඇති මිල යෝජනා ගණන, ඉහළම මිල, ගැණුම්කරුවන්ගේ දුරකථන අංක සහ මිල යෝජනා අනුමත කිරීම පහසුවෙන් මෙතැනින් සිදුකරන්න.' }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <a href="{{ route('bids.my', ['tab' => 'received']) }}" class="btn-secondary !text-xs !py-2 !px-3 !min-h-[38px] font-bold">
                📊 {{ $isEn ? 'All Offers' : 'සියලු මිල යෝජනා' }}
            </a>
            <a href="{{ route('points.index') }}" class="btn-secondary !text-xs !py-2 !px-3 !min-h-[38px] font-bold">
                🪙 {{ $pointsBalance }}
            </a>
            <a href="{{ route('listings.create') }}" class="btn-primary !text-xs !py-2 !px-3.5 !min-h-[38px] font-bold">
                + {{ __('common.nav.create_listing') }}
            </a>
        </div>
    </div>

    {{-- Quick Incoming Bids KPI Strip --}}
    <div class="mt-4 sm:mt-6 grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
        <div class="rounded-2xl bg-gradient-to-br from-emerald-50 to-green-100/70 dark:from-emerald-950/50 dark:to-emerald-900/30 p-3 sm:p-4 border border-emerald-300 dark:border-emerald-700 shadow-sm">
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">📩 {{ $isEn ? 'Active Offers' : 'සක්‍රිය මිල යෝජනා' }}</p>
            <p class="mt-0.5 sm:mt-1 font-display text-xl sm:text-3xl font-black text-emerald-700 dark:text-emerald-400">{{ $totalIncomingActiveBids }}</p>
            <p class="hidden sm:block text-[11px] text-emerald-800/80 dark:text-emerald-300/80">{{ $isEn ? 'Ready for review' : 'අනුමැතිය සඳහා සූදානම්' }}</p>
        </div>
        <div class="rounded-2xl bg-white dark:bg-soil-900/90 p-3 sm:p-4 border border-amber-300 dark:border-amber-700/70 shadow-sm">
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">🔔 {{ $isEn ? 'With Offers' : 'මිල යෝජනා ඇති' }}</p>
            <p class="mt-0.5 sm:mt-1 font-display text-xl sm:text-3xl font-black text-amber-600 dark:text-gold-400">{{ $listingsWithActiveBidsCount }}</p>
            <p class="hidden sm:block text-[11px] text-soil-500 dark:text-mist-400">{{ $isEn ? 'Waiting action' : 'පරීක්ෂා කිරීමට' }}</p>
        </div>
        <div class="rounded-2xl bg-white dark:bg-soil-900/90 p-3 sm:p-4 border border-soil-200 dark:border-soil-800 shadow-sm">
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-soil-500 dark:text-mist-400">✅ {{ $isEn ? 'Won Deals' : 'අනුමත ගනුදෙනු' }}</p>
            <p class="mt-0.5 sm:mt-1 font-display text-xl sm:text-3xl font-black text-soil-900 dark:text-white">{{ $totalWonDeals }}</p>
            <p class="hidden sm:block text-[11px] text-soil-500 dark:text-mist-400">{{ $isEn ? 'Completed sales' : 'සාර්ථක අලෙවි' }}</p>
        </div>
        <div class="rounded-2xl bg-white dark:bg-soil-900/90 p-3 sm:p-4 border border-soil-200 dark:border-soil-800 shadow-sm">
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-soil-500 dark:text-mist-400">🌱 {{ $isEn ? 'Open' : 'විවෘත' }}</p>
            <p class="mt-0.5 sm:mt-1 font-display text-xl sm:text-3xl font-black text-soil-900 dark:text-white">{{ $openCount }}</p>
            <p class="hidden sm:block text-[11px] text-soil-500 dark:text-mist-400">{{ $isEn ? 'Total:' : 'මුළු:' }} {{ $listings->count() }}</p>
        </div>
    </div>

    {{-- Slots Meter & Points Overview Box --}}
    <div class="mt-4 sm:mt-8 overflow-hidden rounded-2xl bg-gradient-to-br from-soil-900 via-soil-950 to-harvest-950 p-4 sm:p-6 text-white shadow-xl ring-1 ring-white/10">
        <div class="grid gap-6 md:grid-cols-12 md:items-center">
            <div class="md:col-span-7">
                <div class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-harvest-400 animate-pulse"></span>
                    <h2 class="font-display text-lg font-bold text-harvest-300">
                        {{ $isEn ? 'Free Active Slots Meter' : 'නොමිලේ හිමිවන සක්‍රිය දැන්වීම් (Free Slots Meter)' }}
                    </h2>
                </div>
                <p class="mt-1 text-xs sm:text-sm text-mist-200">
                    {{ $isEn ? 'Free Slots Used:' : 'නොමිලේ දැන්වීම්:' }} <strong class="text-white">{{ $freeUsed }} / {{ $freeSlotsMax }}</strong> · {{ $isEn ? 'Paid Extra Slots:' : 'අමතර ගෙවූ Slots:' }} <strong class="text-gold-300">{{ $extraSlots }}</strong> · {{ $isEn ? 'Open Listings:' : 'සක්‍රිය දැන්වීම්:' }} <strong class="text-white">{{ $openCount }}</strong>
                </p>

                {{-- Progress Bar --}}
                <div class="mt-4">
                    <div class="flex justify-between text-xs text-mist-300 mb-1">
                        <span>{{ $isEn ? 'Free Quota' : 'නොමිලේ කෝටාව' }}</span>
                        <span>{{ min(100, round(($freeUsed / $freeSlotsMax) * 100)) }}% {{ $isEn ? 'Used' : 'පිරී ඇත' }}</span>
                    </div>
                    <div class="h-3 w-full overflow-hidden rounded-full bg-white/10 p-0.5">
                        <div class="h-full rounded-full bg-gradient-to-r from-harvest-500 to-emerald-400 transition-all duration-500"
                             style="width: {{ min(100, ($freeUsed / $freeSlotsMax) * 100) }}%"></div>
                    </div>
                </div>

                @if($farmer->shop_slug)
                    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs text-mist-300">
                        <span>{{ $isEn ? 'Your Digital Farm Shop:' : 'ඔබේ ඩිජිටල් සාප්පුව:' }}</span>
                        <a href="{{ route('shop.show', $farmer->shop_slug) }}" target="_blank" class="font-mono text-harvest-300 underline decoration-harvest-400/50 hover:text-white">
                            {{ url('/shop/' . $farmer->shop_slug) }}
                        </a>
                    </div>
                @endif
            </div>

            <div class="md:col-span-5 md:border-l md:border-white/10 md:pl-6">
                <div class="rounded-xl bg-white/5 p-4 backdrop-blur border border-white/5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs uppercase tracking-wider text-mist-300">{{ $isEn ? 'Balance' : 'ශේෂය (Balance)' }}</span>
                        <span class="rounded bg-gold-400/20 px-2 py-0.5 text-xs font-bold text-gold-300 border border-gold-400/30">
                            {{ $pointsBalance }} {{ __('points.label') }}
                        </span>
                    </div>
                    <p class="mt-2 text-xs text-mist-200">
                        {{ $isEn
                            ? "Once the 2 free slots are full, each extra listing costs {$extraSlotCost} Points (Rs. 200)."
                            : "නොමිලේ Slots 2 පිරී ගිය පසු සෑම අමතර දැන්වීමකටම {$extraSlotCost} Points (රු. 200) ක් අයවේ." }}
                    </p>
                    <div class="mt-3 flex items-center gap-2">
                        <a href="{{ route('points.index') }}" class="btn-primary w-full !py-2 !text-xs font-bold text-center">
                            {{ __('points.buy_points') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Listings & Unmasked Bids --}}
    <div class="mt-10 space-y-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-display text-xl sm:text-2xl font-bold text-soil-900 dark:text-white">
                {{ $isEn ? 'Your Harvests' : 'ඔබේ අස්වනු දැන්වීම් (Your Harvests)' }}
            </h2>
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar sm:flex-wrap pb-1 sm:pb-0">
                <button type="button" @click="listingFilter = 'all'"
                        :class="listingFilter === 'all' ? 'bg-soil-900 text-white dark:bg-harvest-600' : 'bg-white dark:bg-soil-900 text-soil-700 dark:text-mist-300 border border-soil-200 dark:border-soil-700'"
                        class="shrink-0 rounded-full px-3 py-1.5 text-xs font-bold transition cursor-pointer">
                    {{ $isEn ? 'All' : 'සියල්ල' }} ({{ $listings->count() }})
                </button>
                <button type="button" @click="listingFilter = 'has_bids'"
                        :class="listingFilter === 'has_bids' ? 'bg-emerald-700 text-white' : 'bg-white dark:bg-soil-900 text-soil-700 dark:text-mist-300 border border-soil-200 dark:border-soil-700'"
                        class="shrink-0 rounded-full px-3 py-1.5 text-xs font-bold transition cursor-pointer">
                    📩 {{ $isEn ? 'With Offers' : 'මිල යෝජනා ඇති' }} ({{ $listingsWithActiveBidsCount }})
                </button>
                <button type="button" @click="listingFilter = 'open'"
                        :class="listingFilter === 'open' ? 'bg-soil-900 text-white dark:bg-harvest-600' : 'bg-white dark:bg-soil-900 text-soil-700 dark:text-mist-300 border border-soil-200 dark:border-soil-700'"
                        class="shrink-0 rounded-full px-3 py-1.5 text-xs font-bold transition cursor-pointer">
                    🟢 {{ $isEn ? 'Open' : 'විවෘත' }} ({{ $openCount }})
                </button>
                <button type="button" @click="listingFilter = 'completed'"
                        :class="listingFilter === 'completed' ? 'bg-soil-900 text-white dark:bg-harvest-600' : 'bg-white dark:bg-soil-900 text-soil-700 dark:text-mist-300 border border-soil-200 dark:border-soil-700'"
                        class="shrink-0 rounded-full px-3 py-1.5 text-xs font-bold transition cursor-pointer">
                    📁 {{ $isEn ? 'Closed' : 'අවසන්' }}
                </button>
            </div>
        </div>

        @forelse($listings as $listing)
            @php
                $board = $biddingService->buildLeaderboard($listing, $farmer);
                $activeBidsCount = count($board);
                $topBidPrice = $board[0]['bid_amount_per_kg'] ?? null;
                $wonBids = $listing->bids->where('status', 'won');
                $pastBids = $listing->bids->whereIn('status', ['lost', 'rejected_fake', 'cancelled']);
            @endphp
            <article x-show="listingFilter === 'all' || (listingFilter === 'has_bids' && {{ $activeBidsCount > 0 && $listing->isOpen() ? 'true' : 'false' }}) || (listingFilter === 'open' && {{ $listing->isOpen() ? 'true' : 'false' }}) || (listingFilter === 'completed' && {{ !$listing->isOpen() ? 'true' : 'false' }})"
                     class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 {{ $activeBidsCount > 0 && $listing->isOpen() ? 'ring-emerald-400/70' : 'ring-soil-900/5' }} dark:bg-soil-900/90 dark:ring-white/10">
                {{-- Listing Header --}}
                <div class="border-b border-soil-100 bg-soil-50/50 p-4 sm:p-5 dark:border-soil-800 dark:bg-soil-800/40">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                <span class="rounded px-2 py-0.5 uppercase tracking-wider {{ $listing->isOpen() ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-soil-200 text-soil-700 dark:bg-soil-700 dark:text-mist-300' }}">
                                    {{ $listing->status }}
                                </span>
                                <span class="text-soil-500 dark:text-mist-400">·</span>
                                <span class="text-soil-600 dark:text-mist-300">{{ $listing->district }} ({{ $listing->city }})</span>
                                @if($listing->used_paid_slot)
                                    <span class="rounded bg-gold-100 dark:bg-gold-950/60 px-2 py-0.5 text-[10px] font-bold text-gold-800 dark:text-gold-300">
                                        🪙 Paid Extra Slot
                                    </span>
                                @endif
                                @if($listing->isBoosted())
                                    <span class="rounded bg-amber-500/20 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300">
                                        ⚡ Boosted ({{ $listing->boost_ends_at->diffForHumans() }})
                                    </span>
                                @endif
                                @if($listing->isFeatured())
                                    <span class="rounded bg-gold-400/20 px-2 py-0.5 text-[10px] font-bold text-gold-700 dark:text-gold-300">
                                        ★ Featured
                                    </span>
                                @endif
                                @if($listing->isUrgent())
                                    <span class="rounded bg-red-500/20 px-2 py-0.5 text-[10px] font-bold text-red-700 dark:text-red-300 animate-pulse">
                                        ⏳ Urgent
                                    </span>
                                @endif
                            </div>
                            <h3 class="mt-1 font-display text-lg sm:text-xl font-bold text-soil-900 dark:text-white">
                                <a href="{{ route('listings.show', $listing) }}" class="hover:text-harvest-600 dark:hover:text-harvest-400">
                                    {{ $listing->localizedCropName($locale) }}
                                </a>
                            </h3>
                            <p class="mt-1 text-xs text-soil-600 dark:text-mist-300">
                                {{ $isEn ? 'Available:' : 'ඉතිරි ප්‍රමාණය:' }} <strong class="text-soil-900 dark:text-white">{{ number_format((float)$listing->available_quantity_kg, 0) }} kg</strong> / {{ $isEn ? 'Total:' : 'මුළු තොගය:' }} {{ number_format((float)$listing->total_quantity_kg, 0) }} kg ·
                                {{ $listing->isFullOnly() ? ($isEn ? 'Full lot only' : 'සම්පූර්ණ තොගය පමණි') : ($isEn ? 'Partial offers allowed' : 'කොටස් වශයෙන් මිල යෝජනා යොමු කළ හැක') }}
                                @if($listing->min_order_kg > 0) ({{ $isEn ? 'Min:' : 'අවම:' }} {{ number_format((float)$listing->min_order_kg, 0) }} kg) @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('listings.show', $listing) }}" class="btn-secondary !py-1.5 !px-3 !text-xs font-semibold">
                                {{ $isEn ? 'View Page' : 'පිටුව බලන්න' }}
                            </a>
                            @if($listing->isOpen())
                                <button type="button" @click="boostListingId = '{{ $listing->id }}'" class="rounded-xl border border-gold-300 bg-gold-50 px-3 py-1.5 text-xs font-bold text-gold-800 hover:bg-gold-100 dark:border-gold-800 dark:bg-gold-950/40 dark:text-gold-300 cursor-pointer">
                                    ⚡ Boost
                                </button>
                                @if(!$listing->isFeatured())
                                    <form method="POST" action="{{ route('listings.feature', $listing) }}" @submit="if (!confirm('{{ $isEn ? 'Feature this listing for 7 days for 25 Points?' : 'මෙම දැන්වීම දින 7ක් සඳහා Featured කිරීමට ලකුණු 25ක් (Points) වැයවේ. ඉදිරියට යන්නද?' }}')) $event.preventDefault()">
                                        @csrf
                                        <button type="submit" class="rounded-xl border border-soil-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-soil-700 hover:bg-soil-100 dark:border-soil-700 dark:bg-soil-800 dark:text-mist-200 cursor-pointer">
                                            ★ Feature (25p)
                                        </button>
                                    </form>
                                @endif
                                @if(!$listing->isUrgent())
                                    <form method="POST" action="{{ route('listings.urgent', $listing) }}" @submit="if (!confirm('{{ $isEn ? 'Add Urgent badge for 15 Points?' : 'දැන්වීමට Urgent ලාංඡනය එක්කිරීමට ලකුණු 15ක් (Points) වැයවේ. ඉදිරියට යන්නද?' }}')) $event.preventDefault()">
                                        @csrf
                                        <button type="submit" class="rounded-xl border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 dark:border-red-900/40 dark:bg-red-950/40 dark:text-red-300 cursor-pointer">
                                            ⏳ Urgent (15p)
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('listings.close', $listing) }}" @submit="if (!confirm('{{ $isEn ? 'Close this listing? Remaining active offers will be closed and accepted price stays private.' : 'මෙම දැන්වීම අවසන් කිරීමට ඔබට විශ්වාසද? ඉතිරි සියලු සක්‍රිය මිල යෝජනා අවසන් වන අතර අනුමත මිල කිසිවෙකුට හෙළි නොවේ.' }}')) $event.preventDefault()">
                                    @csrf
                                    <button type="submit" class="rounded-xl border border-red-300 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100 dark:border-red-800 dark:bg-red-950/40 dark:text-red-400 cursor-pointer">
                                        {{ $isEn ? 'Close Listing' : 'දැන්වීම අවසන් කරන්න' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if($listing->isOpen() && isset($bumpStates[$listing->id]))
                        <x-listing-bump-panel :listing="$listing" :bump-state="$bumpStates[$listing->id]" />
                    @endif
                </div>

                {{-- Unmasked Bids Table & Mobile Cards --}}
                <div class="p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="font-display text-sm font-bold uppercase tracking-wider text-soil-800 dark:text-mist-200">
                                {{ $isEn ? 'Unmasked Offers Leaderboard' : 'ගැණුම්කරුවන්ගේ සත්‍ය මිල යෝජනා (Unmasked Offers)' }}
                            </h4>
                            <span class="rounded bg-harvest-100 dark:bg-harvest-950/60 px-2 py-0.5 text-[10px] font-bold text-harvest-800 dark:text-harvest-300">
                                {{ $isEn ? 'Visible to you only' : 'රහස්‍ය තොරතුරු ඔබ වෙනුවෙන් පමණි' }}
                            </span>
                        </div>
                        @if($activeBidsCount > 0)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-900 dark:text-gold-400 border border-amber-300 dark:border-amber-700 px-3 py-0.5 text-xs font-extrabold">
                                📩 {{ $isEn ? "{$activeBidsCount} Active Offer(s)" : "සක්‍රිය මිල යෝජනා {$activeBidsCount} ක් ලැබී ඇත" }} @if($topBidPrice) · #1: {{ $currency }} {{ number_format((float)$topBidPrice, 2) }}/kg @endif
                            </span>
                        @else
                            <span class="text-xs text-soil-500 dark:text-mist-400">
                                {{ $isEn ? '0 offers' : '0 මිල යෝජනා' }}
                            </span>
                        @endif
                    </div>

                    {{-- Mobile Friendly Cards (visible < md) --}}
                    <div class="grid gap-3 md:hidden mb-2">
                        @forelse($board as $row)
                            <div class="rounded-xl border p-3.5 space-y-2.5 {{ $row['rank'] === 1 ? 'border-amber-400 bg-amber-50/40 dark:border-amber-700 dark:bg-amber-950/20' : 'border-soil-200 dark:border-soil-700' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full {{ $row['rank'] === 1 ? 'bg-gold-500 text-soil-950 font-extrabold' : 'bg-soil-200 dark:bg-soil-700 text-soil-800 dark:text-white' }} text-xs font-bold">
                                            #{{ $row['rank'] }}
                                        </span>
                                        <div>
                                            <span class="font-bold text-sm text-soil-900 dark:text-white">{{ $row['buyer_display'] }}</span>
                                            <span class="block text-[11px] text-soil-500 dark:text-mist-400">{{ $row['city'] ?? '-' }}</span>
                                        </div>
                                    </div>
                                    <span class="font-mono font-extrabold text-sm text-emerald-700 dark:text-gold-400">
                                        {{ $row['bid_amount_display'] }}/kg
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center justify-between text-xs text-soil-700 dark:text-mist-200 gap-2">
                                    <span>📦 {{ number_format($row['requested_quantity_kg'], 0) }} kg · {{ $isEn ? 'Total:' : 'මුළු:' }} <strong>{{ $currency }} {{ number_format($row['total_value'] ?? 0, 2) }}</strong></span>
                                    @if(!empty($row['phone']))
                                        <a href="tel:{{ $row['phone'] }}" class="font-mono font-bold text-harvest-600 dark:text-harvest-400 underline">📞 {{ $row['phone'] }}</a>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 pt-1">
                                    @if($row['can_accept'] && $listing->isOpen())
                                        <form method="POST" action="{{ route('bids.accept', [$listing, $row['bid_id']]) }}" class="flex-1" @submit="if (!confirm('{{ $isEn ? 'Accept this offer and allocate ' . number_format($row['requested_quantity_kg'], 0) . ' kg?' : 'මෙම මිල යෝජනාව පිළිගැනීමට ඔබට විශ්වාසද?' }}')) $event.preventDefault()">
                                            @csrf
                                            <button type="submit" class="w-full rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700 shadow-sm cursor-pointer">
                                                ✓ {{ $isEn ? 'Approve' : 'පිළිගන්න (Approve)' }}
                                            </button>
                                        </form>
                                    @endif
                                    <button type="button" class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-100 dark:border-red-900/40 dark:bg-red-950/40 dark:text-red-400 cursor-pointer"
                                            @click="reportBidId = '{{ $row['bid_id'] }}'; reportListingSlug = '{{ $listing->id }}'">
                                        {{ $isEn ? 'Reject / Report' : 'ප්‍රතික්ෂේප/වාර්තා' }}
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-soil-500 dark:text-mist-400">
                                {{ $isEn ? 'No offers submitted on this harvest yet.' : 'මෙම දැන්වීම සඳහා තවමත් මිල යෝජනා ලැබී නොමැත.' }}
                            </p>
                        @endforelse
                    </div>

                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full min-w-[700px] text-left text-xs sm:text-sm">
                            <thead class="bg-soil-100/60 dark:bg-soil-800/60 text-soil-600 dark:text-mist-300 text-[11px] uppercase tracking-wider">
                                <tr>
                                    <th class="py-2.5 px-3 rounded-l-lg">{{ $isEn ? 'Rank' : 'ශ්‍රේණිය' }}</th>
                                    <th class="py-2.5 px-3">{{ $isEn ? 'Buyer' : 'ගැණුම්කරු' }}</th>
                                    <th class="py-2.5 px-3">{{ $isEn ? 'City' : 'නගරය' }}</th>
                                    <th class="py-2.5 px-3">{{ $isEn ? 'Phone' : 'දුරකථන අංකය' }}</th>
                                    <th class="py-2.5 px-3">{{ $isEn ? 'Qty (kg)' : 'ඉල්ලූ ප්‍රමාණය' }}</th>
                                    <th class="py-2.5 px-3">{{ $isEn ? "Price ({$currency}/kg)" : 'මිල (රු/kg)' }}</th>
                                    <th class="py-2.5 px-3">{{ $isEn ? 'Total Value' : 'මුළු වටිනාකම' }}</th>
                                    <th class="py-2.5 px-3 rounded-r-lg text-right">{{ $isEn ? 'Action' : 'ක්‍රියාමාර්ග' }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-soil-100 dark:divide-soil-800">
                                @forelse($board as $row)
                                    <tr class="hover:bg-soil-50/50 dark:hover:bg-soil-800/30">
                                        <td class="py-3 px-3 font-display font-bold">
                                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full {{ $row['rank'] === 1 ? 'bg-gold-500 text-soil-950 font-extrabold' : 'bg-soil-200 dark:bg-soil-700 text-soil-800 dark:text-white' }} text-xs">
                                                #{{ $row['rank'] }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 font-semibold text-soil-900 dark:text-white">
                                            {{ $row['buyer_display'] }}
                                        </td>
                                        <td class="py-3 px-3 text-soil-600 dark:text-mist-300">
                                            {{ $row['city'] ?? '-' }}
                                        </td>
                                        <td class="py-3 px-3 font-mono font-bold text-harvest-600 dark:text-harvest-400">
                                            @if(!empty($row['phone']))
                                                <a href="tel:{{ $row['phone'] }}" class="hover:underline">📞 {{ $row['phone'] }}</a>
                                            @else
                                                {{ $isEn ? 'Hidden' : 'සඟවා ඇත' }}
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 font-medium">
                                            {{ number_format($row['requested_quantity_kg'], 0) }} kg
                                        </td>
                                        <td class="py-3 px-3 font-bold text-soil-900 dark:text-white">
                                            {{ $row['bid_amount_display'] }}
                                        </td>
                                        <td class="py-3 px-3 font-mono text-soil-700 dark:text-mist-200">
                                            {{ $currency }} {{ number_format($row['total_value'] ?? 0, 2) }}
                                        </td>
                                        <td class="py-3 px-3 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                @if($row['can_accept'] && $listing->isOpen())
                                                    <form method="POST" action="{{ route('bids.accept', [$listing, $row['bid_id']]) }}" @submit="if (!confirm('{{ $isEn ? 'Accept this offer and allocate ' . number_format($row['requested_quantity_kg'], 0) . ' kg?' : 'මෙම මිල යෝජනාව පිළිගැනීමට ඔබට විශ්වාසද?' }}')) $event.preventDefault()">
                                                        @csrf
                                                        <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 shadow-sm cursor-pointer">
                                                            ✓ {{ $isEn ? 'Approve' : 'පිළිගන්න (Approve)' }}
                                                        </button>
                                                    </form>
                                                @endif
                                                <button type="button" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-100 dark:border-red-900/40 dark:bg-red-950/40 dark:text-red-400 cursor-pointer"
                                                        @click="reportBidId = '{{ $row['bid_id'] }}'; reportListingSlug = '{{ $listing->id }}'">
                                                    {{ $isEn ? 'Reject / Report' : 'ප්‍රතික්ෂේප/වාර්තා' }}
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-6 text-center text-xs text-soil-500 dark:text-mist-400">
                                            {{ $isEn ? 'No offers submitted on this harvest yet.' : 'මෙම දැන්වීම සඳහා තවමත් මිල යෝජනා ලැබී නොමැත.' }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Won Deals block --}}
                    @if($wonBids->isNotEmpty())
                        <div class="mt-6 rounded-xl bg-emerald-50/70 p-4 border border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-900/50">
                            <h5 class="text-xs font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300 flex items-center gap-1.5">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                {{ $isEn ? 'Won Deals (Contact Buyer Directly)' : 'පිළිගත් ගනුදෙනු (Won Deals - සෘජුව සම්බන්ධ කරගන්න)' }}
                            </h5>
                            <div class="mt-3 space-y-2">
                                @foreach($wonBids as $won)
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-white p-3 text-xs shadow-sm dark:bg-soil-900 border border-emerald-100 dark:border-emerald-900/30">
                                        <div class="flex items-center gap-3">
                                            <span class="font-bold text-soil-900 dark:text-white">{{ $won->buyer?->name ?? 'Buyer' }}</span>
                                            @if($won->buyer?->phone)
                                                <a href="tel:{{ $won->buyer->phone }}" class="font-mono text-emerald-600 dark:text-emerald-400 font-bold underline">📞 {{ $won->buyer->phone }}</a>
                                            @endif
                                            <span class="text-soil-500 dark:text-mist-400">({{ $won->buyer?->city ?? 'City' }})</span>
                                        </div>
                                        <div class="flex items-center gap-4">
                                            <span class="font-semibold">{{ number_format((float)$won->requested_quantity_kg, 0) }} kg @ {{ $currency }} {{ number_format((float)$won->bid_amount_per_kg, 2) }}</span>
                                            <span class="font-mono font-bold text-soil-900 dark:text-white">{{ $currency }} {{ number_format((float)($won->requested_quantity_kg * $won->bid_amount_per_kg), 2) }}</span>
                                            <button type="button" class="text-red-500 hover:text-red-700 underline text-[11px] cursor-pointer"
                                                    @click="reportBidId = '{{ $won->id }}'; reportListingSlug = '{{ $listing->id }}'">
                                                {{ $isEn ? 'Report' : 'වාර්තා කරන්න' }}
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Past Lost / Rejected Bids History --}}
                    @if($pastBids->isNotEmpty())
                        <div x-data="{ openHistory: false }" class="mt-4 pt-3 border-t border-soil-100 dark:border-soil-800">
                            <button type="button" @click="openHistory = !openHistory" class="text-xs font-bold text-soil-600 dark:text-mist-300 hover:text-soil-900 dark:hover:text-white cursor-pointer">
                                <span x-text="openHistory ? '▾' : '▸'">▸</span> {{ $isEn ? "Past / Closed Offers ({$pastBids->count()})" : "පෙර / ප්‍රතික්ෂේප හෝ අවසන් කළ මිල යෝජනා ({$pastBids->count()})" }}
                            </button>
                            <div x-show="openHistory" x-cloak class="mt-2 space-y-1.5">
                                @foreach($pastBids as $past)
                                    <div class="flex flex-wrap items-center justify-between rounded-lg bg-soil-50 dark:bg-soil-800/50 px-3 py-2 text-xs text-soil-700 dark:text-mist-300">
                                        <span>{{ $past->buyer?->name ?? 'Buyer' }} · {{ number_format((float)$past->requested_quantity_kg, 0) }} kg @ {{ $currency }} {{ number_format((float)$past->bid_amount_per_kg, 2) }}</span>
                                        <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ $past->status === 'rejected_fake' ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-soil-200 text-soil-700 dark:bg-soil-700 dark:text-mist-300' }}">
                                            {{ strtoupper($past->status) }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-2xl bg-white p-12 text-center shadow-sm ring-1 ring-soil-900/5 dark:bg-soil-900/90 dark:ring-white/10">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-harvest-100 text-harvest-700 dark:bg-harvest-950/60 dark:text-harvest-300">
                    🌱
                </div>
                <h3 class="mt-4 font-display text-lg font-bold text-soil-900 dark:text-white">{{ $isEn ? 'You have not posted any harvests yet' : 'ඔබ තවමත් අස්වනු පළකර නැත' }}</h3>
                <p class="mt-2 text-sm text-soil-600 dark:text-mist-300">
                    {{ $isEn ? 'You get 2 free active listings. Post your first harvest to start receiving price offers.' : 'ඔබට නොමිලේ දැන්වීම් 2 ක් හිමිවේ. පළමු අස්වනු දැන්වීම පළකර ගැණුම්කරුවන්ගේ මිල යෝජනා ලබාගන්න.' }}
                </p>
                <div class="mt-6">
                    <a href="{{ route('listings.create') }}" class="btn-primary !text-xs font-bold">
                        + {{ $isEn ? 'Post Your First Harvest' : 'පළමු අස්වැන්න පළකරන්න' }}
                    </a>
                </div>
            </div>
        @endforelse
    </div>

    {{-- Report & Reject Modal --}}
    <div x-show="reportBidId" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-soil-950/60 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-soil-900 ring-1 ring-soil-900/10 dark:ring-white/10"
             @click.away="reportBidId = null">
            <h3 class="font-display text-lg font-bold text-soil-900 dark:text-white">{{ $isEn ? 'Reject & Report Buyer' : 'ගැණුම්කරු ප්‍රතික්ෂේප කිරීම සහ වාර්තා කිරීම' }}</h3>
            <p class="mt-1 text-xs text-soil-600 dark:text-mist-300">
                {{ $isEn ? 'Log a strike if this buyer is unreachable or submitted a fake offer.' : 'අදාළ ගැණුම්කරු සම්බන්ධ කරගත නොහැකි නම් හෝ ව්‍යාජ මිල යෝජනාවක් නම් පැමිණිල්ලක් (Strike) සටහන් කරන්න.' }}
            </p>

            <form method="POST" :action="'/listings/' + reportListingSlug + '/bids/' + reportBidId + '/report'" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-soil-700 dark:text-mist-300 mb-1">{{ $isEn ? 'Reason' : 'හේතුව (Reason)' }}</label>
                    <select name="reason" class="input-field !text-xs" required>
                        <option value="unreachable">{{ $isEn ? 'Unreachable by phone' : 'දුරකථනයට ප්‍රතිචාර නොදක්වයි (Unreachable)' }}</option>
                        <option value="fake_bid">{{ $isEn ? 'Fake Offer / Refused purchase' : 'මිලදී ගැනීම ප්‍රතික්ෂේප කරයි / ව්‍යාජ මිල යෝජනාවක්' }}</option>
                        <option value="price_dispute">{{ $isEn ? 'Price dispute' : 'කතාකරගත් මිලට වඩා අඩු මිලක් ඉල්ලයි (Price dispute)' }}</option>
                        <option value="abusive">{{ $isEn ? 'Abusive behavior' : 'නොමනා හැසිරීම (Abusive behavior)' }}</option>
                        <option value="other">{{ $isEn ? 'Other' : 'වෙනත් කරුණක් (Other)' }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-soil-700 dark:text-mist-300 mb-1">{{ $isEn ? 'Description' : 'විස්තරය (Description)' }}</label>
                    <textarea name="details" rows="3" class="input-field !text-xs" placeholder="{{ $isEn ? 'Briefly describe the issue...' : 'සිදුවූ දෙය කෙටියෙන් සඳහන් කරන්න…' }}"></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" class="btn-secondary !py-2 !text-xs" @click="reportBidId = null">{{ $isEn ? 'Cancel' : 'අවලංගු කරන්න' }}</button>
                    <button type="submit" class="btn-danger !py-2 !text-xs font-bold">{{ $isEn ? 'Reject & Report' : 'ප්‍රතික්ෂේප කර වාර්තා කරන්න' }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Boost Modal --}}
    <div x-show="boostListingId" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-soil-950/60 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-soil-900 ring-1 ring-soil-900/10 dark:ring-white/10"
             @click.away="boostListingId = null">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-xl">⚡</span>
                    <h3 class="font-display text-lg font-bold text-soil-900 dark:text-white">{{ $isEn ? 'Boost Harvest Listing' : 'අස්වනු දැන්වීම Boost කරන්න' }}</h3>
                </div>
                <button type="button" @click="boostListingId = null" class="text-soil-400 hover:text-soil-600 cursor-pointer">✕</button>
            </div>
            <p class="mt-1 text-xs text-soil-600 dark:text-mist-300">
                {{ $isEn ? 'Boosted harvests appear at the top of marketplace search results (Tier 1 Boosted).' : 'Boost කළ දැන්වීම් වෙළඳපොළ සෙවුම් ප්‍රතිඵලවල ඉහළින්ම ප්‍රදර්ශනය කෙරේ (Tier 1 Boosted).' }}
            </p>

            <form method="POST" :action="'/farmer/listings/' + boostListingId + '/boost'" class="mt-5 space-y-3">
                @csrf
                <div class="space-y-2">
                    <label class="flex cursor-pointer items-center justify-between rounded-xl border border-soil-200 p-3.5 hover:border-gold-400 dark:border-soil-700">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="tier" value="6h" checked class="text-gold-500 focus:ring-gold-500">
                            <div>
                                <span class="block text-xs font-bold text-soil-900 dark:text-white">{{ $isEn ? '6-Hour Boost' : 'පැය 6 Boost' }}</span>
                                <span class="block text-[11px] text-soil-500 dark:text-mist-400">{{ $isEn ? 'Quick sale priority' : 'ක්ෂණික අලෙවිය සඳහා' }}</span>
                            </div>
                        </div>
                        <span class="rounded bg-gold-100 dark:bg-gold-950/60 px-2 py-0.5 text-xs font-mono font-bold text-gold-800 dark:text-gold-300">
                            15 {{ __('points.label') }}
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-center justify-between rounded-xl border border-soil-200 p-3.5 hover:border-gold-400 dark:border-soil-700">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="tier" value="24h" class="text-gold-500 focus:ring-gold-500">
                            <div>
                                <span class="block text-xs font-bold text-soil-900 dark:text-white">{{ $isEn ? '24-Hour Boost (1 Day)' : 'පැය 24 Boost (දින 1)' }}</span>
                                <span class="block text-[11px] text-soil-500 dark:text-mist-400">{{ $isEn ? 'Full-day top placement' : 'පූර්ණ දින ප්‍රමුඛතාවය' }}</span>
                            </div>
                        </div>
                        <span class="rounded bg-gold-100 dark:bg-gold-950/60 px-2 py-0.5 text-xs font-mono font-bold text-gold-800 dark:text-gold-300">
                            30 {{ __('points.label') }}
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-center justify-between rounded-xl border border-soil-200 p-3.5 hover:border-gold-400 dark:border-soil-700">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="tier" value="48h" class="text-gold-500 focus:ring-gold-500">
                            <div>
                                <span class="block text-xs font-bold text-soil-900 dark:text-white">{{ $isEn ? '48-Hour Boost (2 Days)' : 'පැය 48 Boost (දින 2)' }}</span>
                                <span class="block text-[11px] text-soil-500 dark:text-mist-400">{{ $isEn ? 'Maximum buyer reach' : 'උපරිම ගැනුම්කරු ආකර්ෂණය' }}</span>
                            </div>
                        </div>
                        <span class="rounded bg-gold-100 dark:bg-gold-950/60 px-2 py-0.5 text-xs font-mono font-bold text-gold-800 dark:text-gold-300">
                            50 {{ __('points.label') }}
                        </span>
                    </label>
                </div>

                <div class="mt-4 flex items-center justify-between pt-2">
                    <span class="text-xs text-soil-500 dark:text-mist-400">{{ $isEn ? 'Balance:' : 'ඔබ සතු ශේෂය:' }} <strong class="text-soil-900 dark:text-white">{{ $pointsBalance }} {{ __('points.label') }}</strong></span>
                    <button type="submit" class="btn-primary !py-2 !px-5 !text-xs font-bold">
                        {{ $isEn ? 'Activate Boost' : 'Boost සක්‍රිය කරන්න' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-sidebar-shell>
@endsection
