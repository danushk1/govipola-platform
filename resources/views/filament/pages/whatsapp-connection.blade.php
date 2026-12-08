<x-filament-panels::page>
    <div @if($gatewayOnline && in_array($status, ['waiting_qr', 'connecting'])) wire:poll.4s="refreshStatus" @endif class="space-y-6 max-w-4xl">
        {{-- Status Hero Card --}}
        <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex h-3.5 w-3.5 rounded-full {{ !$gatewayOnline ? 'bg-rose-500' : ($status === 'connected' ? 'bg-emerald-500 animate-pulse' : ($status === 'waiting_qr' ? 'bg-amber-500 animate-ping' : 'bg-rose-500')) }}"></span>
                        <h2 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">
                            Status:
                            <span class="capitalize {{ !$gatewayOnline ? 'text-rose-600 dark:text-rose-400 font-extrabold' : ($status === 'connected' ? 'text-emerald-600 dark:text-emerald-400 font-extrabold' : '') }}">
                                {{ !$gatewayOnline ? 'Offline (Saved: ' . str_replace('_', ' ', $status) . ')' : str_replace('_', ' ', $status) }}
                            </span>
                        </h2>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $gatewayOnline ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-300' }}">
                            {{ $gatewayOnline ? '● Node Daemon Online (Port 3000)' : '○ Node Daemon Offline' }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Multi-Device WhatsApp Web gateway with HMAC-SHA256 signature security and persistent auth state.
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-filament::button wire:click="refreshStatus" color="gray" icon="heroicon-m-arrow-path">
                        Refresh
                    </x-filament::button>

                    @if($status !== 'connected')
                        <x-filament::button wire:click="startGateway" color="success" icon="heroicon-m-qr-code">
                            Get WhatsApp QR
                        </x-filament::button>
                    @else
                        <x-filament::button wire:click="disconnectGateway" color="danger" icon="heroicon-m-power">
                            Disconnect Session
                        </x-filament::button>
                    @endif
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-gray-100 dark:border-gray-800 pt-4 text-sm">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">Connected Phone</span>
                    <p class="mt-1 font-mono font-bold text-gray-900 dark:text-white">{{ $connectedPhone ?? '— Not Connected —' }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">Connected At</span>
                    <p class="mt-1 font-mono text-gray-900 dark:text-white">{{ $connectedAt ? \Carbon\Carbon::parse($connectedAt)->diffForHumans() : '—' }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">Last Heartbeat</span>
                    <p class="mt-1 font-mono text-gray-900 dark:text-white">{{ $lastHeartbeat ? \Carbon\Carbon::parse($lastHeartbeat)->diffForHumans() : '—' }}</p>
                </div>
            </div>
        </div>

        {{-- Authentic WhatsApp QR Code Section (Compact 224x224 box, never full screen) --}}
        @if($gatewayOnline && in_array($status, ['waiting_qr', 'connecting']))
            <div class="rounded-2xl border-2 border-dashed border-emerald-400 bg-emerald-50/40 dark:bg-emerald-950/20 p-6 sm:p-8 text-center">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">📱 Scan with Real WhatsApp Mobile App</h3>
                <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-300 max-w-md mx-auto">
                    Open <strong>WhatsApp</strong> &rarr; <strong>Linked Devices</strong> &rarr; <strong>Link a Device</strong> and scan the QR code below:
                </p>

                <div class="mt-5 mx-auto flex items-center justify-center rounded-2xl bg-white p-4 shadow-xl border-2 border-emerald-500/40" style="width: 248px; height: 248px;">
                    @if($qrCode)
                        <img wire:key="wa-qr-{{ md5($qrCode) }}"
                             src="{{ $qrCode }}"
                             alt="WhatsApp Official QR Code"
                             style="width: 216px; height: 216px; max-width: 216px; max-height: 216px; display: block; object-fit: contain;" />
                    @else
                        <div class="flex flex-col items-center justify-center text-gray-500">
                            <x-filament::loading-indicator class="h-8 w-8 text-emerald-600" />
                            <span class="mt-2 text-xs font-medium">Connecting to WhatsApp servers...</span>
                        </div>
                    @endif
                </div>

                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                    The QR stays steady until WhatsApp refreshes it (~25s) or your phone connects.
                </p>
            </div>
        @endif

        {{-- Always warn clearly when Node.js wa-gateway daemon is offline (even if DB still has an old connected row) --}}
        @if(! $gatewayOnline)
            <div class="rounded-2xl border-2 border-rose-300 dark:border-rose-700/70 bg-rose-50/70 dark:bg-rose-950/30 p-5 text-sm space-y-2">
                <h3 class="font-bold text-rose-900 dark:text-rose-300">⚠️ Node.js WhatsApp Gateway (Port 3000) is Offline</h3>
                <p class="text-xs text-gray-700 dark:text-gray-300 leading-relaxed">
                    No WhatsApp OTP, bid alert, or test messages can be delivered while the Node.js <code>wa-gateway</code> process is stopped (even if the database remembers an older linked session). Start the gateway service on port 3000:
                </p>
                <pre class="rounded-lg bg-gray-900 text-emerald-400 p-2.5 text-xs font-mono overflow-x-auto">cd wa-gateway && node index.js</pre>
                <p class="text-[11px] text-gray-600 dark:text-gray-400">Once started, click <strong>Refresh</strong> above (saved QR auth resumes automatically if still valid, or click <strong>Get WhatsApp QR</strong>).</p>
            </div>
        @endif

        {{-- Quick Sandbox Mode Card (when disconnected) --}}
        @if($status !== 'connected')
            <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-5 space-y-3">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">⚡ Sandbox / Demo Connect (Testing Only)</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Link a simulated number in local testing mode to test Govipola order &amp; bid alert logs without a physical phone:
                </p>
                <div class="flex gap-2">
                    <input type="text" wire:model="manualPairPhone" placeholder="+94770000001" class="text-xs rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-800 px-3 py-2 w-full font-mono text-gray-900 dark:text-white">
                    <x-filament::button wire:click="connectSimulatedSession" color="warning" size="sm">
                        Activate Sandbox
                    </x-filament::button>
                </div>
            </div>
        @endif

        {{-- Test Message Dispatch Card --}}
        <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">🚀 Test WhatsApp Message Dispatch</h3>
            <p class="mt-1 text-xs text-gray-500">Send a test WhatsApp message to any Sri Lankan number (e.g. 0771234567).</p>

            <form wire:submit.prevent="sendTestMessage" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Recipient Phone</label>
                    <input type="text" wire:model="testPhone" placeholder="07XXXXXXXX or +947XXXXXXXX" class="mt-1 block w-full rounded-xl border border-gray-300 dark:border-gray-700 dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500" required>
                    @error('testPhone')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Message Content</label>
                    <input type="text" wire:model="testText" class="mt-1 block w-full rounded-xl border border-gray-300 dark:border-gray-700 dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:border-emerald-500 focus:ring-emerald-500" required>
                    @error('testText')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex items-end">
                    <x-filament::button type="submit" color="primary" icon="heroicon-m-paper-airplane" class="w-full">
                        Send WhatsApp Message
                    </x-filament::button>
                </div>
            </form>
        </div>
    </div>
</x-filament-panels::page>
