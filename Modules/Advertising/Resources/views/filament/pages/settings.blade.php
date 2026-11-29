<x-filament-panels::page>
    <div class="space-y-6 max-w-5xl">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-50/70 dark:bg-emerald-950/20 p-5">
            <div>
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Self-Serve Advertising Controls</h2>
                <p class="text-xs text-gray-600 dark:text-gray-300">Every change is cached for 60s and recorded in Audit Logs with old &amp; new values.</p>
            </div>
            <button type="button"
                    wire:click="seedDefaults"
                    class="rounded-xl border border-emerald-600 px-3.5 py-2 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600/10">
                Seed Default Slots &amp; Rules
            </button>
        </div>

        <form wire:submit.prevent="save" class="space-y-6 rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Formats &amp; Test Mode</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                    @foreach ([
                        'format_top_banner_enabled' => 'Top Banner',
                        'format_side_card_enabled' => 'Side Card',
                        'format_native_feed_card_enabled' => 'Native Feed Card',
                        'format_sticky_bottom_bar_enabled' => 'Sticky Bottom Bar',
                        'format_corner_popup_enabled' => 'Corner Popup',
                        'format_sponsor_line_enabled' => 'Sponsor Line',
                        'test_mode_enabled' => 'Test Mode (Sample Ads for Admin)',
                    ] as $key => $label)
                        <label class="flex items-center gap-2 rounded-xl border border-gray-200 dark:border-gray-700 p-3">
                            <input type="checkbox" wire:model="form.{{ $key }}" class="rounded text-emerald-600">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold mb-1">Native Feed Interval (N)</label>
                    <input type="number" min="1" max="50" wire:model="form.native_feed_interval_n" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Popup Delay (seconds)</label>
                    <input type="number" min="0" max="60" wire:model="form.popup_delay_seconds" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Popup Max Screen %</label>
                    <input type="number" min="5" max="25" wire:model="form.popup_max_screen_share_pct" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Dismiss Remember (Days)</label>
                    <input type="number" min="1" max="90" wire:model="form.popup_dismiss_days" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-gray-200 dark:border-gray-800 pt-4">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="form.vat_enabled" class="rounded text-emerald-600">
                    <span>Enable VAT / Tax</span>
                </label>
                <div>
                    <label class="block text-xs font-bold mb-1">VAT Rate (%)</label>
                    <input type="number" step="0.01" min="0" max="50" wire:model="form.vat_rate_pct" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">District Targeting Multiplier</label>
                    <input type="number" step="0.01" min="1" max="5" wire:model="form.target_district_multiplier" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-gray-200 dark:border-gray-800 pt-4">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="form.payhere_enabled" class="rounded text-emerald-600">
                    <span>Enable PayHere Checkout</span>
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="form.bank_transfer_enabled" class="rounded text-emerald-600">
                    <span>Enable Bank Transfer Slip Upload</span>
                </label>
                <div>
                    <label class="block text-xs font-bold mb-1">Bank Account Details (Shown to Advertisers)</label>
                    <textarea rows="3" wire:model="form.bank_account_details" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Bank Reference Prefix</label>
                    <input type="text" wire:model="form.bank_reference_prefix" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white shadow">
                    Save Advertising Settings
                </button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
