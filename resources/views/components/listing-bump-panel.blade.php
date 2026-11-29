@props([
    'listing',
    'bumpState',
])

@php
    $config = [
        'bumpUrl' => route('listings.bump', $listing),
        'pointsUrl' => route('points.index'),
        'isBumpable' => (bool) ($bumpState['is_bumpable'] ?? false),
        'freeReady' => (bool) ($bumpState['free_ready'] ?? false),
        'nextFreeMs' => $bumpState['next_free_ms'] ?? null,
        'serverNowMs' => $bumpState['server_now_ms'] ?? now()->getTimestampMs(),
        'remainingSeconds' => (int) ($bumpState['remaining_seconds'] ?? 0),
        'paidCost' => (int) ($bumpState['paid_cost'] ?? 3),
        'paidCapReached' => (bool) ($bumpState['paid_cap_reached'] ?? false),
        'pointsBalance' => (int) ($bumpState['points_balance'] ?? 0),
        'bumpCount' => (int) ($bumpState['bump_count'] ?? 0),
        'position' => $bumpState['position'] ?? null,
        'cooldownTemplate' => __('bump.cooldown_template'),
        'positionTemplate' => __('bump.position_badge'),
        'rateLimitedText' => __('bump.errors.rate_limited'),
        'genericErrorText' => __('bump.errors.generic'),
    ];
@endphp

<div x-data="listingBumpWidget(@js($config))"
     data-bump-panel="{{ $listing->id }}"
     class="mt-3 rounded-2xl border border-emerald-200/80 dark:border-emerald-800/50 bg-emerald-50/50 dark:bg-emerald-950/20 p-2.5 sm:p-3.5 space-y-2">

    {{-- Position Badge & Action Buttons --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <span x-show="position"
                  x-cloak
                  x-text="positionText"
                  data-bump-position
                  class="inline-flex items-center gap-1 rounded-full bg-white dark:bg-darkbg-900 border border-emerald-300 dark:border-emerald-700 px-2.5 sm:px-3 py-1 text-[11px] sm:text-xs font-extrabold text-emerald-800 dark:text-gold-400 shadow-sm">
                @if(!empty($bumpState['position']))
                    {{ __('bump.position_badge', ['rank' => $bumpState['position']]) }}
                @endif
            </span>
        </div>

        <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2">
            {{-- Free Bump Ready Button --}}
            <button type="button"
                    x-show="canFreeBump"
                    x-cloak
                    :disabled="submitting"
                    @click="submitFreeBump()"
                    data-bump-free-btn
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 px-3.5 py-2 text-xs font-extrabold text-white shadow transition cursor-pointer min-h-[38px]">
                <span x-show="notSubmitting">🔼 {{ __('bump.free_button') }}</span>
                <span x-show="submitting" x-cloak>⏳ {{ __('bump.bumping') }}</span>
            </button>

            {{-- Cooldown Disabled Countdown + Secondary Paid Bump Button --}}
            <div x-show="isOnCooldown" x-cloak class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2">
                <button type="button"
                        disabled
                        data-bump-cooldown-btn
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-gray-100 dark:bg-darkbg-800 px-3 py-2 text-xs font-bold text-gray-500 dark:text-gray-400 cursor-not-allowed min-h-[38px]">
                    <span>⏳</span>
                    <span x-text="cooldownLabel">{{ __('bump.cooldown_template', ['time' => '0m']) }}</span>
                </button>

                <button type="button"
                        x-show="canPaidBump"
                        :disabled="submitting"
                        @click="openPaidModal()"
                        data-bump-paid-btn
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl border border-amber-400 bg-amber-50 hover:bg-amber-100 dark:border-gold-600 dark:bg-amber-950/50 dark:hover:bg-amber-900/60 px-3.5 py-2 text-xs font-extrabold text-amber-900 dark:text-gold-300 shadow-sm transition cursor-pointer min-h-[38px]">
                    ⚡ {{ __('bump.paid_button', ['cost' => $config['paidCost']]) }}
                </button>

                <span x-show="paidCapReached" x-cloak class="text-[11px] font-semibold text-amber-700 dark:text-amber-300">
                    {{ __('bump.cap_reached_note') }}
                </span>
            </div>
        </div>
    </div>

    {{-- Live Inline Toast (Success / Error) --}}
    <div x-show="toastMessage"
         x-cloak
         x-transition
         role="status"
         data-bump-toast
         :class="toastClass"
         class="rounded-xl border px-3.5 py-2.5 text-xs font-bold shadow flex items-center justify-between gap-2">
        <span x-text="toastMessage"></span>
        <button type="button" @click="dismissToast()" class="text-white/80 hover:text-white text-xs font-bold cursor-pointer">✕</button>
    </div>

    {{-- Paid Bump Confirm Modal --}}
    <div x-show="showPaidModal"
         x-cloak
         data-bump-paid-modal
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div @click.away="closePaidModal()"
             class="w-full max-w-md rounded-2xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-700 p-6 shadow-2xl space-y-4 text-left">
            <div class="flex items-start justify-between gap-3">
                <h4 class="font-display text-lg font-extrabold text-gray-900 dark:text-white">
                    ⚡ {{ __('bump.confirm_title') }}
                </h4>
                <button type="button" @click="closePaidModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white text-sm font-bold cursor-pointer">✕</button>
            </div>

            <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                {{ __('bump.confirm_desc') }}
            </p>

            <div class="rounded-xl bg-gray-50 dark:bg-darkbg-900 border border-gray-200 dark:border-gray-700 p-3.5 space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-gray-500 dark:text-gray-400">{{ __('bump.cost_label') }}</span>
                    <strong class="font-mono text-sm text-amber-700 dark:text-gold-400" x-text="costText"></strong>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-gray-500 dark:text-gray-400">{{ __('bump.balance_label') }}</span>
                    <strong class="font-mono text-sm" :class="balanceClass" x-text="balanceText"></strong>
                </div>
            </div>

            {{-- Insufficient Points Notice --}}
            <div x-show="needsPoints" x-cloak class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-3.5 space-y-2">
                <p class="text-xs font-bold text-rose-700 dark:text-rose-300">
                    ⚠️ {{ __('bump.insufficient_title') }}
                </p>
                <a href="{{ route('points.index') }}"
                   data-bump-buy-points
                   class="inline-flex items-center gap-1 rounded-lg bg-rose-600 hover:bg-rose-500 px-3 py-1.5 text-xs font-extrabold text-white shadow transition">
                    🪙 {{ __('bump.buy_points_link') }}
                </a>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" @click="closePaidModal()" class="btn-secondary !text-xs !py-2">
                    {{ __('bump.cancel_btn') }}
                </button>
                <button type="button"
                        x-show="hasEnoughPoints"
                        :disabled="submitting"
                        @click="confirmPaidBump()"
                        data-bump-confirm-paid-btn
                        class="btn-primary !text-xs !py-2 font-extrabold cursor-pointer">
                    <span x-show="notSubmitting">🔼 {{ __('bump.confirm_btn') }}</span>
                    <span x-show="submitting" x-cloak>⏳ {{ __('bump.bumping') }}</span>
                </button>
            </div>
        </div>
    </div>
</div>
