@extends('layouts.app')

@section('title', __('home.help') . ' — ' . $brand->wordmark())

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8 space-y-6">
    <div class="rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-800 p-6 sm:p-10 shadow-sm space-y-6">
        <h1 class="text-2xl sm:text-4xl font-extrabold text-gray-900 dark:text-white">{{ __('home.help') }} &amp; {{ __('home.how_it_works', ['brand' => $brand->wordmark()]) }}</h1>
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl bg-cream-100 dark:bg-darkbg-900 p-4 border border-gray-200 dark:border-gray-700">
                <h2 class="text-sm font-extrabold text-gray-900 dark:text-white">1. {{ __('home.how_step_1_title') }}</h2>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">{{ __('home.how_step_1_desc') }}</p>
            </div>
            <div class="rounded-2xl bg-cream-100 dark:bg-darkbg-900 p-4 border border-gray-200 dark:border-gray-700">
                <h2 class="text-sm font-extrabold text-gray-900 dark:text-white">2. {{ __('home.how_step_2_title') }}</h2>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">{{ __('home.how_step_2_desc') }}</p>
            </div>
            <div class="rounded-2xl bg-cream-100 dark:bg-darkbg-900 p-4 border border-gray-200 dark:border-gray-700">
                <h2 class="text-sm font-extrabold text-gray-900 dark:text-white">3. {{ __('home.how_step_3_title') }}</h2>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">{{ __('home.how_step_3_desc') }}</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('legal.terms') }}" class="btn-secondary !min-h-[44px] text-xs font-bold">{{ __('home.terms_conditions') }}</a>
            <a href="{{ route('legal.privacy') }}" class="btn-secondary !min-h-[44px] text-xs font-bold">{{ __('home.privacy_policy') }}</a>
            <a href="{{ route('legal.contact') }}" class="btn-primary !min-h-[44px] text-xs font-bold">{{ __('home.contact') }}</a>
        </div>
    </div>
</div>
@endsection
