<x-filament-panels::page>
    <div class="space-y-6 max-w-4xl">
        {{-- Mode Status Banner --}}
        <div class="rounded-2xl border {{ $isSandbox ? 'border-amber-400/50 bg-amber-50/60 dark:bg-amber-950/20' : 'border-emerald-500/50 bg-emerald-50/60 dark:bg-emerald-950/20' }} p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-3.5 w-3.5 rounded-full {{ $isSandbox ? 'bg-amber-500 animate-pulse' : 'bg-emerald-500' }}"></span>
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">
                            Mode: {{ $isSandbox ? 'Sandbox Testing Mode' : 'Live Production Mode' }}
                        </h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400">
                            Configure gateway provider label, custom endpoint URL, Merchant ID, Secret, and App API keys dynamically.
                        </p>
                    </div>
                </div>
                <x-filament::button wire:click="applyDefaultSandbox" color="warning" size="sm">
                    Reset to Default Sandbox
                </x-filament::button>
            </div>
        </div>

        {{-- Credentials Form --}}
        <form wire:submit.prevent="saveSettings" class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        Gateway Display Label <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" wire:model="gatewayName" placeholder="Online Payment Gateway"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500" required>
                    @error('gatewayName') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        Custom Checkout Endpoint URL (Optional)
                    </label>
                    <input type="url" wire:model="checkoutUrl" placeholder="Leave blank to use default Sandbox/Live URL"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500">
                    @error('checkoutUrl') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        Merchant ID <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" wire:model="merchantId" placeholder="e.g. 1220000"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500" required>
                    @error('merchantId') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        Merchant Secret <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" wire:model="merchantSecret" placeholder="Gateway Merchant Secret"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500" required>
                    @error('merchantSecret') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        API / App ID
                    </label>
                    <input type="text" wire:model="appId" placeholder="Optional API Key / App ID"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        API / App Secret
                    </label>
                    <input type="password" wire:model="appSecret" placeholder="Optional API App Secret"
                           class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500">
                </div>
            </div>

            <div class="pt-2">
                <label class="inline-flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" wire:model="isSandbox" class="h-5 w-5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">
                        Enable Sandbox Mode (Use Sandbox test environment &amp; test cards)
                    </span>
                </label>
            </div>

            {{-- Webhook & Return URLs reference --}}
            <div class="rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700 p-4 space-y-2 text-xs">
                <p class="font-bold text-gray-800 dark:text-gray-200">Gateway Callback / Webhook URLs:</p>
                <div class="grid gap-2 sm:grid-cols-3 font-mono text-[11px]">
                    <div class="p-2 rounded bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                        <span class="block text-gray-400">Notify (Webhook) URL:</span>
                        <span class="text-emerald-600 dark:text-emerald-400 break-all">{{ route('payhere.notify') }}</span>
                    </div>
                    <div class="p-2 rounded bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                        <span class="block text-gray-400">Return URL:</span>
                        <span class="text-emerald-600 dark:text-emerald-400 break-all">{{ route('payhere.return') }}</span>
                    </div>
                    <div class="p-2 rounded bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                        <span class="block text-gray-400">Cancel URL:</span>
                        <span class="text-emerald-600 dark:text-emerald-400 break-all">{{ route('payhere.cancel') }}</span>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <x-filament::button type="submit" color="success" icon="heroicon-m-check-circle">
                    Save Payment Gateway Settings
                </x-filament::button>
            </div>
        </form>

        {{-- Sandbox Domain & Auth Checklist --}}
        <div class="rounded-2xl border border-blue-200 dark:border-blue-900/50 bg-blue-50/50 dark:bg-blue-950/20 p-5 text-xs space-y-2 text-gray-700 dark:text-gray-300">
            <p class="font-bold text-blue-900 dark:text-blue-300">ℹ️ Avoid "Unauthorized payment request" Checklist:</p>
            <ul class="list-disc pl-5 space-y-1">
                <li>Copy your exact <strong>Merchant ID</strong> and full <strong>Merchant Secret</strong> from your Gateway Integrations dashboard and click Save above.</li>
                <li>The domain you open in your browser (e.g. <code>localhost</code> vs <code>127.0.0.1</code>) must match the active <strong>Domain/App</strong> in your Gateway Portal. If your portal has <code>localhost</code>, always browse via <code>http://localhost:5000</code> or <code>http://localhost:8000</code>.</li>
                <li>Keep <strong>Enable Sandbox Mode</strong> checked when using Sandbox keys.</li>
            </ul>
        </div>
    </div>
</x-filament-panels::page>
