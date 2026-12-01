@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
@endphp

@section('title', $isEn ? 'Saved Harvest Alerts — Govipola' : 'අස්වනු විමසුම් ඇඟවීම් (Saved Harvest Alerts)')

@section('content')
    <x-sidebar-shell role="auto">
        <div class="space-y-6">
            <!-- Header -->
            <div class="mb-8">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                    🔔 {{ $isEn ? 'Saved Crop Alerts' : 'අස්වනු විමසුම් ඇඟවීම් (Crop Alerts)' }}
                </h1>
                <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                    {{ $isEn
                        ? 'Choose the crops and districts you want to watch. Get notified immediately when farmers list matching harvests.'
                        : 'ඔබට අවශ්‍ය බෝග සහ ප්‍රදේශ තෝරා ඇඟවීම් සකසන්න. ගොවි මහතුන් නව අස්වැන්නක් ලැයිස්තුගත කළ සැණින් ඔබට දැනුම්දෙනු ලැබේ.' }}
                </p>
            </div>

            <!-- Create Alert Card -->
            <div
                class="bg-white dark:bg-darkbg-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-6 shadow-sm mb-8">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <span
                        class="flex h-6 w-6 items-center justify-center rounded-full bg-primary-100 text-primary-800 dark:bg-primary-900/50 dark:text-primary-300 text-xs font-bold">+</span>
                    {{ $isEn ? 'Add New Alert' : 'නව ඇඟවීමක් එකතු කරන්න (Add New Alert)' }}
                </h2>

                <form method="POST" action="{{ route('alerts.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                    @csrf

                    <div class="sm:col-span-6">
                        <label for="crop_name" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            {{ $isEn ? 'Crop Name' : 'බෝගයේ නම (Crop Name)' }} <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="crop_name" id="crop_name" required list="crop_list"
                            placeholder="{{ $isEn ? 'e.g. Tomato, Carrot, Okra' : 'උදා: තක්කාලි, කැරට්, බණ්ඩක්කා' }}" class="input-text w-full text-sm">
                        <datalist id="crop_list">
                            @foreach ($crops as $crop)
                                <option value="{{ $isEn ? $crop->name_en : $crop->name_si }}">{{ $isEn ? $crop->name_si : $crop->name_en }}</option>
                            @endforeach
                        </datalist>
                    </div>

                    <div class="sm:col-span-4">
                        <label for="district" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            {{ $isEn ? 'District (Optional)' : 'දිස්ත්‍රික්කය (District - Optional)' }}
                        </label>
                        <select name="district" id="district" class="input-text w-full text-sm">
                            <option value="">{{ $isEn ? 'All Sri Lanka' : 'දිවයිනේ ඕනෑම තැනකින් (All Sri Lanka)' }}</option>
                            @foreach ($districts as $dist)
                                <option value="{{ $dist->name_en }}">{{ $isEn ? $dist->name_en : "{$dist->name_si} ({$dist->name_en})" }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2 flex items-end">
                        <button type="submit" class="btn-primary w-full text-sm py-2.5">
                            {{ $isEn ? 'Activate' : 'සක්‍රිය කරන්න' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Active Alerts List -->
            <div class="bg-white dark:bg-darkbg-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-6 shadow-sm">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4">
                    {{ $isEn ? 'Your Active Alerts' : 'ඔබ සක්‍රිය කර ඇති ඇඟවීම් (Active Alerts)' }}
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">({{ $alerts->count() }}/25)</span>
                </h2>

                @if ($alerts->isEmpty())
                    <div class="text-center py-12 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl">
                        <span class="text-3xl">🔕</span>
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mt-2">{{ $isEn ? 'No alerts configured yet' : 'දැනට කිසිදු ඇඟවීමක් සකසා නොමැත' }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $isEn ? 'Use the form above to set alerts for your preferred crops.' : 'ඉහත පෝරමය භාවිතයෙන් ඔබේ ප්‍රියතම බෝග සඳහා ඇඟවීම් සකසන්න.' }}</p>
                    </div>
                @else
                    <div class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach ($alerts as $alert)
                            <div class="py-3.5 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-50 dark:bg-primary-900/40 text-primary-700 dark:text-primary-300 font-bold text-sm">
                                        🌾
                                    </span>
                                    <div>
                                        <div class="text-sm font-bold text-gray-900 dark:text-white">
                                            {{ $alert->localizedCropName($locale) }}
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $isEn ? 'Area:' : 'ප්‍රදේශය:' }}
                                            {{ $alert->district ? \App\Support\LocaleHelper::district($alert->district) : ($isEn ? 'All Sri Lanka' : 'දිවයින පුරා (All Sri Lanka)') }}
                                            · {{ $isEn ? 'Added:' : 'සක්‍රිය කළේ:' }}
                                            {{ $alert->created_at ? $alert->created_at->diffForHumans() : ($isEn ? 'Recently' : 'මෑතකදී') }}
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a href="{{ route('marketplace.index', ['crop' => $alert->localizedCropName('en')]) }}"
                                        class="text-xs text-primary-700 dark:text-gold-400 hover:underline font-medium px-2 py-1">
                                        {{ $isEn ? 'Browse Harvests' : 'දැන් ඇති අස්වනු බලන්න' }}
                                    </a>
                                    <form method="POST" action="{{ route('alerts.destroy', $alert->id) }}"
                                        @submit="if (!confirm('{{ $isEn ? 'Remove this alert?' : 'මෙම ඇඟවීම ඉවත් කිරීමට ඔබට සහතිකද?' }}')) $event.preventDefault()">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="text-xs text-red-600 dark:text-red-400 hover:text-red-800 p-1.5 rounded-lg hover:bg-red-50 dark:hover:bg-red-950/30 transition cursor-pointer"
                                            title="{{ $isEn ? 'Remove' : 'ඉවත් කරන්න' }}">
                                            🗑️ {{ $isEn ? 'Remove' : 'ඉවත් කරන්න' }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </x-sidebar-shell>
@endsection
