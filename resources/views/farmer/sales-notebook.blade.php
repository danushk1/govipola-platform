@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $currency = \App\Support\LocaleHelper::currency($locale);
@endphp

@section('title', $isEn ? 'Sales Notebook — Govipola' : 'ගොවිපොළ ඉතිරි කිරීම් පොත (Sales Notebook) — Govipola')

@section('content')
    <x-sidebar-shell role="farmer">
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
                <div>
                    <a href="{{ route('farmer.dashboard') }}"
                        class="text-xs font-bold text-primary-700 dark:text-gold-400 hover:underline">
                        ← {{ $isEn ? 'Back to Farmer Desk' : 'ගොවි පාලක පුවරුව වෙත' }}
                    </a>
                    <h1 class="text-2xl sm:text-3xl font-extrabold font-display text-gray-900 dark:text-white mt-1">
                        {{ $isEn ? 'Farm Sales Notebook' : 'ගොවිපොළ විකුණුම් සටහන් පොත (Sales Notebook)' }}
                    </h1>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $isEn ? 'Summary of total agreed quantities and deal values from accepted (Won) offers.' : 'මිල යෝජනා වේදිකාව හරහා පිළිගත් (Won) ගනුදෙනු වල එකඟ වූ සම්පූර්ණ අස්වැන්න සහ වටිනාකම් සාරාංශය.' }}
                    </p>
                </div>

                <div>
                    <a href="{{ route('farmer.sales-notebook.export') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-primary-700 px-4 py-2.5 text-xs font-bold text-white shadow hover:bg-primary-800 transition">
                        📥 {{ $isEn ? 'Download CSV (Export)' : 'CSV බාගත කරන්න (Export)' }}
                    </a>
                </div>
            </div>

            <!-- Metrics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
                <div
                    class="rounded-2xl bg-white dark:bg-darkbg-900 border border-gray-100 dark:border-gray-800 p-6 shadow-sm">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block mb-1">{{ $isEn ? 'Total Quantity Sold' : 'අලෙවි කළ මුළු අස්වැන්න' }}</span>
                    <div class="text-2xl sm:text-3xl font-extrabold font-display text-primary-700 dark:text-gold-400">
                        {{ number_format((float) $totalKgSold, 0) }} kg
                    </div>
                    <span class="text-[11px] text-gray-500 mt-1 block">{{ $isEn ? 'Across accepted offer deals' : 'පිළිගත් මිල යෝජනා ගනුදෙනු හරහා' }}</span>
                </div>

                <div
                    class="rounded-2xl bg-white dark:bg-darkbg-900 border border-gray-100 dark:border-gray-800 p-6 shadow-sm">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block mb-1">{{ $isEn ? 'Agreed Total Value' : 'එකඟ වූ මුළු වටිනාකම (Agreed Total)' }}</span>
                    <div class="text-2xl sm:text-3xl font-extrabold font-display text-green-600 dark:text-green-400">
                        {{ $currency }} {{ number_format((float) $totalAgreedValue, 2) }}
                    </div>
                    <span class="text-[11px] text-gray-500 mt-1 block">{{ $isEn ? '* Settlements occur directly between farmer and buyer' : '* මුදල් ගෙවීම් ගොවියා සහ ගැනුම්කරු අතර සෘජුව සිදුවේ' }}</span>
                </div>

                <div
                    class="rounded-2xl bg-white dark:bg-darkbg-900 border border-gray-100 dark:border-gray-800 p-6 shadow-sm">
                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block mb-1">{{ $isEn ? 'Completed Deals' : 'සාර්ථක වූ ගනුදෙනු ගණන' }}</span>
                    <div class="text-2xl sm:text-3xl font-extrabold font-display text-gray-900 dark:text-white">
                        {{ $wonBids->count() }}
                    </div>
                    <span class="text-[11px] text-gray-500 mt-1 block">{{ $isEn ? 'Accepted harvest lots' : 'අවසන් කළ අස්වනු කට්ටල' }}</span>
                </div>
            </div>

            <!-- Crop Breakdown Table -->
            <div
                class="rounded-3xl bg-white dark:bg-darkbg-900 border border-gray-100 dark:border-gray-800 p-6 sm:p-8 shadow-sm mb-8">
                <h3 class="text-lg font-bold font-display text-gray-900 dark:text-white mb-4">
                    {{ $isEn ? 'Sales Breakdown by Crop' : 'භෝග අනුව අස්වනු සහ වටිනාකම් සාරාංශය' }}
                </h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                        <thead
                            class="border-b border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-darkbg-800 text-gray-700 dark:text-gray-200 uppercase font-bold">
                            <tr>
                                <th class="px-4 py-3">{{ $isEn ? 'Crop' : 'භෝගය' }}</th>
                                <th class="px-4 py-3">{{ $isEn ? 'Quantity Sold (kg)' : 'අලෙවි වූ ප්‍රමාණය (kg)' }}</th>
                                <th class="px-4 py-3">{{ $isEn ? "Agreed Value ({$currency})" : "එකඟ වූ වටිනාකම ({$currency})" }}</th>
                                <th class="px-4 py-3">{{ $isEn ? 'Deals' : 'ගනුදෙනු ගණන' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($cropBreakdown as $cropName => $data)
                                <tr>
                                    <td class="px-4 py-3 font-bold text-gray-900 dark:text-white">{{ \App\Support\LocaleHelper::cropName($cropName, $locale) }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ number_format((float) $data['kg'], 0) }} kg</td>
                                    <td class="px-4 py-3 text-primary-700 dark:text-gold-400 font-bold">{{ $currency }}
                                        {{ number_format((float) $data['total_rs'], 2) }}</td>
                                    <td class="px-4 py-3">{{ $data['deals'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-gray-400">{{ $isEn ? 'No accepted deals recorded yet.' : 'තවමත් පිළිගත් ගනුදෙනු වාර්තා වී නොමැත.' }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Won Bids Log -->
            <div
                class="rounded-3xl bg-white dark:bg-darkbg-900 border border-gray-100 dark:border-gray-800 p-6 sm:p-8 shadow-sm">
                <h3 class="text-lg font-bold font-display text-gray-900 dark:text-white mb-4">
                    {{ $isEn ? 'Recent Accepted Offers' : 'පිළිගත් මිල යෝජනා ඉතිහාසය (Recent Accepted Offers)' }}
                </h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                        <thead
                            class="border-b border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-darkbg-800 text-gray-700 dark:text-gray-200 uppercase font-bold">
                            <tr>
                                <th class="px-4 py-3">{{ $isEn ? 'Date' : 'දිනය' }}</th>
                                <th class="px-4 py-3">{{ $isEn ? 'Crop' : 'භෝගය' }}</th>
                                <th class="px-4 py-3">{{ $isEn ? 'Quantity' : 'ප්‍රමාණය' }}</th>
                                <th class="px-4 py-3">{{ $isEn ? 'Price / kg' : 'මිල / kg' }}</th>
                                <th class="px-4 py-3">{{ $isEn ? 'Agreed Total' : 'මුළු එකඟතාව' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($wonBids as $bid)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-[11px] text-gray-400">
                                        {{ $bid->created_at->format('Y-m-d H:i') }}</td>
                                    <td class="px-4 py-3 font-bold text-gray-900 dark:text-white">
                                        {{ $bid->listing?->localizedCropName($locale) ?? 'N/A' }}</td>
                                    <td class="px-4 py-3 font-semibold">
                                        {{ number_format((float) $bid->requested_quantity_kg, 0) }} kg</td>
                                    <td class="px-4 py-3 font-semibold">{{ $currency }}
                                        {{ number_format((float) $bid->bid_amount_per_kg, 2) }}</td>
                                    <td class="px-4 py-3 font-bold text-primary-700 dark:text-gold-400">{{ $currency }}
                                        {{ number_format((float) $bid->totalValue(), 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-gray-400">{{ $isEn ? 'No records found.' : 'වාර්තා නොමැත.' }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </x-sidebar-shell>
@endsection
