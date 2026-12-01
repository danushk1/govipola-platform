@extends('layouts.app')

@section('title', __('common.nav.my_bids'))

@section('content')
<x-sidebar-shell role="auto">
@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $isTa = $locale === 'ta';
    $currency = \App\Support\LocaleHelper::currency($locale);
@endphp
<div class="space-y-6"
     x-data="{
         tab: '{{ $activeTab }}',
         placedFilter: 'all',
         incomingFilter: 'all',
         reportBidId: null,
         reportListingId: null,
         rateBidId: null,
         rateCropName: ''
     }">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-emerald-100 dark:bg-emerald-950/70 px-2.5 py-1 text-xs font-bold text-emerald-800 dark:text-emerald-300">
                    📊 {{ $isEn ? 'Offers & Approvals Center' : ($isTa ? 'விலை முன்மொழிவு மையம்' : 'මිල යෝජනා සහ අනුමත කිරීම් මධ්‍යස්ථානය') }}
                </span>
            </div>
            <h1 class="mt-2 font-display text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
                {{ $isEn ? 'My Offers & Live Rankings' : ($isTa ? 'எனது விலை முன்மொழிவுகள் & நிலை' : 'මගේ මිල යෝජනා සහ තත්ත්වය') }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-gray-600 dark:text-gray-400">
                {{ $isEn
                    ? 'Track every price offer you submitted, your live ranking (#1, #2...), approved deals & farmer contacts.'
                    : 'ඔබ යොමු කළ මිල යෝජනා කීවෙනි ස්ථානයේද (#1, #2...), ඒවාට කුමක් සිදුවේද සහ අනුමත ගනුදෙනු පහසුවෙන් බලාගන්න.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('marketplace.index') }}" class="btn-secondary !text-xs font-bold">
                🌾 {{ $isEn ? 'Browse Harvests' : 'වෙළඳපොළ බලන්න' }}
            </a>
            @if($isFarmer)
                <a href="{{ route('farmer.dashboard') }}" class="btn-primary !text-xs font-bold">
                    🚜 {{ $isEn ? 'Full Farmer Desk' : 'සම්පූර්ණ ගොවි පුවරුව' }}
                </a>
            @endif
        </div>
    </div>

    {{-- Top Switcher Tabs (Farmers see both Incoming Bids & Placed Bids; Buyers see Placed Bids prominently) --}}
    @if($isFarmer)
        <div class="inline-flex flex-wrap gap-2 rounded-2xl bg-white dark:bg-darkbg-800 p-1.5 shadow-sm border border-gray-200 dark:border-gray-700">
            <button type="button"
                    @click="tab = 'received'"
                    :class="tab === 'received' ? 'bg-primary-800 text-white shadow' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-darkbg-900'"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs sm:text-sm font-bold transition cursor-pointer">
                <span>📩 {{ $isEn ? 'Incoming Offers (On My Harvests)' : 'මට ලැබුණු මිල යෝජනා (ගොවි)' }}</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-extrabold"
                      :class="tab === 'received' ? 'bg-gold-400 text-gray-950' : 'bg-emerald-100 dark:bg-emerald-900/60 text-emerald-800 dark:text-emerald-300'">
                    {{ $incomingStats['active_bids'] }}
                </span>
            </button>
            <button type="button"
                    @click="tab = 'placed'"
                    :class="tab === 'placed' ? 'bg-primary-800 text-white shadow' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-darkbg-900'"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs sm:text-sm font-bold transition cursor-pointer">
                <span>🛒 {{ $isEn ? 'Offers I Submitted' : 'මම යොමු කළ මිල යෝජනා' }}</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-extrabold"
                      :class="tab === 'placed' ? 'bg-gold-400 text-gray-950' : 'bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200'">
                    {{ $placedStats['total'] }}
                </span>
            </button>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 1: PLACED BIDS (BUYERS & ANY USER BIDDING ON HARVESTS)            --}}
    {{-- ===================================================================== --}}
    <section x-show="tab === 'placed'" x-cloak class="space-y-6">
        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="rounded-2xl bg-white dark:bg-darkbg-800 p-4 border border-gray-200 dark:border-gray-700 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    {{ $isEn ? 'Total Offers Submitted' : 'යොමු කළ මුළු මිල යෝජනා' }}
                </p>
                <p class="mt-1 font-display text-2xl sm:text-3xl font-black text-gray-900 dark:text-white">{{ $placedStats['total'] }}</p>
            </div>
            <div class="rounded-2xl bg-gradient-to-br from-amber-50 to-yellow-100/70 dark:from-amber-950/50 dark:to-amber-900/30 p-4 border border-amber-300 dark:border-amber-700/70 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                    🥇 {{ $isEn ? 'Currently #1 (Leading)' : 'දැනට #1 මුල් තැන' }}
                </p>
                <p class="mt-1 font-display text-2xl sm:text-3xl font-black text-amber-700 dark:text-gold-400">{{ $placedStats['leading'] }}</p>
            </div>
            <div class="rounded-2xl bg-white dark:bg-darkbg-800 p-4 border border-blue-200 dark:border-blue-800/60 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-blue-700 dark:text-blue-400">
                    ⏳ {{ $isEn ? 'Active / In Review' : 'සක්‍රිය (විවෘත)' }}
                </p>
                <p class="mt-1 font-display text-2xl sm:text-3xl font-black text-blue-700 dark:text-blue-300">{{ $placedStats['active'] }}</p>
            </div>
            <div class="rounded-2xl bg-gradient-to-br from-emerald-50 to-green-100/70 dark:from-emerald-950/50 dark:to-emerald-900/30 p-4 border border-emerald-300 dark:border-emerald-700/70 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                    🎉 {{ $isEn ? 'Approved / Won' : 'අනුමත / දිනාගත්' }}
                </p>
                <p class="mt-1 font-display text-2xl sm:text-3xl font-black text-emerald-700 dark:text-emerald-400">{{ $placedStats['won'] }}</p>
            </div>
        </div>

        {{-- Filter Pills --}}
        <div class="flex flex-wrap items-center gap-2">
            @php
                $filters = [
                    'all' => $isEn ? "All ({$placedStats['total']})" : "සියල්ල ({$placedStats['total']})",
                    'active' => $isEn ? "Active ({$placedStats['active']})" : "සක්‍රිය ({$placedStats['active']})",
                    'leading' => $isEn ? "🥇 #1 Leading ({$placedStats['leading']})" : "🥇 #1 මුල් තැන ({$placedStats['leading']})",
                    'won' => $isEn ? "🎉 Won / Approved ({$placedStats['won']})" : "🎉 අනුමත / දිනාගත් ({$placedStats['won']})",
                    'ended' => $isEn ? "Ended ({$placedStats['ended']})" : "අවසන් / ප්‍රතික්ෂේප ({$placedStats['ended']})",
                ];
            @endphp
            @foreach($filters as $key => $label)
                <button type="button"
                        @click="placedFilter = '{{ $key }}'"
                        :class="placedFilter === '{{ $key }}' ? 'bg-primary-800 text-white border-primary-800 shadow-sm' : 'bg-white dark:bg-darkbg-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-primary-500'"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition cursor-pointer">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Placed Bids Cards --}}
        <div class="space-y-4">
            @forelse($placedRows as $row)
                @php
                    /** @var \App\Models\Bid $bid */
                    $bid = $row['bid'];
                    /** @var \App\Models\Listing $listing */
                    $listing = $row['listing'];
                    $rank = $row['rank'];
                    $totalBidders = $row['total_bidders'];
                    $isLeading = $row['is_leading'];
                    $hasRated = $row['has_rated'];

                    $filterTag = match ($bid->status) {
                        'active' => $isLeading ? 'leading' : 'active',
                        'won' => 'won',
                        default => 'ended',
                    };
                @endphp
                <article x-show="placedFilter === 'all' || placedFilter === '{{ $filterTag }}' || (placedFilter === 'active' && '{{ $bid->status }}' === 'active')"
                         class="overflow-hidden rounded-2xl bg-white dark:bg-darkbg-800 border shadow-sm transition hover:shadow-md {{ $bid->status === 'won' ? 'border-emerald-400 dark:border-emerald-700' : ($isLeading ? 'border-amber-400 dark:border-amber-600' : 'border-gray-200 dark:border-gray-700') }}">
                    <div class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        {{-- Left: Listing Photo + Crop + Price/Qty --}}
                        <div class="flex items-start gap-4">
                            <a href="{{ route('listings.show', $listing) }}" class="shrink-0">
                                <img src="{{ $listing->displayImageUrl() }}" alt="{{ $listing->localizedCropName() }}"
                                     class="h-20 w-20 sm:h-24 sm:w-24 rounded-xl object-cover border border-gray-200 dark:border-gray-700">
                            </a>

                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($bid->status === 'active')
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-extrabold {{ $isLeading ? 'bg-amber-100 text-amber-900 dark:bg-amber-900/60 dark:text-gold-400 border border-amber-300 dark:border-amber-700' : 'bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300' }}">
                                            @if($isLeading)
                                                🥇 #1 / {{ $totalBidders }} — {{ $isEn ? 'Leading Offer' : 'මුල්ම ස්ථානය!' }}
                                            @elseif($rank)
                                                #{{ $rank }} / {{ $totalBidders }} — {{ $isEn ? 'Active Rank' : "{$rank}වන ස්ථානයේ" }}
                                            @else
                                                ⏳ {{ $isEn ? 'Active' : 'සක්‍රියයි' }}
                                            @endif
                                        </span>
                                    @elseif($bid->status === 'won')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700 px-2.5 py-0.5 text-[11px] font-extrabold">
                                            🎉 {{ $isEn ? 'Approved / Won Deal' : 'මිල යෝජනාව අනුමතයි! (Won)' }}
                                        </span>
                                    @elseif($bid->status === 'lost')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 px-2.5 py-0.5 text-[11px] font-bold">
                                            🔴 {{ $isEn ? 'Ended / Sold Elsewhere' : 'අවසන් / වෙනත් මිල යෝජනාවක් තෝරාගෙන ඇත' }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 px-2.5 py-0.5 text-[11px] font-bold">
                                            ❌ {{ $isEn ? 'Rejected' : 'ප්‍රතික්ෂේප විය' }}
                                        </span>
                                    @endif

                                    <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                        {{ $bid->updated_at->diffForHumans() }}
                                    </span>
                                </div>

                                <h3 class="font-display text-lg font-extrabold text-gray-900 dark:text-white">
                                    <a href="{{ route('listings.show', $listing) }}" class="hover:text-emerald-700 dark:hover:text-gold-400">
                                        {{ $listing->localizedCropName() }}
                                    </a>
                                    <span class="text-xs font-normal text-gray-500 dark:text-gray-400">
                                        · {{ $listing->district }} ({{ $listing->city }})
                                    </span>
                                </h3>

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-700 dark:text-gray-200">
                                    <span>
                                        {{ $isEn ? 'Your Offer:' : 'ඔබේ මිල:' }}
                                        <strong class="font-mono text-sm text-emerald-700 dark:text-gold-400">{{ $currency }} {{ number_format((float)$bid->bid_amount_per_kg, 2) }}/kg</strong>
                                    </span>
                                    <span>·</span>
                                    <span>
                                        {{ $isEn ? 'Qty:' : 'ප්‍රමාණය:' }}
                                        <strong class="font-mono">{{ number_format((float)$bid->requested_quantity_kg, 0) }} kg</strong>
                                    </span>
                                    <span>·</span>
                                    <span>
                                        {{ $isEn ? 'Total Value:' : 'මුළු වටිනාකම:' }}
                                        <strong class="font-mono text-gray-900 dark:text-white">{{ $currency }} {{ number_format($bid->totalValue(), 2) }}</strong>
                                    </span>
                                </div>

                                {{-- Clear explanation of what is happening right now --}}
                                <p class="text-xs leading-relaxed {{ $bid->status === 'won' ? 'text-emerald-700 dark:text-emerald-300 font-semibold' : ($isLeading ? 'text-amber-700 dark:text-amber-300 font-medium' : 'text-gray-600 dark:text-gray-400') }}">
                                    @if($bid->status === 'active')
                                        @if($isLeading)
                                            🏆 {{ $isEn ? 'Your offer is #1 highest right now! Waiting for the farmer to accept.' : 'ඔබ දැනට #1 ඉහළම මිල යෝජනාව යොමු කර ඇත! ගොවියාගේ අනුමැතිය අපේක්ෂාවෙන් පවතී.' }}
                                        @elseif($rank)
                                            ⚡ {{ $isEn ? ($rank - 1) . ' buyer(s) currently ahead of you. Increase your offer to claim #1.' : 'ඔබට ඉදිරියෙන් මිල යෝජනා ' . ($rank - 1) . 'ක් ඇත (#'.$rank.' ස්ථානය). #1 වීමට ඔබේ මිල වැඩි කළ හැක.' }}
                                        @endif
                                    @elseif($bid->status === 'won')
                                        ✅ {{ $isEn ? 'Farmer approved your offer! Contact the farmer directly below to arrange pickup & payment.' : 'ගොවියා ඔබගේ මිල යෝජනාව පිළිගෙන ඇත! ගනුදෙනුව සම්පූර්ණ කිරීමට පහත අංකයෙන් ගොවියා අමතන්න.' }}
                                    @elseif($bid->status === 'lost')
                                        ℹ️ {{ $isEn ? 'This harvest closed or was sold to another offer (accepted price remains confidential).' : 'මෙම අස්වැන්න අවසන් වී හෝ වෙනත් ඉහළ මිල යෝජනාවකට අනුමත වී ඇත (අනුමත මිල රහසිගතයි).' }}
                                    @else
                                        ⚠️ {{ $isEn ? 'Reason: ' : 'හේතුව: ' }}{{ $bid->reject_reason ?? 'Rejected by farmer' }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        {{-- Right: Action Buttons / Farmer Contact on Won --}}
                        <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end justify-center gap-2 shrink-0">
                            @if($bid->status === 'won' && $listing->farmer)
                                <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 px-3.5 py-2.5 text-xs space-y-1.5">
                                    <div class="font-bold text-emerald-900 dark:text-emerald-200">
                                        👨‍🌾 {{ $listing->farmer->name }}
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="tel:{{ $listing->farmer->phone }}" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 px-2.5 py-1 text-[11px] font-bold text-white shadow-sm">
                                            📞 {{ $listing->farmer->phone }}
                                        </a>
                                        @if(!$hasRated)
                                            <button type="button"
                                                    @click="rateBidId = '{{ $bid->id }}'; rateCropName = '{{ addslashes($listing->localizedCropName()) }}'"
                                                    class="inline-flex items-center gap-1 rounded-lg bg-amber-500 hover:bg-amber-400 px-2.5 py-1 text-[11px] font-bold text-gray-950 shadow-sm cursor-pointer">
                                                ⭐ {{ $isEn ? 'Rate Farmer' : 'තරු දෙන්න' }}
                                            </button>
                                        @else
                                            <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">✓ Rated</span>
                                        @endif
                                    </div>
                                </div>
                            @elseif($bid->status === 'active' && $listing->isOpen())
                                <a href="{{ route('listings.show', $listing) }}"
                                   class="{{ $isLeading ? 'btn-secondary' : 'btn-primary' }} !text-xs !py-2 !px-4 font-bold text-center">
                                    {{ $isLeading ? ($isEn ? 'View Listing' : 'දැන්වීම බලන්න') : ($isEn ? '🔄 Update Offer / Climb to #1' : '🔄 ඔබේ මිල වැඩි කරන්න') }}
                                </a>
                            @else
                                <a href="{{ route('marketplace.index') }}" class="btn-secondary !text-xs !py-2 !px-4 font-bold text-center">
                                    🌾 {{ $isEn ? 'Find Similar Harvests' : 'වෙනත් අස්වනු බලන්න' }}
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-700 p-10 text-center space-y-3">
                    <div class="text-4xl">🛒</div>
                    <h3 class="font-display text-lg font-bold text-gray-900 dark:text-white">
                        {{ $isEn ? 'You have not submitted any offers yet' : 'ඔබ තවමත් කිසිදු මිල යෝජනාවක් යොමු කර නැත' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 max-w-md mx-auto">
                        {{ $isEn ? 'Explore open harvests in the marketplace and submit your first price offer. You can track your live rank (#1, #2...) right here.' : 'වෙළඳපොළේ ඇති අස්වනු වෙත ඔබේ මිල යොමු කරන්න. ඔබ සිටින ස්ථානය සහ ගොවියාගේ අනුමැතිය මෙතැනින් සජීවීව බලාගත හැක.' }}
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('marketplace.index') }}" class="btn-primary !text-xs font-bold">
                            🌾 {{ $isEn ? 'Go to Marketplace' : 'වෙළඳපොළට යන්න' }}
                        </a>
                    </div>
                </div>
            @endforelse
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- TAB 2: FARMER INCOMING BIDS & EASY APPROVALS                          --}}
    {{-- ===================================================================== --}}
    @if($isFarmer)
        <section x-show="tab === 'received'" x-cloak class="space-y-6">
            {{-- Incoming Summary KPI Cards --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="rounded-2xl bg-gradient-to-br from-emerald-50 to-green-100/70 dark:from-emerald-950/50 dark:to-emerald-900/30 p-4 border border-emerald-300 dark:border-emerald-700 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                        📩 {{ $isEn ? 'Incoming Active Offers' : 'ලැබී ඇති සක්‍රිය මිල යෝජනා' }}
                    </p>
                    <p class="mt-1 font-display text-2xl sm:text-3xl font-black text-emerald-700 dark:text-emerald-400">{{ $incomingStats['active_bids'] }}</p>
                </div>
                <div class="rounded-2xl bg-white dark:bg-darkbg-800 p-4 border border-amber-300 dark:border-amber-700/70 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                        🔔 {{ $isEn ? 'Harvests With Offers' : 'මිල යෝජනා ඇති අස්වනු' }}
                    </p>
                    <p class="mt-1 font-display text-2xl sm:text-3xl font-black text-amber-600 dark:text-gold-400">{{ $incomingStats['listings_with_bids'] }}</p>
                </div>
                <div class="rounded-2xl bg-white dark:bg-darkbg-800 p-4 border border-gray-200 dark:border-gray-700 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        ✅ {{ $isEn ? 'Approved / Won Deals' : 'අනුමත කළ ගනුදෙනු' }}
                    </p>
                    <p class="mt-1 font-display text-2xl sm:text-3xl font-black text-gray-900 dark:text-white">{{ $incomingStats['won_deals'] }}</p>
                </div>
                <div class="rounded-2xl bg-white dark:bg-darkbg-800 p-4 border border-gray-200 dark:border-gray-700 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        📦 {{ $isEn ? 'Total Harvests' : 'මුළු දැන්වීම්' }}
                    </p>
                    <p class="mt-1 font-display text-2xl sm:text-3xl font-black text-gray-900 dark:text-white">{{ $incomingStats['total_listings'] }}</p>
                </div>
            </div>

            {{-- Filter Pills for Farmer --}}
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="incomingFilter = 'all'"
                        :class="incomingFilter === 'all' ? 'bg-primary-800 text-white border-primary-800' : 'bg-white dark:bg-darkbg-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700'"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition cursor-pointer">
                    {{ $isEn ? 'All Harvests' : 'සියලුම අස්වනු' }} ({{ $incomingStats['total_listings'] }})
                </button>
                <button type="button" @click="incomingFilter = 'has_bids'"
                        :class="incomingFilter === 'has_bids' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white dark:bg-darkbg-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700'"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition cursor-pointer">
                    🔔 {{ $isEn ? 'Has Offers Ready to Approve' : 'මිල යෝජනා ලැබී ඇත (අනුමත කරන්න)' }} ({{ $incomingStats['listings_with_bids'] }})
                </button>
                <button type="button" @click="incomingFilter = 'won'"
                        :class="incomingFilter === 'won' ? 'bg-primary-800 text-white border-primary-800' : 'bg-white dark:bg-darkbg-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700'"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition cursor-pointer">
                    ✅ {{ $isEn ? 'Has Approved Deals' : 'අනුමත ගනුදෙනු ඇති' }}
                </button>
            </div>

            {{-- Harvest Cards with Clear Incoming Bid Counts & Easy Approve --}}
            <div class="space-y-6">
                @forelse($farmerListings as $item)
                    @php
                        /** @var \App\Models\Listing $listing */
                        $listing = $item['listing'];
                        $board = $item['board'];
                        $activeCount = $item['active_count'];
                        $topPrice = $item['top_price'];
                        $wonBids = $item['won_bids'];
                        $pastBids = $item['past_bids'];
                    @endphp
                    <article x-show="incomingFilter === 'all' || (incomingFilter === 'has_bids' && {{ $activeCount > 0 && $listing->isOpen() ? 'true' : 'false' }}) || (incomingFilter === 'won' && {{ $wonBids->isNotEmpty() ? 'true' : 'false' }})"
                             class="overflow-hidden rounded-2xl bg-white dark:bg-darkbg-800 shadow-sm border {{ $activeCount > 0 && $listing->isOpen() ? 'border-emerald-300 dark:border-emerald-700' : 'border-gray-200 dark:border-gray-700' }}">
                        {{-- Listing Top Bar --}}
                        <div class="p-4 sm:p-5 bg-gray-50/70 dark:bg-darkbg-900/60 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-3.5">
                                <img src="{{ $listing->displayImageUrl() }}" alt="{{ $listing->localizedCropName() }}"
                                     class="h-16 w-16 rounded-xl object-cover border border-gray-200 dark:border-gray-700 shrink-0">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded px-2 py-0.5 text-[10px] font-bold uppercase {{ $listing->isOpen() ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300' }}">
                                            {{ $listing->status }}
                                        </span>
                                        @if($activeCount > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-900 dark:text-gold-400 border border-amber-300 dark:border-amber-700 px-2.5 py-0.5 text-[11px] font-extrabold">
                                                @if($isEn)
                                                    📩 {{ $activeCount }} {{ $activeCount === 1 ? 'offer' : 'offers' }} received! @if($topPrice) · #1: {{ $currency }} {{ number_format((float)$topPrice, 2) }}/kg @endif
                                                @else
                                                    📩 මිල යෝජනා {{ $activeCount }} ක් ලැබී ඇත! @if($topPrice) · #1: {{ $currency }} {{ number_format((float)$topPrice, 2) }}/kg @endif
                                                @endif
                                            </span>
                                        @else
                                            <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400">
                                                {{ $isEn ? '0 active offers' : 'සක්‍රිය මිල යෝජනා 0' }}
                                            </span>
                                        @endif
                                    </div>
                                    <h3 class="mt-1 font-display text-lg font-extrabold text-gray-900 dark:text-white">
                                        <a href="{{ route('listings.show', $listing) }}" class="hover:text-emerald-700 dark:hover:text-gold-400">
                                            {{ $listing->localizedCropName() }}
                                        </a>
                                    </h3>
                                    <p class="text-xs text-gray-600 dark:text-gray-400">
                                        {{ $isEn ? 'Remaining:' : 'ඉතිරි:' }} <strong class="text-gray-900 dark:text-white">{{ number_format((float)$listing->available_quantity_kg, 0) }} kg</strong> / {{ number_format((float)$listing->total_quantity_kg, 0) }} kg · {{ \App\Support\LocaleHelper::district($listing->district, $locale) }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('listings.show', $listing) }}" class="btn-secondary !text-xs !py-1.5 !px-3">
                                    {{ $isEn ? 'View Listing' : 'දැන්වීම බලන්න' }}
                                </a>
                            </div>
                        </div>

                        {{-- Active Incoming Bids (Mobile Cards + Desktop Table) --}}
                        <div class="p-4 sm:p-5 space-y-4">
                            @if(count($board) > 0)
                                {{-- Mobile Cards --}}
                                <div class="grid gap-3 md:hidden">
                                    @foreach($board as $row)
                                        <div class="rounded-xl border p-3.5 space-y-2.5 {{ $row['rank'] === 1 ? 'border-amber-400 bg-amber-50/40 dark:border-amber-700 dark:bg-amber-950/20' : 'border-gray-200 dark:border-gray-700' }}">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-extrabold {{ $row['rank'] === 1 ? 'bg-gold-500 text-gray-950' : 'bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-white' }}">
                                                        #{{ $row['rank'] }}
                                                    </span>
                                                    <span class="font-bold text-sm text-gray-900 dark:text-white">{{ $row['buyer_display'] }}</span>
                                                </div>
                                                <span class="font-mono font-extrabold text-sm text-emerald-700 dark:text-gold-400">
                                                    {{ $row['bid_amount_display'] }}/kg
                                                </span>
                                            </div>
                                            <div class="flex flex-wrap items-center justify-between text-xs text-gray-600 dark:text-gray-300 gap-2">
                                                <span>📦 {{ number_format($row['requested_quantity_kg'], 0) }} kg · {{ $isEn ? 'Total:' : 'මුළු:' }} <strong>{{ $currency }} {{ number_format($row['total_value'] ?? 0, 2) }}</strong></span>
                                                @if(!empty($row['phone']))
                                                    <a href="tel:{{ $row['phone'] }}" class="font-mono font-bold text-emerald-700 dark:text-emerald-400 underline">📞 {{ $row['phone'] }}</a>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-2 pt-1">
                                                @if($row['can_accept'] && $listing->isOpen())
                                                    <form method="POST" action="{{ route('bids.accept', [$listing, $row['bid_id']]) }}" class="flex-1"
                                                          @submit="if (!confirm('{{ $isEn ? 'Are you sure you want to approve this offer?' : 'මෙම මිල යෝජනාව අනුමත කිරීමට ඔබට විශ්වාසද?' }}')) $event.preventDefault()">
                                                        @csrf
                                                        <button type="submit" class="w-full rounded-xl bg-emerald-600 hover:bg-emerald-500 py-2 px-3 text-xs font-extrabold text-white shadow cursor-pointer">
                                                            ✓ {{ $isEn ? 'Approve Offer' : 'මිල යෝජනාව අනුමත කරන්න' }}
                                                        </button>
                                                    </form>
                                                @endif
                                                <button type="button"
                                                        @click="reportBidId = '{{ $row['bid_id'] }}'; reportListingId = '{{ $listing->id }}'"
                                                        class="rounded-xl border border-red-200 bg-red-50 dark:border-red-900/50 dark:bg-red-950/40 px-3 py-2 text-xs font-bold text-red-600 dark:text-red-400 cursor-pointer">
                                                    {{ $isEn ? 'Reject' : 'ප්‍රතික්ෂේප' }}
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Desktop Table --}}
                                <div class="hidden md:block overflow-x-auto">
                                    <table class="w-full text-left text-xs sm:text-sm">
                                        <thead class="bg-gray-100/80 dark:bg-darkbg-900 text-gray-600 dark:text-gray-300 text-[11px] uppercase tracking-wider">
                                            <tr>
                                                <th class="py-2.5 px-3 rounded-l-lg">{{ $isEn ? 'Rank' : 'ස්ථානය' }}</th>
                                                <th class="py-2.5 px-3">{{ $isEn ? 'Buyer' : 'ගැණුම්කරු' }}</th>
                                                <th class="py-2.5 px-3">{{ $isEn ? 'Phone' : 'දුරකථන අංකය' }}</th>
                                                <th class="py-2.5 px-3">{{ $isEn ? 'Quantity' : 'ප්‍රමාණය' }}</th>
                                                <th class="py-2.5 px-3">{{ $isEn ? 'Price (' . $currency . '/kg)' : 'මිල (' . $currency . '/kg)' }}</th>
                                                <th class="py-2.5 px-3">{{ $isEn ? 'Total Value' : 'මුළු වටිනාකම' }}</th>
                                                <th class="py-2.5 px-3 rounded-r-lg text-right">{{ $isEn ? 'Approve / Actions' : 'අනුමත / ක්‍රියාමාර්ග' }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/70">
                                            @foreach($board as $row)
                                                <tr class="hover:bg-gray-50/70 dark:hover:bg-darkbg-900/40">
                                                    <td class="py-3 px-3">
                                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-extrabold {{ $row['rank'] === 1 ? 'bg-gold-500 text-gray-950' : 'bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-white' }}">
                                                            #{{ $row['rank'] }}
                                                        </span>
                                                    </td>
                                                    <td class="py-3 px-3 font-semibold text-gray-900 dark:text-white">
                                                        {{ $row['buyer_display'] }}
                                                        @if($row['city']) <span class="block text-[11px] font-normal text-gray-500">{{ $row['city'] }}</span> @endif
                                                    </td>
                                                    <td class="py-3 px-3 font-mono font-bold text-emerald-700 dark:text-emerald-400">
                                                        @if(!empty($row['phone']))
                                                            <a href="tel:{{ $row['phone'] }}" class="hover:underline">📞 {{ $row['phone'] }}</a>
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                    <td class="py-3 px-3">{{ number_format($row['requested_quantity_kg'], 0) }} kg</td>
                                                    <td class="py-3 px-3 font-mono font-bold text-gray-900 dark:text-gold-400">{{ $row['bid_amount_display'] }}</td>
                                                    <td class="py-3 px-3 font-mono">{{ $currency }} {{ number_format($row['total_value'] ?? 0, 2) }}</td>
                                                    <td class="py-3 px-3 text-right">
                                                        <div class="flex items-center justify-end gap-2">
                                                            @if($row['can_accept'] && $listing->isOpen())
                                                                <form method="POST" action="{{ route('bids.accept', [$listing, $row['bid_id']]) }}"
                                                                      @submit="if (!confirm('{{ $isEn ? 'Are you sure you want to approve this offer?' : 'මෙම මිල යෝජනාව අනුමත කිරීමට ඔබට විශ්වාසද?' }}')) $event.preventDefault()">
                                                                    @csrf
                                                                    <button type="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-500 px-3.5 py-1.5 text-xs font-bold text-white shadow cursor-pointer">
                                                                        ✓ {{ $isEn ? 'Approve' : 'අනුමත කරන්න' }}
                                                                    </button>
                                                                </form>
                                                            @endif
                                                            <button type="button"
                                                                    @click="reportBidId = '{{ $row['bid_id'] }}'; reportListingId = '{{ $listing->id }}'"
                                                                    class="rounded-lg border border-red-200 bg-red-50 dark:border-red-900/50 dark:bg-red-950/40 px-2.5 py-1.5 text-xs font-semibold text-red-600 dark:text-red-400 cursor-pointer">
                                                                {{ $isEn ? 'Reject' : 'ප්‍රතික්ෂේප' }}
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p class="text-xs text-center text-gray-500 dark:text-gray-400 py-3">
                                    {{ $isEn ? 'No active offers for this harvest yet.' : 'මෙම අස්වැන්නට දැනට සක්‍රිය මිල යෝජනා කිසිවක් නොමැත.' }}
                                </p>
                            @endif

                            {{-- Approved / Won Deals --}}
                            @if($wonBids->isNotEmpty())
                                <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 p-3.5 space-y-2">
                                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                                        ✅ {{ $isEn ? 'Approved Deals' : 'අනුමත කළ ගනුදෙනු' }} ({{ $wonBids->count() }})
                                    </h4>
                                    @foreach($wonBids as $won)
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white dark:bg-darkbg-900 p-2.5 text-xs border border-emerald-100 dark:border-emerald-900/40">
                                            <div class="flex flex-wrap items-center gap-2.5">
                                                <span class="font-bold text-gray-900 dark:text-white">{{ $won->buyer?->name }}</span>
                                                @if($won->buyer?->phone)
                                                    <a href="tel:{{ $won->buyer->phone }}" class="font-mono font-bold text-emerald-700 dark:text-emerald-400 underline">📞 {{ $won->buyer->phone }}</a>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-3">
                                                <span>{{ number_format((float)$won->requested_quantity_kg, 0) }} kg @ {{ $currency }} {{ number_format((float)$won->bid_amount_per_kg, 2) }}</span>
                                                <strong class="font-mono text-gray-900 dark:text-gold-400">{{ $currency }} {{ number_format($won->totalValue(), 2) }}</strong>
                                                <button type="button" @click="reportBidId = '{{ $won->id }}'; reportListingId = '{{ $listing->id }}'" class="text-[11px] text-red-500 underline cursor-pointer">{{ $isEn ? 'Report' : 'වාර්තා' }}</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Past Lost / Rejected Bids History --}}
                            @if($pastBids->isNotEmpty())
                                <div x-data="{ openPast: false }" class="pt-1">
                                    <button type="button" @click="openPast = !openPast" class="text-[11px] font-bold text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-white cursor-pointer">
                                        <span x-text="openPast ? '▾' : '▸'">▸</span> {{ $isEn ? 'Past / Ended Offers' : 'පෙර / අවසන් වූ මිල යෝජනා' }} ({{ $pastBids->count() }})
                                    </button>
                                    <div x-show="openPast" x-cloak class="mt-2 space-y-1.5">
                                        @foreach($pastBids as $past)
                                            <div class="flex flex-wrap items-center justify-between rounded-lg bg-gray-50 dark:bg-darkbg-900/60 px-3 py-2 text-xs text-gray-600 dark:text-gray-400">
                                                <span>{{ $past->buyer?->name ?? 'Buyer' }} · {{ number_format((float)$past->requested_quantity_kg, 0) }} kg @ {{ $currency }} {{ number_format((float)$past->bid_amount_per_kg, 2) }}</span>
                                                <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ $past->status === 'rejected_fake' ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300' }}">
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
                    <div class="rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-700 p-10 text-center space-y-3">
                        <div class="text-4xl">🌱</div>
                        <h3 class="font-display text-lg font-bold text-gray-900 dark:text-white">{{ $isEn ? 'You have not published any harvest listings yet' : 'ඔබ තවමත් අස්වනු දැන්වීම් පළකර නැත' }}</h3>
                        <a href="{{ route('listings.create') }}" class="btn-primary !text-xs font-bold inline-flex">+ {{ $isEn ? 'Publish New Harvest' : 'නව අස්වැන්නක් පළකරන්න' }}</a>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Farmer Report / Reject Modal --}}
        <div x-show="reportBidId" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
            <div @click.away="reportBidId = null" class="w-full max-w-md rounded-2xl bg-white dark:bg-darkbg-800 p-6 shadow-2xl border border-gray-200 dark:border-gray-700 space-y-4">
                <h3 class="font-display text-lg font-bold text-gray-900 dark:text-white">{{ $isEn ? 'Reject & Report Buyer' : 'ගැණුම්කරු ප්‍රතික්ෂේප කිරීම සහ වාර්තා කිරීම' }}</h3>
                <form method="POST" :action="'/listings/' + reportListingId + '/bids/' + reportBidId + '/report'" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">{{ $isEn ? 'Reason' : 'හේතුව (Reason)' }}</label>
                        <select name="reason" class="input-field !text-xs" required>
                            <option value="unreachable">{{ $isEn ? 'Buyer unreachable by phone' : 'දුරකථනයට ප්‍රතිචාර නොදක්වයි (Unreachable)' }}</option>
                            <option value="fake_bid">{{ $isEn ? 'Refuses to buy / Fake offer' : 'මිලදී ගැනීම ප්‍රතික්ෂේප කරයි / ව්‍යාජ මිල යෝජනාවක්' }}</option>
                            <option value="price_dispute">{{ $isEn ? 'Asking lower price than agreed' : 'කතාකරගත් මිලට වඩා අඩු මිලක් ඉල්ලයි (Price dispute)' }}</option>
                            <option value="abusive">{{ $isEn ? 'Abusive behavior' : 'නොමනා හැසිරීම (Abusive)' }}</option>
                            <option value="other">{{ $isEn ? 'Other reason' : 'වෙනත් කරුණක් (Other)' }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">{{ $isEn ? 'Details (Optional)' : 'විස්තරය (Optional)' }}</label>
                        <textarea name="details" rows="3" class="input-field !text-xs"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="reportBidId = null" class="btn-secondary !text-xs !py-2">{{ $isEn ? 'Cancel' : 'අවලංගු කරන්න' }}</button>
                        <button type="submit" class="btn-danger !text-xs !py-2 font-bold">{{ $isEn ? 'Reject & Report' : 'ප්‍රතික්ෂේප කර වාර්තා කරන්න' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Quick 5-Star Farmer Rating Modal for Won Deals --}}
    <div x-show="rateBidId" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="rateBidId = null" class="w-full max-w-md rounded-2xl bg-white dark:bg-darkbg-800 p-6 shadow-2xl border border-gray-200 dark:border-gray-700 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-display text-lg font-bold text-gray-900 dark:text-white">
                    ⭐ {{ $isEn ? 'Rate Farmer' : 'ගොවියා ඇගයීම' }}
                </h3>
                <button type="button" @click="rateBidId = null" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>
            <p class="text-xs text-gray-600 dark:text-gray-400" x-text="rateCropName"></p>
            <form method="POST" :action="'/bids/' + rateBidId + '/rate'" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">{{ $isEn ? 'Score' : 'ලකුණු (Score)' }}</label>
                    <select name="score" class="input-field !text-sm font-bold" required>
                        <option value="5">⭐⭐⭐⭐⭐ (5 - {{ $isEn ? 'Excellent' : 'ඉතා විශිෂ්ටයි' }})</option>
                        <option value="4">⭐⭐⭐⭐ (4 - {{ $isEn ? 'Good' : 'හොඳයි' }})</option>
                        <option value="3">⭐⭐⭐ (3 - {{ $isEn ? 'Average' : 'සාමාන්‍යයි' }})</option>
                        <option value="2">⭐⭐ (2 - {{ $isEn ? 'Poor' : 'දුර්වලයි' }})</option>
                        <option value="1">⭐ (1 - {{ $isEn ? 'Very Poor' : 'අසතුටුදායකයි' }})</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">{{ $isEn ? 'Review Comment' : 'සමාලෝචනය (Comment)' }}</label>
                    <textarea name="comment" rows="3" class="input-field !text-xs" placeholder="{{ $isEn ? 'Share your feedback about the trade...' : 'ගනුදෙනුව පිළිබඳ ඔබේ අදහස...' }}"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="rateBidId = null" class="btn-secondary !text-xs !py-2">{{ $isEn ? 'Cancel' : 'අවලංගු කරන්න' }}</button>
                    <button type="submit" class="btn-primary !text-xs !py-2 font-bold">{{ $isEn ? 'Submit Review' : 'ඇගයීම යවන්න' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-sidebar-shell>
@endsection
