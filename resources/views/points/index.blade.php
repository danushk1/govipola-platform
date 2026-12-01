@extends('layouts.app')

@section('title', __('points.label') . ' — ' . __('points.balance'))

@section('content')
<x-sidebar-shell role="auto">
@php
    $initialPackId = old('pack_id') ?: request()->query('slip_pack');
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $currency = \App\Support\LocaleHelper::currency($locale);
@endphp
<div class="space-y-8" 
     x-data="{
         selectedPack: @js($initialPackId ? $packs->firstWhere('id', (int) $initialPackId) : null),
         slipFileName: '',
         slipPreviewUrl: null,
         activeTab: 'payhere',
         selectPack(pack) {
             this.selectedPack = pack;
             this.slipFileName = '';
             this.slipPreviewUrl = null;
         },
         onSlipPicked(e) {
             const file = e.target.files?.[0];
             if (!file) {
                 this.slipFileName = '';
                 this.slipPreviewUrl = null;
                 return;
             }
             this.slipFileName = file.name;
             if (file.type.startsWith('image/')) {
                 const r = new FileReader();
                 r.onload = (ev) => { this.slipPreviewUrl = ev.target.result; };
                 r.readAsDataURL(file);
             } else {
                 this.slipPreviewUrl = null;
             }
         }
     }"
     @keydown.escape.window="selectedPack = null">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
                {{ __('points.label') }} ({{ __('points.balance') }})
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-gray-600 dark:text-gray-400">
                {{ __('points.non_refundable_notice') }}
            </p>
        </div>
        @if(auth()->user()->isFinance() || auth()->user()->isSuperAdmin())
            <a href="{{ route('finance.bank-slips') }}" class="btn-secondary !text-xs !py-2 inline-flex items-center gap-1.5 self-start">
                <svg class="w-4 h-4 text-primary-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Finance Slip Queue</span>
            </a>
        @endif
    </div>

    <!-- Balance Banner -->
    <div class="glass-card bg-gradient-to-br from-primary-900 via-primary-800 to-primary-950 text-white p-6 sm:p-8 rounded-3xl shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-6">
        <div>
            <span class="text-xs uppercase tracking-wider text-primary-200 font-semibold">{{ __('points.balance') }}</span>
            <div class="mt-1 flex items-baseline gap-2">
                <span class="text-4xl sm:text-5xl font-black text-gold-400">{{ $user->points_balance }}</span>
                <span class="text-lg text-primary-200 font-bold">{{ __('points.label') }}</span>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-primary-200">
                <span>{{ $isEn ? 'Submit / Update Offer:' : 'මිල යෝජනාවක් යොමු කිරීමට:' }} <strong class="text-white">{{ $bidCost }} {{ __('points.label') }}</strong></span>
                <span>•</span>
                <span>{{ $isEn ? 'Extra Listing Slot:' : 'අමතර දැන්වීම් කෝටාවක්:' }} <strong class="text-white">{{ $extraSlotCost }} {{ __('points.label') }}</strong></span>
                @if($user->isFarmer())
                    <span>•</span>
                    <span>{{ $isEn ? 'Extra Slots Owned:' : 'ලබාගත හැකි අමතර දැන්වීම්:' }} <strong class="text-gold-400">{{ $user->extra_listing_slots }}</strong></span>
                @endif
            </div>
        </div>
        <div>
            <a href="#point-packs" class="btn-gold !text-sm !py-3 !px-6 shadow-lg inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>{{ __('points.buy_points') }}</span>
            </a>
        </div>
    </div>

    <!-- Pending Purchases (if any) -->
    @if($pendingPurchases->isNotEmpty())
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-200 flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-amber-500 animate-pulse"></span>
                {{ $isEn ? 'Pending Purchases' : 'සැකසෙමින් පවතින ඇණවුම් / Pending Purchases' }}
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($pendingPurchases as $pending)
                    <div class="p-3 rounded-xl bg-white dark:bg-darkbg-800 border border-amber-200 dark:border-amber-900/60 flex items-center justify-between text-xs">
                        <div>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $pending->points }} {{ __('points.label') }}</span>
                            <span class="text-gray-500"> — {{ $currency }} {{ number_format($pending->amount_rs, 2) }}</span>
                            <div class="text-[11px] text-gray-500">
                                Method: {{ $pending->gateway === 'payhere' ? 'Online Payment Gateway' : 'Bank Deposit Slip' }}
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300">
                            {{ $pending->gateway === 'payhere' ? 'Awaiting Gateway' : 'Pending Approval' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Point Packs Section -->
    <div id="point-packs" class="space-y-4">
        <div>
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                {{ __('points.buy_points') }}
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ $isEn
                    ? 'Choose a package below to purchase via our secure Online Payment Gateway or upload a Bank Deposit Slip.'
                    : 'පහත පැකේජයක් තෝරා මාර්ගගත ගෙවීම් ද්වාරය (Online Payment) හෝ බැංකු තැන්පතු පත්‍රිකාවක් (Bank Slip) මඟින් ලකුණු ලබාගන්න.' }}
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            @forelse($packs as $pack)
                <div class="glass-card hover:border-primary-500 transition-all duration-200 p-6 rounded-2xl flex flex-col justify-between"
                     :class="selectedPack?.id === {{ $pack->id }} ? 'ring-2 ring-gold-500 border-gold-500' : ''">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-primary-700 dark:text-gold-400">
                                {{ $pack->name }}
                            </span>
                            @if($pack->sort === 1)
                                <span class="badge-featured !text-[10px]">{{ $isEn ? 'Popular' : 'පෙරනිමි / Popular' }}</span>
                            @endif
                        </div>
                        <div class="mt-3 text-4xl font-extrabold text-gray-900 dark:text-white">
                            {{ $pack->points }} <span class="text-sm font-semibold text-gray-500">{{ __('points.label') }}</span>
                        </div>
                        <div class="mt-1 text-base font-bold text-gray-700 dark:text-gray-300">
                            {{ $currency }} {{ number_format($pack->price_rs, 2) }}
                        </div>
                    </div>

                    <div class="mt-6 space-y-2">
                        <!-- Pay Online Form -->
                        <form method="POST" action="{{ route('points.checkout') }}">
                            @csrf
                            <input type="hidden" name="pack_id" value="{{ $pack->id }}">
                            <input type="hidden" name="gateway" value="payhere">
                            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}_{{ $pack->id }}">
                            <button type="submit" class="w-full btn-primary !text-xs !py-2.5">
                                💳 {{ $isEn ? 'Buy via Online Payment' : 'මාර්ගගත ගෙවීමෙන් මිලදී ගන්න' }}
                            </button>
                        </form>

                        <!-- Bank Slip Select Trigger -->
                        <button type="button" 
                                @click="selectPack({{ json_encode($pack) }})"
                                class="w-full btn-secondary !text-xs !py-2 text-center">
                            🏦 {{ $isEn ? 'Bank Deposit Slip' : 'බැංකු තැන්පතු (Bank Transfer)' }}
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-3 text-center py-6 text-sm text-gray-500">
                    {{ $isEn ? 'No active point packs available.' : 'දැනට පැකේජ නොමැත. (No point packs active).' }}
                </div>
            @endforelse
        </div>
    </div>

    <!-- Bank Slip Upload Popup Modal -->
    <div x-show="selectedPack" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm overflow-y-auto">
        <div @click.outside="selectedPack = null" class="w-full max-w-lg rounded-3xl bg-white dark:bg-darkbg-800 border-2 border-gold-500/60 p-6 sm:p-7 shadow-2xl space-y-5 my-auto text-gray-900 dark:text-white animate-fade-up">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-extrabold text-gray-900 dark:text-white flex items-center gap-2">
                        <span>🏦 {{ app()->getLocale() === 'si' ? 'බැංකු තැන්පතු පත්‍රිකාව උඩුගත කිරීම' : 'Upload Bank Deposit Slip' }}</span>
                    </h3>
                    <p class="text-xs text-gray-600 dark:text-gray-300 mt-1">
                        {{ app()->getLocale() === 'si' ? 'තෝරාගත් පැකේජය:' : 'Selected Pack:' }}
                        <strong class="text-primary-700 dark:text-gold-400" x-text="selectedPack?.name + ' (' + selectedPack?.points + ' Points — Rs. ' + selectedPack?.price_rs + ')'"></strong>
                    </p>
                </div>
                <button type="button" @click="selectedPack = null" class="h-8 w-8 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-500 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white flex items-center justify-center font-bold cursor-pointer">
                    ✕
                </button>
            </div>

            <!-- Corporate Bank Account Details -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs p-4 rounded-2xl bg-gray-50 dark:bg-darkbg-900 border border-gray-200 dark:border-gray-700">
                <div>
                    <div class="font-bold text-gray-900 dark:text-white">Bank of Ceylon (BOC)</div>
                    <div class="font-mono text-emerald-700 dark:text-gold-400 font-bold">Acc: 008912345678</div>
                    <div class="text-gray-500 dark:text-gray-400">Branch: Dambulla Corporate</div>
                    <div class="text-gray-500 dark:text-gray-400">Govipola Agri Tech (Pvt) Ltd</div>
                </div>
                <div>
                    <div class="font-bold text-gray-900 dark:text-white">Commercial Bank (COMBANK)</div>
                    <div class="font-mono text-emerald-700 dark:text-gold-400 font-bold">Acc: 1000456789</div>
                    <div class="text-gray-500 dark:text-gray-400">Branch: City Office Colombo</div>
                    <div class="text-gray-500 dark:text-gray-400">Govipola Agri Tech (Pvt) Ltd</div>
                </div>
            </div>

            <!-- Upload Form -->
            <form method="POST" action="{{ route('points.upload-slip') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="pack_id" :value="selectedPack?.id">
                <input type="hidden" name="idempotency_key" :value="'{{ $idempotencyKey }}_slip_' + (selectedPack?.id ?? '')">

                <div>
                    <label for="slip_file" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-2">
                        {{ app()->getLocale() === 'si' ? 'බැංකු රිසිට්පත තෝරන්න (Image / PDF - Max 5 MB) *' : 'Choose Bank Receipt Image or PDF (Max 5 MB) *' }}
                    </label>
                    <label for="slip_file" class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-emerald-400/70 dark:border-emerald-700 bg-emerald-50/40 dark:bg-darkbg-900/60 p-5 cursor-pointer hover:bg-emerald-50 dark:hover:bg-darkbg-900 transition text-center">
                        <span class="text-2xl mb-1">📄</span>
                        <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400" x-text="slipFileName ? ('Selected: ' + slipFileName) : 'Tap / Click here to choose JPG, PNG, WebP or PDF'"></span>
                        <input id="slip_file" name="slip_file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required @change="onSlipPicked($event)" class="sr-only">
                    </label>
                    <template x-if="slipPreviewUrl">
                        <div class="mt-3 text-center">
                            <img :src="slipPreviewUrl" alt="Receipt Preview" class="max-h-36 mx-auto rounded-xl border border-gray-200 dark:border-gray-700 object-contain shadow">
                        </div>
                    </template>
                    @error('slip_file')
                        <p class="mt-1.5 text-xs font-semibold text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" @click="selectedPack = null" class="btn-secondary !text-xs !py-2.5">
                        {{ app()->getLocale() === 'si' ? 'අවලංගු කරන්න' : 'Cancel' }}
                    </button>
                    <button type="submit" class="btn-primary !text-xs !py-2.5 !px-6 font-bold">
                        📤 {{ app()->getLocale() === 'si' ? 'තැන්පතු පත්‍රිකාව ඉදිරිපත් කරන්න' : 'Submit Bank Slip' }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ledger / Transaction History -->
    <div class="space-y-4 pt-4">
        <h2 class="text-lg font-bold text-gray-900 dark:text-white">
            {{ __('points.points_history') }} (Immutable Ledger)
        </h2>
        <div class="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-darkbg-800 shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/80 dark:bg-darkbg-900 text-gray-600 dark:text-gray-400 font-semibold">
                        <tr>
                            <th class="px-4 py-3">{{ $isEn ? 'Date' : 'දිනය / Date' }}</th>
                            <th class="px-4 py-3">{{ $isEn ? 'Type' : 'වර්ගය / Type' }}</th>
                            <th class="px-4 py-3">{{ $isEn ? 'Reason' : 'විස්තරය / Reason' }}</th>
                            <th class="px-4 py-3 text-right">{{ $isEn ? 'Delta' : 'වෙනස / Delta' }}</th>
                            <th class="px-4 py-3 text-right">{{ $isEn ? 'Balance' : 'ශේෂය / Balance' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-darkbg-900/40 transition">
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                                    {{ $tx->created_at->format('Y-m-d H:i') }}
                                </td>
                                <td class="px-4 py-3 font-semibold uppercase text-[10px] tracking-wider text-gray-700 dark:text-gray-300">
                                    {{ $tx->type }}
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $tx->reason ?? '—' }}
                                </td>
                                <td class="px-4 py-3 font-bold text-right whitespace-nowrap {{ $tx->points_delta >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ $tx->points_delta >= 0 ? '+' : '' }}{{ $tx->points_delta }} {{ __('points.label') }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900 dark:text-white">
                                    {{ $tx->balance_after }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    {{ $isEn ? 'No point transactions yet.' : 'තවමත් ලකුණු ගනුදෙනු නොමැත. (No transactions yet).' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</x-sidebar-shell>
@endsection
