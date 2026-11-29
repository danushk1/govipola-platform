<x-filament-widgets::widget>
    <x-filament::section>
        @php
            $effectivelyLive = $advertisingEnabled && ! $killSwitchActive;
        @endphp
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px;">
            <div>
                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-bottom:4px;">
                    <strong style="font-size:15px;">Advertising Module Feature Switch</strong>
                    <span style="display:inline-block; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:700; {{ $advertisingEnabled ? 'background:#d1fae5; color:#065f46;' : 'background:#f3f4f6; color:#374151;' }}">
                        MODULE_ADVERTISING_ENABLED={{ $advertisingEnabled ? 'true' : 'false' }}
                    </span>
                    @if ($killSwitchActive)
                        <span style="display:inline-block; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:700; background:#fee2e2; color:#991b1b;">
                            ADS_KILL_SWITCH=true (Paused)
                        </span>
                    @endif
                    <span style="display:inline-block; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:700; {{ $effectivelyLive ? 'background:#059669; color:#ffffff;' : 'background:#fef3c7; color:#92400e;' }}">
                        {{ $effectivelyLive ? 'LIVE & ACTIVE' : ($advertisingEnabled ? 'ENABLED BUT PAUSED BY KILL SWITCH' : 'OFF') }}
                    </span>
                </div>
                <p style="margin:0; font-size:12px; opacity:0.78;">
                    When LIVE, activates the Advertiser Portal (/advertise), homepage/listing ad slots, tracking, and Admin Advertising menus. Enabling automatically runs pending migrations if needed.
                </p>
            </div>

            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                <x-filament::button
                    type="button"
                    wire:click="toggleAdvertising"
                    wire:loading.attr="disabled"
                    :color="$advertisingEnabled ? 'danger' : 'success'"
                    style="background-color: {{ $advertisingEnabled ? '#dc2626' : '#059669' }}; color: #ffffff; font-weight: 700;"
                >
                    {{ $advertisingEnabled ? 'Turn OFF Advertising (false)' : 'Turn ON Advertising (true)' }}
                </x-filament::button>

                <x-filament::button
                    type="button"
                    wire:click="toggleKillSwitch"
                    wire:loading.attr="disabled"
                    :color="$killSwitchActive ? 'warning' : 'gray'"
                >
                    {{ $killSwitchActive ? 'Clear Kill Switch' : 'Emergency Kill Switch' }}
                </x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
