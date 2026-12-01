@props([
    'role' => 'auto', // 'farmer' | 'buyer' | 'auto'
    'title' => null,
    'subtitle' => null,
])

@php
    $user = auth()->user();
    $resolvedRole = $role === 'auto'
        ? ($user && $user->isFarmer() ? 'farmer' : 'buyer')
        : $role;
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $isTa = $locale === 'ta';
    $unreadCount = $user ? $user->unreadNotifications()->count() : 0;

    if ($resolvedRole === 'farmer') {
        $navItems = [
            ['route' => 'farmer.dashboard', 'active' => 'farmer.dashboard', 'icon' => '🌾', 'label' => $isEn ? 'Farmer Desk' : ($isTa ? 'விவசாயி பலகை' : 'ගොවි පුවරුව')],
            ['route' => 'listings.create', 'active' => 'listings.create', 'icon' => '➕', 'label' => $isEn ? 'Post Harvest' : ($isTa ? 'அறுவடையை இடுக' : 'නව අස්වැන්නක්')],
            ['route' => 'bids.my', 'active' => 'bids.my', 'icon' => '🤝', 'label' => $isEn ? 'Incoming Offers' : ($isTa ? 'வந்த விலை முன்மொழிவுகள்' : 'ලැබුණු මිල යෝජනා')],
            ['route' => 'farmer.sales-notebook', 'active' => 'farmer.sales-notebook*', 'icon' => '📒', 'label' => $isEn ? 'Sales Notebook' : ($isTa ? 'விற்பனை ஏடு' : 'විකුණුම් පොත')],
            ['route' => 'farmer.gate-qr', 'active' => 'farmer.gate-qr', 'icon' => '📱', 'label' => $isEn ? 'Gate QR Board' : ($isTa ? 'QR பலகை' : 'ගේට්ටු QR පුවරුව')],
            ['route' => 'points.index', 'active' => 'points.*', 'icon' => '🪙', 'label' => $isEn ? 'Points / Service Credits' : ($isTa ? 'புள்ளிகள்' : 'ලකුණු සහ ගෙවීම්')],
            ['route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => '🔔', 'label' => $isEn ? 'Notifications' : ($isTa ? 'அறிவிப்புகள்' : 'දැනුම්දීම්'), 'badge' => $unreadCount],
        ];
    } else {
        $navItems = [
            ['route' => 'bids.my', 'active' => 'bids.my', 'icon' => '🤝', 'label' => $isEn ? 'My Offers' : ($isTa ? 'எனது விலை முன்மொழிவுகள்' : 'මගේ මිල යෝජනා')],
            ['route' => 'marketplace.index', 'active' => 'marketplace.index', 'icon' => '🛒', 'label' => $isEn ? 'Browse Crops' : ($isTa ? 'சந்தை' : 'අස්වනු වෙළඳපොළ')],
            ['route' => 'wanted.index', 'active' => 'wanted.*', 'icon' => '📋', 'label' => $isEn ? 'Wanted Board' : ($isTa ? 'தேவை பலகை' : 'තොග ඉල්ලීම්')],
            ['route' => 'alerts.index', 'active' => 'alerts.*', 'icon' => '⏰', 'label' => $isEn ? 'Saved Alerts' : ($isTa ? 'எச்சரிக்கைகள்' : 'මිල ඇඟවීම්')],
            ['route' => 'points.index', 'active' => 'points.*', 'icon' => '🪙', 'label' => $isEn ? 'Points / Service Credits' : ($isTa ? 'புள்ளிகள்' : 'ලකුණු සහ ගෙවීම්')],
            ['route' => 'market-prices.index', 'active' => 'market-prices.*', 'icon' => '📊', 'label' => $isEn ? 'Market Prices' : ($isTa ? 'சந்தை விலைகள்' : 'වෙළඳපොළ මිල')],
            ['route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => '🔔', 'label' => $isEn ? 'Notifications' : ($isTa ? 'அறிவிப்புகள்' : 'දැනුම්දීම්'), 'badge' => $unreadCount],
        ];
    }
@endphp

<div class="mx-auto max-w-7xl px-3 sm:px-6 py-3 sm:py-6 lg:px-8 overflow-x-clip">
    <div class="flex flex-col gap-4 sm:gap-6 lg:flex-row lg:items-start min-w-0">
        {{-- Desktop Sticky Sidebar --}}
        <aside class="hidden lg:block w-64 shrink-0 sticky top-20 space-y-4">
            <div class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-darkbg-800">
                @if($user)
                    <div class="flex items-center gap-3 pb-3 mb-3 border-b border-gray-100 dark:border-gray-800">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-700 text-sm font-extrabold text-white shadow-sm">
                            {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-[#1F2937] dark:text-white">{{ $user->name }}</p>
                            <p class="text-[11px] font-semibold text-primary-700 dark:text-gold-400">
                                {{ $resolvedRole === 'farmer' ? ($isEn ? 'Farmer Account' : ($isTa ? 'விவசாயி' : 'ගොවි ගිණුම')) : ($isEn ? 'Buyer Account' : ($isTa ? 'கொள்வனவாளர்' : 'ගැනුම්කරු ගිණුම')) }} · 🪙 {{ $user->pointsBalance() }}
                            </p>
                        </div>
                    </div>
                @endif

                <nav class="space-y-1" aria-label="Workspace Navigation">
                    @foreach($navItems as $item)
                        @php $isActive = request()->routeIs($item['active']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="sidebar-link {{ $isActive ? 'sidebar-link-active' : 'sidebar-link-idle' }}">
                            <span class="text-base leading-none">{{ $item['icon'] }}</span>
                            <span class="flex-1 truncate">{{ $item['label'] }}</span>
                            @if(!empty($item['badge']) && $item['badge'] > 0)
                                <span class="rounded-full bg-gold-500 px-2 py-0.5 text-[10px] font-bold text-white">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach

                    @if($resolvedRole === 'farmer' && !empty($user?->getAttributes()['shop_slug']))
                        <a href="{{ route('shop.show', $user->shop_slug) }}" class="sidebar-link sidebar-link-idle">
                            <span class="text-base leading-none">🏪</span>
                            <span class="flex-1 truncate">{{ __('common.nav.my_shop') }}</span>
                        </a>
                    @endif

                    @if($user && ($user->isFinance() || $user->isSuperAdmin() || $user->isModerator()))
                        <a href="{{ route('finance.bank-slips') }}"
                           class="sidebar-link {{ request()->routeIs('finance.*') ? 'sidebar-link-active' : 'sidebar-link-idle' }}">
                            <span class="text-base leading-none">🏦</span>
                            <span class="flex-1 truncate">{{ $isEn ? 'Finance Slips' : 'බැංකු තැන්පතු' }}</span>
                        </a>
                    @endif
                </nav>
            </div>
        </aside>

        {{-- Mobile Quick Workspace Strip --}}
        <div class="lg:hidden -mx-3 px-3 sm:mx-0 sm:px-0 min-w-0 overflow-x-auto no-scrollbar">
            <div class="flex items-center gap-2 pb-1">
                @foreach($navItems as $item)
                    @php $isActive = request()->routeIs($item['active']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-2 text-xs font-bold transition min-h-[40px] {{ $isActive ? 'bg-primary-700 text-white shadow-sm' : 'bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200' }}">
                        <span>{{ $item['icon'] }}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Main Workspace Body --}}
        <div class="min-w-0 flex-1 space-y-6">
            @if($title)
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-darkbg-800">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-[#1F2937] dark:text-white">{{ $title }}</h1>
                        @if($subtitle)
                            <p class="mt-1 text-xs sm:text-sm text-[#6B7280] dark:text-gray-400">{{ $subtitle }}</p>
                        @endif
                    </div>
                    @if(isset($actions))
                        <div class="flex flex-wrap items-center gap-2">
                            {{ $actions }}
                        </div>
                    @endif
                </div>
            @endif

            {{ $slot }}
        </div>
    </div>
</div>
