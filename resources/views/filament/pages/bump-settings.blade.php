<x-filament-panels::page>
    <div class="space-y-6 max-w-4xl">
        <div class="rounded-2xl border border-emerald-500/40 bg-emerald-50/70 dark:bg-emerald-950/20 p-5 shadow-sm">
            <h2 class="text-base font-bold text-gray-900 dark:text-white">
                Listing Ordering (`rank_at`), Free/Paid Bumps &amp; Boost Rotation
            </h2>
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                Changes are cached, take effect immediately on all open listings, and are recorded in the Audit Log with old and new values.
            </p>
        </div>

        <form wire:submit.prevent="saveSettings" class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm space-y-6">
            {{-- Free Bump Cooldown with Live Preview --}}
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/50 p-4 space-y-2">
                <label for="freeBumpCooldownHours" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">
                    Free bump cooldown (hours) <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <div>
                        <input id="freeBumpCooldownHours"
                               type="number"
                               min="1"
                               max="168"
                               wire:model.live="freeBumpCooldownHours"
                               class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500"
                               required>
                        <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                            Farmers can bump each listing for free once every {{ is_numeric($freeBumpCooldownHours) && (int) $freeBumpCooldownHours >= 1 ? (int) $freeBumpCooldownHours : 'X' }} hours.
                        </p>
                        @error('freeBumpCooldownHours') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-xl bg-emerald-100/80 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-700 px-4 py-3 text-xs font-bold text-emerald-900 dark:text-emerald-200">
                        Live Preview:
                        <span class="block mt-0.5 text-sm font-extrabold">
                            Farmers can free-bump every {{ is_numeric($freeBumpCooldownHours) && (int) $freeBumpCooldownHours >= 1 ? (int) $freeBumpCooldownHours : 12 }} hours
                        </span>
                    </div>
                </div>
            </div>

            {{-- Paid Bump & Rotation Settings --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="paidBumpCostPoints" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        Paid Bump Cost (Points) <span class="text-rose-500">*</span>
                    </label>
                    <input id="paidBumpCostPoints" type="number" min="1" max="1000" wire:model="paidBumpCostPoints"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500" required>
                    @error('paidBumpCostPoints') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="boostRotationMinutes" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        Boost Tier Rotation Window (Minutes) <span class="text-rose-500">*</span>
                    </label>
                    <input id="boostRotationMinutes" type="number" min="1" max="1440" wire:model="boostRotationMinutes"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500" required>
                    @error('boostRotationMinutes') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="maxPaidBumpsPerHour" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        Max Paid Bumps / Listing / Hour <span class="text-rose-500">*</span>
                    </label>
                    <input id="maxPaidBumpsPerHour" type="number" min="1" max="50" wire:model="maxPaidBumpsPerHour"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500" required>
                    @error('maxPaidBumpsPerHour') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="maxPaidBumpsPerDay" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        Max Paid Bumps / Listing / Day <span class="text-rose-500">*</span>
                    </label>
                    <input id="maxPaidBumpsPerDay" type="number" min="1" max="200" wire:model="maxPaidBumpsPerDay"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500" required>
                    @error('maxPaidBumpsPerDay') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Activity Bump --}}
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4 space-y-4">
                <label class="inline-flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" wire:model="activityBumpEnabled" class="h-5 w-5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="text-sm font-bold text-gray-900 dark:text-white">
                        Enable Activity Bump (valid bids from distinct verified buyers refresh rank_at)
                    </span>
                </label>

                <div class="max-w-xs">
                    <label for="activityBumpMinIntervalMinutes" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        Min Interval Between Activity Bumps (Minutes)
                    </label>
                    <input id="activityBumpMinIntervalMinutes" type="number" min="1" max="1440" wire:model="activityBumpMinIntervalMinutes"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500" required>
                    @error('activityBumpMinIntervalMinutes') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <x-filament::button type="submit" color="success" icon="heroicon-m-check-circle">
                    Save Bump &amp; Ranking Settings
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
