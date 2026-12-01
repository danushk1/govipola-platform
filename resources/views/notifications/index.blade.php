@extends('layouts.app')

@php $isEn = app()->getLocale() === 'en'; @endphp

@section('title', $isEn ? 'Notifications | Govipola' : 'දැනුම්දීම් (Notifications) | Govipola')

@section('content')
    <x-sidebar-shell role="auto">
        <div class="space-y-6">
            <div class="flex items-center justify-between border-b border-soil-100 pb-5 dark:border-soil-800">
                <div>
                    <span
                        class="rounded-md bg-harvest-100 dark:bg-harvest-950/60 px-2.5 py-1 text-xs font-bold text-harvest-800 dark:text-harvest-300">
                        🔔 {{ $isEn ? 'Message Center' : 'පණිවිඩ මධ්‍යස්ථානය' }}
                    </span>
                    <h1 class="mt-2 font-display text-2xl sm:text-3xl font-extrabold text-soil-900 dark:text-white">
                        {{ $isEn ? 'Your Notifications' : 'ඔබගේ දැනුම්දීම් (Notifications)' }}
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-soil-600 dark:text-mist-300">
                        {{ $isEn ? 'Offer rank updates, accepted deals, and important alerts.' : 'මිල යෝජනා තත්ත්ව යාවත්කාලීන කිරීම්, පිළිගත් ගනුදෙනු සහ වැදගත් නිවේදන.' }}
                    </p>
                </div>
                <span class="text-xs font-bold text-soil-500 dark:text-mist-400">
                    {{ $notifications->total() }} {{ $isEn ? 'Notifications' : 'දැනුම්දීම්' }}
                </span>
            </div>

            <div class="mt-6 space-y-4">
                @forelse($notifications as $note)
                    @php
                        $data = $note->data;
                        $type = $data['type'] ?? 'general';
                    @endphp
                    <article
                        class="overflow-hidden rounded-2xl bg-white p-5 shadow-sm ring-1 ring-soil-900/5 transition hover:shadow-md dark:bg-soil-900/90 dark:ring-white/10
                @if ($type === 'bid_accepted') border-l-4 border-emerald-500 @elseif($type === 'outbid') border-l-4 border-amber-500 @else border-l-4 border-soil-400 @endif">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="flex items-center gap-2">
                                    @if ($type === 'bid_accepted')
                                        @if ($type === 'new_offer_received')
                                            <span
                                                class="rounded bg-primary-100 dark:bg-primary-950/60 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-primary-800 dark:text-emerald-300">
                                                📩 {{ $isEn ? 'New Offer' : 'නව මිල යෝජනාවක්' }}
                                            </span>
                                        @elseif($type === 'bid_accepted')
                                            <span
                                                class="rounded bg-emerald-100 dark:bg-emerald-950/60 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                                                🎉 {{ $isEn ? 'Accepted Offer' : 'අනුමත මිල යෝජනාව (Accepted)' }}
                                            </span>
                                        @elseif($type === 'outbid')
                                            <span
                                                class="rounded bg-amber-100 dark:bg-amber-950/60 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                                                ⚡ {{ $isEn ? 'Higher Offer Received' : 'වඩා ඉහළ මිල යෝජනාවක් ලැබී ඇත' }}
                                            </span>
                                        @elseif($type === 'listing_sold_higher')
                                            <span
                                                class="rounded bg-soil-100 dark:bg-soil-800 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-soil-700 dark:text-mist-300">
                                                {{ $isEn ? 'Harvest Sold' : 'අස්වැන්න අලෙවි විය' }}
                                            </span>
                                        @endif
                                        <span class="text-[11px] text-soil-400 dark:text-mist-500">
                                            {{ $note->created_at->diffForHumans() }}
                                        </span>
                                </div>

                                <h3 class="mt-2 font-display text-base font-bold text-soil-900 dark:text-white">
                                    {{ $data['title'] ?? ($isEn ? 'Notification' : 'දැනුම්දීමක්') }}
                                </h3>
                                <p class="mt-1 text-sm text-soil-700 dark:text-mist-300 leading-relaxed">
                                    {{ $data['message'] ?? '' }}
                                </p>

                                {{-- If Farmer Phone Revealed (Winner Flow) --}}
                                @if (!empty($data['farmer_phone']))
                                    <div
                                        class="mt-3 inline-flex items-center gap-3 rounded-xl bg-emerald-50 px-4 py-2 text-xs font-bold text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200 border border-emerald-200 dark:border-emerald-900/50">
                                        <span>{{ $isEn ? 'Farmer Phone:' : 'ගොවි මහතාගේ අංකය:' }} <strong
                                                class="font-mono text-sm">{{ $data['farmer_phone'] }}</strong>
                                            ({{ $data['farmer_name'] ?? 'Farmer' }})</span>
                                        <a href="tel:{{ $data['farmer_phone'] }}"
                                            class="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700">
                                            📞 {{ $isEn ? 'Call Now' : 'දැන්ම අමතන්න' }}
                                        </a>
                                    </div>
                                @endif

                                {{-- If Alternative Open Harvests Provided (Losing Flow) --}}
                                @if (!empty($data['alternatives']))
                                    <div class="mt-4">
                                        <p class="text-xs font-semibold text-soil-600 dark:text-mist-400 mb-2">
                                            {{ $isEn ? 'Matching Open Harvests:' : 'ඔබට ගැළපෙන වෙනත් විවෘත අස්වනු:' }}</p>
                                        <div class="grid gap-2 sm:grid-cols-2 md:grid-cols-3">
                                            @foreach ($data['alternatives'] as $alt)
                                                <a href="{{ $alt['url'] ?? '#' }}"
                                                    class="rounded-xl bg-soil-50 p-3 text-xs font-medium hover:bg-harvest-50 transition border border-soil-200 dark:bg-soil-800 dark:border-soil-700 dark:hover:bg-soil-750">
                                                    <span
                                                        class="font-bold text-soil-900 dark:text-white block truncate">{{ \App\Support\LocaleHelper::cropName($alt['crop_name'] ?? ($alt['title'] ?? 'Crop')) }}</span>
                                                    <span class="text-[11px] text-soil-500 dark:text-mist-400 mt-1 block">
                                                        {{ $alt['district'] }} ·
                                                        {{ number_format((float) ($alt['available_quantity_kg'] ?? 0), 0) }}
                                                        kg
                                                    </span>
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>

                            @if (!empty($data['url']))
                                <div class="shrink-0 pt-2 sm:pt-0">
                                    <a href="{{ $data['url'] }}" class="btn-primary !py-1.5 !px-3 !text-xs font-bold">
                                        {{ $isEn ? 'View Harvest →' : 'දැන්වීම බලන්න →' }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div
                        class="rounded-2xl bg-white p-12 text-center shadow-sm ring-1 ring-soil-900/5 dark:bg-soil-900/90 dark:ring-white/10">
                        <div
                            class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-harvest-100 text-harvest-700 dark:bg-harvest-950/60 dark:text-harvest-300">
                            🔔
                        </div>
                        <h3 class="mt-3 font-display text-base font-bold text-soil-900 dark:text-white">
                            {{ $isEn ? 'No notifications yet' : 'නව දැනුම්දීම් කිසිවක් නැත' }}</h3>
                        <p class="mt-1 text-xs text-soil-600 dark:text-mist-400">
                            {{ $isEn ? 'Updates will appear here when you submit offers or matching harvests are posted.' : 'ඔබ මිල යෝජනා යොමු කළ විට හෝ නව අස්වනු පළවූ විට මෙතැනින් පණිවිඩ ලැබෙනු ඇත.' }}
                        </p>
                    </div>
                @endforelse
            </div>

            <div class="mt-6">
                {{ $notifications->links() }}
            </div>
        </div>
    </x-sidebar-shell>
@endsection
