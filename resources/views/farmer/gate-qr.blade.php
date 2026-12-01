@extends('layouts.app')

@php $isEn = app()->getLocale() === 'en'; @endphp

@section('title', $isEn ? 'Farm Gate QR Board — Govipola' : 'ගොවිපල ගේට්ටු QR පුවරුව (Gate QR Board) — Govipola')

@section('content')
<x-sidebar-shell role="farmer">
<style nonce="{{ $csp_nonce ?? '' }}">
@media print {
    header, aside, nav, footer, .no-print { display: none !important; }
    body { background: white !important; color: black !important; padding: 0 !important; }
    .printable-a5 {
        width: 148mm !important;
        height: 210mm !important;
        border: 2px solid #2E7D32 !important;
        box-shadow: none !important;
        margin: auto !important;
        page-break-inside: avoid;
    }
}
</style>

<div class="space-y-6">
    <div class="flex items-center justify-between mb-8 no-print">
        <div>
            <a href="{{ route('farmer.dashboard') }}" class="text-xs font-bold text-primary-700 dark:text-gold-400 hover:underline">
                ← {{ $isEn ? 'Back to Farmer Desk' : 'ගොවි පාලක පුවරුව වෙත' }}
            </a>
            <h1 class="text-2xl sm:text-3xl font-extrabold font-display text-gray-900 dark:text-white mt-1">
                {{ $isEn ? 'Farm Gate QR Board' : 'ගොවිපල ගේට්ටු QR පුවරුව (Gate QR Board)' }}
            </h1>
            <p class="text-xs text-gray-500 mt-1">
                {{ $isEn ? 'Print this A5 board and display it at your farm gate or delivery vehicle.' : 'මෙම A5 පුවරුව මුද්‍රණය කර ඔබගේ ගොවිපල ගේට්ටුවේ හෝ ලොරි රථයේ ප්‍රදර්ශනය කරන්න.' }}
            </p>
        </div>

        <button type="button" @click="window.print()" class="inline-flex items-center gap-2 rounded-xl bg-primary-700 px-5 py-2.5 text-xs font-bold text-white shadow-md hover:bg-primary-800 transition cursor-pointer">
            🖨️ {{ $isEn ? 'Print A5 Board' : 'A5 මුද්‍රණය කරන්න (Print)' }}
        </button>
    </div>

    <!-- Printable A5 Container -->
    <div class="printable-a5 mx-auto rounded-3xl bg-white border-4 border-primary-700 p-8 sm:p-12 text-center shadow-xl max-w-md">
        <div class="flex justify-center mb-4">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-700 text-white font-extrabold text-xl">ගො</span>
        </div>

        <h2 class="text-2xl font-extrabold text-gray-900 mb-1">
            {{ $farmer->shop_name ?: $farmer->name }}
        </h2>
        <p class="text-xs font-semibold text-primary-800 uppercase tracking-widest mb-6">
            {{ \App\Support\LocaleHelper::district($farmer->district) }} · {{ $isEn ? 'Direct Farm Shop' : 'සෘජු ගොවිපොළ' }}
        </p>

        <div class="inline-block p-4 rounded-2xl bg-white border-2 border-primary-100 shadow-inner my-2">
            {!! $qrSvg !!}
        </div>

        <p class="text-xs font-bold text-gray-800 mt-6">
            {{ $isEn ? 'Scan with your camera to view harvests & submit offers' : 'කැමරාවෙන් Scan කර අස්වනු සහ මිල යෝජනා තොරතුරු බලන්න' }}
        </p>
        <p class="text-[11px] font-mono text-gray-400 mt-1 break-all">
            {{ $shopUrl }}
        </p>

        <div class="mt-8 pt-4 border-t border-gray-100 flex items-center justify-between text-[10px] text-gray-400">
            <span>Govipola Marketplace</span>
            <span>www.govipola.lk</span>
        </div>
    </div>
</div>
</x-sidebar-shell>
@endsection
