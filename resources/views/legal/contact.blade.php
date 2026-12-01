@extends('layouts.app')

@php
    $isEn = app()->getLocale() === 'en';
    $contactAddress = trim((string) $brand->get('contact_address', 'all', '')) ?: '[YOUR_ADDRESS]';
    $rawPhone = trim((string) $brand->get('contact_phone', 'all', ''));
    $contactPhone = ($rawPhone !== '' && $rawPhone !== '+94 11 200 0000' && $rawPhone !== '+94112000000') ? $rawPhone : '[YOUR_PHONE]';
    $rawEmail = trim((string) $brand->get('contact_email', 'all', ''));
    $contactEmail = ($rawEmail !== '' && $rawEmail !== 'support@govipola.lk') ? $rawEmail : '[YOUR_EMAIL]';
@endphp

@section('title', __('home.contact') . ' — ' . $brand->wordmark())

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8 space-y-6">
    <div class="rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-800 p-6 sm:p-10 shadow-sm space-y-6">
        <div class="border-b border-gray-200 dark:border-gray-700 pb-4">
            <h1 class="text-2xl sm:text-4xl font-extrabold text-gray-900 dark:text-white">{{ __('home.contact') }}</h1>
            <p class="mt-2 text-sm sm:text-base text-gray-700 dark:text-gray-300">{{ $brand->get('subline') }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-2xl bg-cream-100 dark:bg-darkbg-900 p-5 border border-gray-200 dark:border-gray-700">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    {{ $isEn ? 'Business Name' : 'ව්‍යාපාරයේ නම (Business Name)' }}
                </div>
                <p class="mt-1.5 text-base font-extrabold text-primary-800 dark:text-white">
                    {{ $brand->wordmark() }}
                </p>
            </div>

            <div class="rounded-2xl bg-cream-100 dark:bg-darkbg-900 p-5 border border-gray-200 dark:border-gray-700">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    {{ $isEn ? 'Physical Address' : 'ලිපිනය (Physical Address)' }}
                </div>
                <p class="mt-1.5 text-sm font-bold text-gray-900 dark:text-gray-100">
                    {{ $contactAddress }}
                </p>
            </div>

            <div class="rounded-2xl bg-cream-100 dark:bg-darkbg-900 p-5 border border-gray-200 dark:border-gray-700">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    {{ $isEn ? 'Phone Number' : 'දුරකථන අංකය (Phone Number)' }}
                </div>
                @if ($contactPhone === '[YOUR_PHONE]')
                    <p class="mt-1.5 text-sm font-bold text-gray-900 dark:text-gray-100">{{ $contactPhone }}</p>
                @else
                    <a href="tel:{{ preg_replace('/[^+\d]/', '', $contactPhone) }}" class="mt-1.5 inline-block text-sm font-bold text-blue-700 dark:text-blue-400 hover:underline">
                        {{ $contactPhone }}
                    </a>
                @endif
            </div>

            <div class="rounded-2xl bg-cream-100 dark:bg-darkbg-900 p-5 border border-gray-200 dark:border-gray-700">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    {{ $isEn ? 'Support Email' : 'සහාය විද්‍යුත් තැපෑල (Support Email)' }}
                </div>
                @if ($contactEmail === '[YOUR_EMAIL]')
                    <p class="mt-1.5 text-sm font-bold text-gray-900 dark:text-gray-100">{{ $contactEmail }}</p>
                @else
                    <a href="mailto:{{ $contactEmail }}" class="mt-1.5 inline-block text-sm font-bold text-blue-700 dark:text-blue-400 hover:underline">
                        {{ $contactEmail }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
