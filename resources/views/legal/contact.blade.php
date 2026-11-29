@extends('layouts.app')

@section('title', __('home.contact') . ' — ' . $brand->wordmark())

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8 space-y-6">
    <div class="rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-800 p-6 sm:p-10 shadow-sm space-y-4">
        <h1 class="text-2xl sm:text-4xl font-extrabold text-gray-900 dark:text-white">{{ __('home.contact') }}</h1>
        <p class="text-sm sm:text-base text-gray-700 dark:text-gray-300">{{ $brand->get('subline') }}</p>
        <div class="grid gap-4 sm:grid-cols-2 pt-2">
            <div class="rounded-2xl bg-cream-100 dark:bg-darkbg-900 p-4 border border-gray-200 dark:border-gray-700">
                <div class="text-xs font-bold uppercase text-gray-500">Email</div>
                <a href="mailto:{{ $brand->get('contact_email', 'all', 'support@govipola.lk') }}" class="mt-1 inline-block text-sm font-bold text-blue-700 dark:text-blue-400 hover:underline">
                    {{ $brand->get('contact_email', 'all', 'support@govipola.lk') }}
                </a>
            </div>
            <div class="rounded-2xl bg-cream-100 dark:bg-darkbg-900 p-4 border border-gray-200 dark:border-gray-700">
                <div class="text-xs font-bold uppercase text-gray-500">Phone</div>
                <a href="tel:{{ preg_replace('/[^+\d]/', '', $brand->get('contact_phone', 'all', '+94112000000')) }}" class="mt-1 inline-block text-sm font-bold text-blue-700 dark:text-blue-400 hover:underline">
                    {{ $brand->get('contact_phone', 'all', '+94 11 200 0000') }}
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
