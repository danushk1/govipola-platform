@extends('layouts.app')

@section('title', __('home.about_us') . ' — ' . $brand->wordmark())

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8 space-y-6">
    <div class="rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-800 p-6 sm:p-10 shadow-sm space-y-4">
        <span class="inline-flex rounded-full bg-primary-50 dark:bg-primary-950/60 px-3 py-1 text-xs font-bold text-primary-800 dark:text-emerald-300">
            {{ $brand->get('badge') }}
        </span>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-gray-900 dark:text-white">{{ __('home.about_us') }} — {{ $brand->wordmark() }}</h1>
        <p class="text-base font-semibold text-primary-700 dark:text-gold-400">{{ $brand->get('slogan') }}</p>
        <p class="text-sm sm:text-base text-gray-700 dark:text-gray-300 leading-relaxed">
            {{ $brand->get('subline') }}
        </p>
        <div class="pt-4 flex flex-wrap gap-3">
            <a href="{{ route('marketplace.index') }}" class="btn-primary !min-h-[44px] text-xs font-bold">{{ __('common.nav.marketplace') }}</a>
            <a href="{{ route('wanted.index') }}" class="btn-secondary !min-h-[44px] text-xs font-bold">{{ __('common.nav.wanted_board') }}</a>
        </div>
    </div>
</div>
@endsection
