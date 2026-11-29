@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $currency = \App\Support\LocaleHelper::currency($locale);
@endphp

@section('title', $isEn ? 'Post Wanted Request — Govipola' : 'නව තොග ඉල්ලීමක් පළ කරන්න — Govipola')

@section('content')
    <x-sidebar-shell role="auto">
        <div class="space-y-6">
            <div class="mb-6">
                <a href="{{ route('wanted.index') }}"
                    class="text-xs font-bold text-primary-700 dark:text-gold-400 hover:underline">
                    ← {{ $isEn ? 'Back to Wanted Board' : 'තොග ඉල්ලීම් පුවරුව වෙත' }}
                </a>
                <h1 class="text-2xl sm:text-3xl font-extrabold font-display text-gray-900 dark:text-white mt-2">
                    {{ $isEn ? 'Post a New Wanted Request' : 'නව තොග ඉල්ලීමක් පළ කරන්න' }}
                </h1>
                <p class="text-xs text-gray-500 mt-1">
                    {{ $isEn ? "Posting fee: {$cost} Points." : "තොග ඉල්ලීමක් පළකිරීම සඳහා ගාස්තුව ලකුණු {$cost}කි." }}
                </p>
            </div>

            @if (session('error'))
                <div class="rounded-xl bg-red-500/10 border border-red-500/20 p-4 text-xs font-bold text-red-600 mb-6">
                    {{ session('error') }}
                </div>
            @endif

            <div
                class="rounded-2xl bg-white dark:bg-darkbg-900 border border-gray-100 dark:border-gray-800 p-6 sm:p-8 shadow-sm">
                <form method="POST" action="{{ route('wanted.store') }}" class="space-y-6">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">{{ $isEn ? 'Crop Needed *' : 'අවශ්‍ය භෝගය *' }}</label>
                        <input type="text" name="crop_name" value="{{ old('crop_name') }}" required
                            placeholder="{{ $isEn ? 'e.g. Tomato, Carrot, Big Onion' : 'උදා: තක්කාලි, කැරට්, ලොකු ළූණු' }}"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-4 py-3 text-sm focus:ring-2 focus:ring-primary-700">
                        @error('crop_name')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">{{ $isEn ? 'District *' : 'දිස්ත්‍රික්කය *' }}</label>
                            <select name="district" required
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-4 py-3 text-sm focus:ring-2 focus:ring-primary-700">
                                @foreach ($districts as $d)
                                    <option value="{{ $d->name_en }}"
                                        {{ old('district') === $d->name_en ? 'selected' : '' }}>
                                        {{ $isEn ? $d->name_en : "{$d->name_si} ({$d->name_en})" }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">{{ $isEn ? 'Quantity Needed (kg) *' : 'අවශ්‍ය ප්‍රමාණය (kg) *' }}</label>
                            <input type="number" step="any" name="quantity_kg" value="{{ old('quantity_kg') }}"
                                required placeholder="500"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-4 py-3 text-sm focus:ring-2 focus:ring-primary-700">
                            @error('quantity_kg')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">{{ $isEn ? "Target Price ({$currency} / kg)" : "බලාපොරොත්තු වන මිල ({$currency} / kg)" }}</label>
                            <input type="number" step="any" name="target_price_per_kg"
                                value="{{ old('target_price_per_kg') }}" placeholder="{{ $isEn ? 'e.g. 180.00' : 'උදා: 180.00' }}"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-4 py-3 text-sm focus:ring-2 focus:ring-primary-700">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">{{ $isEn ? 'Needed By Date *' : 'අවශ්‍ය වන දිනය *' }}</label>
                            <input type="date" name="needed_by"
                                value="{{ old('needed_by', now()->addDays(7)->toDateString()) }}" required
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-4 py-3 text-sm focus:ring-2 focus:ring-primary-700">
                            @error('needed_by')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">{{ $isEn ? 'Special Notes (Phone numbers not allowed)' : 'විශේෂ සටහන් (දුරකථන අංක ඇතුළත් කිරීම තහනම්)' }}</label>
                        <textarea name="notes" rows="3" placeholder="{{ $isEn ? 'Packaging requirements, transport details...' : 'ඇසුරුම් කිරීමේ අවශ්‍යතා, ප්‍රවාහන විස්තර...' }}"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-800 px-4 py-3 text-sm focus:ring-2 focus:ring-primary-700">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="w-full rounded-xl bg-primary-700 py-3.5 text-sm font-bold text-white hover:bg-primary-800 shadow-lg transition">
                        {{ $isEn ? "Post Request ({$cost} Points)" : "ලකුණු {$cost}ක් වැයකර ඉල්ලීම පළ කරන්න" }}
                    </button>
                </form>
            </div>
        </div>
    </x-sidebar-shell>
@endsection
