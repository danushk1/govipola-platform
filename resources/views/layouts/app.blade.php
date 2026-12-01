<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

@php
    $brandManager = app(\App\Services\BrandManager::class);
    $brandLocale = app()->getLocale();
    $brandWordmark = $brandManager->wordmark($brandLocale);
    $seoTitle = $brandManager->get('seo_title', $brandLocale);
    $seoDescription = $brandManager->get('seo_description', $brandLocale);
    $ogImage = $brandManager->ogImageUrl();
    $orgSchema = $brandManager->organizationStructuredData($brandLocale);
@endphp

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csp-nonce" content="{{ $csp_nonce ?? '' }}">
    <title>@yield('title', $seoTitle)</title>
    <meta name="description" content="@yield('meta_description', $seoDescription)">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $brandWordmark }}">
    <meta property="og:title" content="@yield('title', $seoTitle)">
    <meta property="og:description" content="@yield('meta_description', $seoDescription)">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

    <!-- PWA & Mobile Web App Meta (Android + iPhone / iOS Standalone) -->
    <link rel="manifest" href="/manifest.webmanifest" crossorigin="use-credentials">
    <link rel="icon" type="image/png" sizes="192x192" href="/images/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/images/icons/apple-touch-icon-180.png">
    <link rel="apple-touch-icon" sizes="167x167" href="/images/icons/apple-touch-icon-167.png">
    <link rel="apple-touch-icon" sizes="152x152" href="/images/icons/apple-touch-icon-152.png">
    <link rel="apple-touch-icon" sizes="120x120" href="/images/icons/apple-touch-icon-120.png">
    <link rel="apple-touch-startup-image" href="/images/icons/icon-512.png">
    <meta name="theme-color" content="#14532d">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $brandWordmark }}">
    <meta name="format-detection" content="telephone=no">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script nonce="{{ $csp_nonce ?? '' }}">
        (function() {
            var theme = localStorage.getItem('theme');
            if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }

            window.toggleSiteTheme = function() {
                var html = document.documentElement;
                var isDark = html.classList.toggle('dark');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
                window.dispatchEvent(new CustomEvent('theme-changed', {
                    detail: {
                        dark: isDark
                    }
                }));
                return isDark;
            };
            window.deferredPwaPrompt = null;
            window.addEventListener('beforeinstallprompt', function(e) {
                e.preventDefault();
                window.deferredPwaPrompt = e;
                window.dispatchEvent(new CustomEvent('pwa-install-available'));
            });
            window.addEventListener('appinstalled', function() {
                window.deferredPwaPrompt = null;
            });
        })();
    </script>
    <style nonce="{{ $csp_nonce ?? '' }}">
        [x-cloak] {
            display: none !important;
        }

        /* iOS Safari / Standalone Notch & Home Indicator Safe Areas */
        @supports (padding: env(safe-area-inset-top)) {
            .ios-safe-top {
                padding-top: env(safe-area-inset-top);
            }

            .ios-safe-bottom {
                padding-bottom: max(0.25rem, env(safe-area-inset-bottom));
            }
        }
    </style>
</head>

<body
    class="flex flex-col min-h-screen w-full overflow-x-clip bg-cream-100 text-gray-900 dark:bg-darkbg-900 dark:text-gray-100 antialiased selection:bg-primary-700 selection:text-white pb-20 md:pb-0"
    x-data="{ ...govipolaApp(), quickPointsModal: {{ auth()->check() && session('open_points_packages') ? 'true' : 'false' }} }">

    <!-- Top Notice / Announcement Bar (if active) -->
    @if (isset($activeAnnouncement))
        <div class="bg-gold-500 text-white text-xs sm:text-sm font-medium py-2 px-4 text-center">
            <span>{{ $activeAnnouncement->content }}</span>
        </div>
    @endif

    <!-- Glassmorphic Navbar -->
    <header class="glass-nav ios-safe-top">
        @php
            $navUser = auth()->user();
            $navBidsBadgeCount = 0;
            if ($navUser) {
                $navPlacedBidsCount = \App\Models\Bid::where('buyer_id', $navUser->id)
                    ->whereIn('status', [\App\Models\Bid::STATUS_ACTIVE, \App\Models\Bid::STATUS_WON])
                    ->count();
                $navIncomingBidsCount = $navUser->isFarmer()
                    ? \App\Models\Bid::whereHas('listing', fn($q) => $q->where('farmer_id', $navUser->id))
                        ->where('status', \App\Models\Bid::STATUS_ACTIVE)
                        ->count()
                    : 0;
                $navBidsBadgeCount = $navUser->isFarmer()
                    ? $navIncomingBidsCount + $navPlacedBidsCount
                    : $navPlacedBidsCount;
            }
        @endphp

        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-2 sm:gap-3 h-14 sm:h-16">
                <!-- Left: Brand Logo & Wordmark from BrandManager -->
                <div class="flex items-center shrink-0">
                    <a href="{{ route('marketplace.index') }}" class="flex items-center gap-2.5 min-h-[44px] group">
                        @if ($brandManager->logoUrl())
                            <img src="{{ $brandManager->logoUrl() }}" alt="{{ $brandWordmark }}"
                                class="h-9 w-auto max-w-[120px] rounded-xl object-contain">
                        @else
                            <span
                                class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-xl bg-primary-700 text-white font-extrabold text-sm shadow-sm group-hover:scale-105 transition-transform duration-200">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 3v18m0-18c-3.5 0-6 2.5-6 6 0 2.5 1.8 4.6 6 5m0-11c3.5 0 6 2.5 6 6 0 2.5-1.8 4.6-6 5" />
                                </svg>
                            </span>
                        @endif
                        <div class="flex flex-col leading-tight">
                            <span
                                class="font-extrabold text-base sm:text-lg tracking-tight text-primary-800 dark:text-white">{{ $brandWordmark }}</span>
                            <span
                                class="hidden sm:block text-[10px] text-[#6B7280] dark:text-emerald-300/90 font-semibold truncate max-w-[165px]">{{ $brandManager->get('slogan', $brandLocale) }}</span>
                        </div>
                    </a>
                </div>

                <!-- Center: Clean Single-Line Primary Links -->
                <nav
                    class="hidden lg:flex items-center gap-1 text-sm font-semibold text-[#1F2937] dark:text-gray-200 whitespace-nowrap">
                    <a href="{{ route('marketplace.index') }}"
                        class="inline-flex items-center min-h-[44px] px-3 py-2 rounded-full transition-all whitespace-nowrap {{ request()->routeIs('marketplace.*') && !request()->filled('vertical') ? 'bg-primary-50 text-primary-800 border border-primary-200/80 font-bold dark:bg-white/10 dark:text-gold-400 dark:border-white/10' : 'hover:bg-primary-50/70 hover:text-primary-800 dark:hover:bg-white/10 dark:hover:text-white' }}">
                        {{ __('common.nav.marketplace') }}
                    </a>

                    <a href="{{ route('wanted.index') }}"
                        class="inline-flex items-center min-h-[44px] px-3 py-2 rounded-full transition-all whitespace-nowrap {{ request()->routeIs('wanted.*') ? 'bg-primary-50 text-primary-800 border border-primary-200/80 font-bold dark:bg-white/10 dark:text-gold-400 dark:border-white/10' : 'hover:bg-primary-50/70 hover:text-primary-800 dark:hover:bg-white/10 dark:hover:text-white' }}">
                        {{ __('common.nav.wanted_board') }}
                    </a>

                    <a href="{{ route('marketplace.index') }}#how-it-works"
                        class="inline-flex items-center min-h-[44px] px-3 py-2 rounded-full transition-all whitespace-nowrap hover:bg-primary-50/70 hover:text-primary-800 dark:hover:bg-white/10 dark:hover:text-white">
                        {{ __('home.how_it_works', ['brand' => $brandWordmark]) }}
                    </a>

                    <!-- Categories Dropdown Menu -->
                    <div class="relative" x-data="{ catMenuOpen: false }">
                        <button type="button" @click.stop="catMenuOpen = !catMenuOpen"
                            class="inline-flex items-center gap-1.5 min-h-[44px] px-3 py-2 rounded-full transition-all whitespace-nowrap hover:bg-primary-50/70 hover:text-primary-800 dark:hover:bg-white/10 dark:hover:text-white cursor-pointer"
                            :aria-expanded="catMenuOpen.toString()" aria-haspopup="true">
                            <span>{{ __('home.categories') }}</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200"
                                :class="catMenuOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="catMenuOpen" @click.outside="catMenuOpen = false"
                            @keydown.escape.window="catMenuOpen = false" x-cloak
                            class="absolute left-0 mt-2 w-64 rounded-2xl bg-white dark:bg-darkbg-800 shadow-2xl border border-gray-200/80 dark:border-gray-700 p-2 z-50 text-xs">
                            <a href="{{ route('marketplace.index', ['vertical' => 'produce']) }}#harvests"
                                @click="catMenuOpen = false"
                                class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl font-bold text-primary-800 dark:text-emerald-300 hover:bg-primary-50 dark:hover:bg-darkbg-900">
                                <span>{{ $brandManager->get('tile_produce_label', $brandLocale) }}</span>
                                <span aria-hidden="true">→</span>
                            </a>
                            <a href="{{ route('marketplace.index', ['vertical' => 'produce', 'category_slug' => 'paddy']) }}#harvests"
                                @click="catMenuOpen = false"
                                class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl font-semibold text-gray-700 dark:text-gray-200 hover:bg-primary-50 dark:hover:bg-darkbg-900">
                                <span>{{ __('home.paddy_other_crops') }}</span>
                                <span aria-hidden="true">→</span>
                            </a>
                            <div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>
                            <a href="{{ route('marketplace.index', ['vertical' => 'vehicles', 'category_slug' => 'tractors']) }}#vehicles"
                                @click="catMenuOpen = false"
                                class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl font-semibold text-gray-700 dark:text-gray-200 hover:bg-blue-50 dark:hover:bg-darkbg-900">
                                <span>{{ __('home.cat_tractors') }}</span>
                                <span aria-hidden="true">→</span>
                            </a>
                            <a href="{{ route('marketplace.index', ['vertical' => 'vehicles', 'category_slug' => 'lorries']) }}#vehicles"
                                @click="catMenuOpen = false"
                                class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl font-semibold text-gray-700 dark:text-gray-200 hover:bg-blue-50 dark:hover:bg-darkbg-900">
                                <span>{{ __('home.cat_lorries') }}</span>
                                <span aria-hidden="true">→</span>
                            </a>
                            <a href="{{ route('marketplace.index', ['vertical' => 'vehicles', 'category_slug' => 'pickups']) }}#vehicles"
                                @click="catMenuOpen = false"
                                class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl font-semibold text-gray-700 dark:text-gray-200 hover:bg-blue-50 dark:hover:bg-darkbg-900">
                                <span>{{ __('home.cat_pickups') }}</span>
                                <span aria-hidden="true">→</span>
                            </a>
                            <a href="{{ route('marketplace.index', ['vertical' => 'vehicles', 'category_slug' => 'three-wheelers']) }}#vehicles"
                                @click="catMenuOpen = false"
                                class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl font-semibold text-gray-700 dark:text-gray-200 hover:bg-blue-50 dark:hover:bg-darkbg-900">
                                <span>{{ __('home.cat_three_wheelers') }}</span>
                                <span aria-hidden="true">→</span>
                            </a>
                            <div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>
                            <a href="{{ route('marketplace.index') }}#categories" @click="catMenuOpen = false"
                                class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-xl font-bold text-blue-700 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-darkbg-900">
                                <span>{{ __('home.browse_all_categories') }}</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </div>

                    <a href="{{ route('legal.points-packages') }}"
                        class="inline-flex items-center min-h-[44px] px-3 py-2 rounded-full transition-all whitespace-nowrap {{ request()->routeIs('legal.points-packages') ? 'bg-primary-50 text-primary-800 border border-primary-200/80 font-bold dark:bg-white/10 dark:text-gold-400 dark:border-white/10' : 'hover:bg-primary-50/70 hover:text-primary-800 dark:hover:bg-white/10 dark:hover:text-white' }}">
                        {{ app()->getLocale() === 'en' ? 'Points Packages' : 'ලකුණු පැකේජ' }}
                    </a>

                    @if (\Illuminate\Support\Facades\Route::has('ads.auth'))
                        <a href="{{ route('ads.auth') }}"
                            class="inline-flex items-center min-h-[44px] px-3 py-2 rounded-full transition-all whitespace-nowrap hover:bg-primary-50/70 hover:text-primary-800 dark:hover:bg-white/10 dark:hover:text-white">
                            {{ app()->getLocale() === 'en' ? 'Advertise' : (app()->getLocale() === 'ta' ? 'விளம்பரம்' : 'දැන්වීම්') }}
                        </a>
                    @endif

                    @auth
                        <a href="{{ route('bids.my') }}"
                            class="inline-flex items-center gap-1.5 min-h-[44px] px-3 py-2 rounded-full transition-all whitespace-nowrap {{ request()->routeIs('bids.my') ? 'bg-primary-50 text-primary-800 border border-primary-200/80 font-bold dark:bg-white/10 dark:text-gold-400 dark:border-white/10' : 'hover:bg-primary-50/70 hover:text-primary-800 dark:hover:bg-white/10 dark:hover:text-white' }}">
                            <span>{{ __('common.nav.my_bids') }}</span>
                            @if ($navBidsBadgeCount > 0)
                                <span
                                    class="inline-flex h-5 min-w-[20px] px-1.5 items-center justify-center rounded-full bg-gold-500 text-[11px] font-black text-white shadow-sm">
                                    {{ $navBidsBadgeCount }}
                                </span>
                            @endif
                        </a>

                        @if ($navUser->isFarmer())
                            <a href="{{ route('farmer.dashboard') }}"
                                class="inline-flex items-center min-h-[44px] px-3 py-2 rounded-full transition-all whitespace-nowrap {{ request()->routeIs('farmer.*') ? 'bg-primary-50 text-primary-800 border border-primary-200/80 font-bold dark:bg-white/10 dark:text-gold-400 dark:border-white/10' : 'hover:bg-primary-50/70 hover:text-primary-800 dark:hover:bg-white/10 dark:hover:text-white' }}">
                                {{ __('common.nav.farmer_dashboard') }}
                            </a>
                        @endif
                    @endauth
                </nav>

                <!-- Right: Farmer CTA, Points, Bell, Lang, Theme, Clean Account Dropdown -->
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 whitespace-nowrap">
                    @auth
                        @if ($navUser->isFarmer())
                            <a href="{{ route('listings.create') }}"
                                class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-primary-700 hover:bg-primary-800 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm transition whitespace-nowrap min-h-[38px]">
                                <span>+</span>
                                <span>{{ __('common.nav.create_listing') }}</span>
                            </a>
                        @endif

                        <!-- Points Pill -->
                        <a href="{{ route('points.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-full bg-gold-50 dark:bg-primary-800/90 hover:bg-gold-100 dark:hover:bg-primary-800 border border-gold-500/40 px-2.5 sm:px-3 py-1.5 text-xs font-extrabold text-gold-700 dark:text-gold-400 shadow-sm transition whitespace-nowrap min-h-[38px]"
                            title="{{ __('points.label') }}">
                            <svg class="w-4 h-4 text-gold-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z"
                                    clip-rule="evenodd" />
                            </svg>
                            <span>{{ $navUser->points_balance }}</span>
                            <span
                                class="hidden sm:inline text-[11px] text-gray-600 dark:text-white/80 font-semibold">{{ __('points.label') }}</span>
                        </a>

                        <!-- Notifications Bell -->
                        <a href="{{ route('notifications.index') }}"
                            class="relative p-2 rounded-full text-gray-600 dark:text-white/90 hover:text-primary-800 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/10 transition"
                            title="{{ __('common.nav.notifications') }}"
                            aria-label="{{ __('common.nav.notifications') }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            @php $unreadCount = $navUser->unreadNotifications->count(); @endphp
                            @if ($unreadCount > 0)
                                <span
                                    class="absolute top-1 right-1 flex h-4 min-w-[16px] px-1 items-center justify-center rounded-full bg-red-500 text-[10px] font-bold text-white">
                                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                </span>
                            @endif
                        </a>
                    @else
                        <!-- Compact Install App Button for Guests -->
                        <!-- Compact Install App Button for Guests (Desktop/Tablet; also available in Mobile Drawer) -->
                        <button type="button" x-show="!isStandalone" @click="triggerInstallApp()"
                            class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 dark:bg-emerald-500/20 hover:bg-primary-100 dark:hover:bg-emerald-500/35 border border-primary-200 dark:border-emerald-300/40 px-2.5 sm:px-3 py-1.5 text-[11px] sm:text-xs font-bold text-primary-800 dark:text-emerald-100 shadow-sm transition min-h-[38px] whitespace-nowrap cursor-pointer"
                            class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-primary-50 dark:bg-emerald-500/20 hover:bg-primary-100 dark:hover:bg-emerald-500/35 border border-primary-200 dark:border-emerald-300/40 px-2.5 sm:px-3 py-1.5 text-[11px] sm:text-xs font-bold text-primary-800 dark:text-emerald-100 shadow-sm transition min-h-[38px] whitespace-nowrap cursor-pointer"
                            title="{{ __('common.nav.install_app') }}">
                            <svg class="w-4 h-4 text-primary-700 dark:text-gold-400 shrink-0" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            <span class="hidden sm:inline">{{ __('common.nav.install_app') }}</span>
                            <span class="sm:hidden">App</span>
                            <span>{{ __('common.nav.install_app') }}</span>
                        </button>
                    @endauth

                    <!-- Language Selector Dropdown (EN / සිං / தமிழ்) -->
                    <div class="relative" x-data="{ langOpen: false }">
                        @php
                            $currentLocaleShort =
                                app()->getLocale() === 'si' ? 'සිං' : (app()->getLocale() === 'ta' ? 'தமிழ்' : 'EN');
                        @endphp
                        <button type="button" @click.stop="langOpen = !langOpen"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full text-xs font-semibold text-gray-700 dark:text-white/90 bg-gray-100 dark:bg-white/10 hover:bg-gray-200/80 dark:hover:bg-white/20 transition min-h-[44px] cursor-pointer"
                            aria-label="Switch Language">
                            <span class="font-bold">{{ $currentLocaleShort }}</span>
                            <svg class="w-3 h-3 text-gray-500 dark:text-white/70 transition-transform duration-200"
                                :class="langOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="langOpen" @click.outside="langOpen = false"
                            @keydown.escape.window="langOpen = false" x-cloak
                            class="absolute right-0 mt-2 w-40 rounded-xl bg-white dark:bg-darkbg-800 shadow-xl border border-gray-100 dark:border-gray-700 py-1.5 z-50 text-xs font-medium">
                            <a href="{{ route('lang.switch', 'en') }}" @click="langOpen = false"
                                class="flex items-center justify-between px-3 py-2 min-h-[40px] text-gray-700 dark:text-gray-200 hover:bg-primary-50 dark:hover:bg-darkbg-900 {{ app()->getLocale() === 'en' ? 'font-bold text-primary-700 dark:text-gold-400 bg-primary-50/60 dark:bg-darkbg-950/60' : '' }}">
                                <span>EN · English</span>
                                @if (app()->getLocale() === 'en')
                                    <span class="text-primary-700 dark:text-gold-400 font-bold">✓</span>
                                @endif
                            </a>
                            <a href="{{ route('lang.switch', 'si') }}" @click="langOpen = false"
                                class="flex items-center justify-between px-3 py-2 min-h-[40px] text-gray-700 dark:text-gray-200 hover:bg-primary-50 dark:hover:bg-darkbg-900 {{ app()->getLocale() === 'si' ? 'font-bold text-primary-700 dark:text-gold-400 bg-primary-50/60 dark:bg-darkbg-950/60' : '' }}">
                                <span>සිං · සිංහල</span>
                                @if (app()->getLocale() === 'si')
                                    <span class="text-primary-700 dark:text-gold-400 font-bold">✓</span>
                                @endif
                            </a>
                            <a href="{{ route('lang.switch', 'ta') }}" @click="langOpen = false"
                                class="flex items-center justify-between px-3 py-2 min-h-[40px] text-gray-700 dark:text-gray-200 hover:bg-primary-50 dark:hover:bg-darkbg-900 {{ app()->getLocale() === 'ta' ? 'font-bold text-primary-700 dark:text-gold-400 bg-primary-50/60 dark:bg-darkbg-950/60' : '' }}">
                                <span>தமிழ் · Tamil</span>
                                @if (app()->getLocale() === 'ta')
                                    <span class="text-primary-700 dark:text-gold-400 font-bold">✓</span>
                                @endif
                            </a>
                        </div>
                    </div>

                    <!-- Theme Toggle -->
                    <!-- Theme Toggle (Desktop/Tablet; also available inside Mobile Drawer) -->
                    <button type="button" @click="toggleTheme()"
                        class="p-2 rounded-full text-gray-600 dark:text-white/90 hover:text-primary-800 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/10 transition cursor-pointer relative"
                        class="hidden sm:inline-flex p-2 rounded-full text-gray-600 dark:text-white/90 hover:text-primary-800 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/10 transition cursor-pointer relative"
                        aria-label="Toggle Theme" title="Toggle Light / Dark Mode">
                        <svg class="w-4 h-4 dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                        <svg class="w-4 h-4 hidden dark:block text-gold-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </button>

                    <!-- Auth: Clean Account Dropdown -->
                    @auth
                        <div class="relative hidden lg:block" x-data="{ accountOpen: false }">
                            <button type="button" @click.stop="accountOpen = !accountOpen"
                                class="inline-flex items-center gap-2 rounded-full bg-gray-100 dark:bg-white/10 hover:bg-gray-200/80 dark:hover:bg-white/20 border border-gray-200 dark:border-white/15 pl-1.5 pr-2.5 py-1 text-xs font-semibold text-[#1F2937] dark:text-white transition cursor-pointer min-h-[38px]">
                                <span
                                    class="flex h-6 w-6 items-center justify-center rounded-full bg-primary-700 text-white font-black text-[11px]">
                                    {{ mb_strtoupper(mb_substr($navUser->name, 0, 1)) }}
                                </span>
                                <span class="max-w-[90px] truncate">{{ strtok($navUser->name, ' ') }}</span>
                                <svg class="w-3.5 h-3.5 text-gray-500 dark:text-white/70 transition-transform duration-200"
                                    :class="accountOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="accountOpen" @click.outside="accountOpen = false"
                                @keydown.escape.window="accountOpen = false" x-cloak
                                class="absolute right-0 mt-2 w-60 rounded-2xl bg-white dark:bg-darkbg-800 shadow-2xl border border-gray-100 dark:border-gray-700 py-2 z-50 text-xs">
                                <div class="px-4 py-2.5 border-b border-gray-100 dark:border-gray-700/80">
                                    <p class="font-bold text-gray-900 dark:text-white truncate">{{ $navUser->name }}</p>
                                    <span
                                        class="inline-block mt-1 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $navUser->isFarmer() ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300' }}">
                                        {{ $navUser->isFarmer() ? '👨‍🌾 Farmer' : '🛒 Buyer' }}
                                    </span>
                                </div>

                                <div class="py-1.5 space-y-0.5">
                                    @if ($navUser->isFarmer())
                                        <a href="{{ route('farmer.dashboard') }}"
                                            class="flex items-center gap-2.5 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-primary-50 dark:hover:bg-darkbg-900 font-semibold">
                                            <span>🚜</span>
                                            <span>{{ __('common.nav.farmer_dashboard') }}</span>
                                        </a>
                                        <a href="{{ route('farmer.sales-notebook') }}"
                                            class="flex items-center gap-2.5 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-primary-50 dark:hover:bg-darkbg-900 font-medium">
                                            <span>📒</span>
                                            <span>{{ __('common.nav.sales_notebook') }}</span>
                                        </a>
                                        <a href="{{ route('farmer.gate-qr') }}"
                                            class="flex items-center gap-2.5 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-primary-50 dark:hover:bg-darkbg-900 font-medium">
                                            <span>📱</span>
                                            <span>{{ __('common.nav.gate_qr') }}</span>
                                        </a>
                                        @if (!empty($navUser->getAttributes()['shop_slug']))
                                            <a href="{{ route('shop.show', $navUser->shop_slug) }}"
                                                class="flex items-center gap-2.5 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-primary-50 dark:hover:bg-darkbg-900 font-medium">
                                                <span>🏪</span>
                                                <span>{{ __('common.nav.my_shop') }}</span>
                                            </a>
                                        @endif
                                    @endif

                                    <a href="{{ route('alerts.index') }}"
                                        class="flex items-center gap-2.5 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-primary-50 dark:hover:bg-darkbg-900 font-medium">
                                        <span>🔔</span>
                                        <span>{{ __('common.nav.alerts') }}</span>
                                    </a>

                                    <button type="button" x-show="!isStandalone"
                                        @click="accountOpen = false; triggerInstallApp()"
                                        class="w-full text-left flex items-center gap-2.5 px-4 py-2 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-darkbg-900 font-bold cursor-pointer">
                                        <span>📲</span>
                                        <span>{{ __('common.nav.install_app') }}</span>
                                    </button>

                                    @if ($navUser->isSuperAdmin() || $navUser->isModerator() || $navUser->isFinance())
                                        <a href="/admin"
                                            class="flex items-center gap-2.5 px-4 py-2 text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-darkbg-900 font-bold">
                                            <span>🛡️</span>
                                            <span>Admin Panel</span>
                                        </a>
                                    @endif
                                </div>

                                <div class="pt-1.5 border-t border-gray-100 dark:border-gray-700/80">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit"
                                            class="w-full text-left flex items-center gap-2.5 px-4 py-2 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-bold cursor-pointer">
                                            <span>🚪</span>
                                            <span>{{ __('common.nav.logout') }}</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="hidden lg:flex items-center gap-2">
                            <a href="{{ route('login') }}"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold text-[#1F2937] dark:text-white hover:bg-gray-100 dark:hover:bg-white/10 transition whitespace-nowrap">
                                {{ __('common.nav.login') }}
                            </a>
                            <a href="{{ route('register') }}"
                                class="btn-primary !text-xs !py-1.5 !px-4 !min-h-[38px] rounded-full whitespace-nowrap">
                                {{ __('common.nav.register') }}
                            </a>
                        </div>
                    @endauth

                    <!-- Mobile / Tablet Menu Trigger -->
                    <button type="button" @click="mobileMenu = !mobileMenu"
                        class="lg:hidden p-2 rounded-full text-[#1F2937] dark:text-white hover:bg-gray-100 dark:hover:bg-white/10 focus:outline-none cursor-pointer"
                        aria-label="Toggle Navigation">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path x-show="!mobileMenu" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path x-show="mobileMenu" x-cloak stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile / Tablet Slide-In Drawer -->
        <div x-show="mobileMenu" x-cloak
            class="lg:hidden border-t border-gray-200 dark:border-gray-800 bg-white dark:bg-darkbg-950 px-4 pt-3 pb-5 space-y-1.5 shadow-lg">
            <a href="{{ route('marketplace.index') }}"
                class="block px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                {{ __('common.nav.marketplace') }}
            </a>
            <a href="{{ route('marketplace.index', ['vertical' => 'produce']) }}#harvests"
                class="block px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                {{ $brandManager->get('tile_produce_label', $brandLocale) }}
            </a>
            <a href="{{ route('marketplace.index', ['vertical' => 'vehicles']) }}#vehicles"
                class="block px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                {{ $brandManager->get('tile_vehicles_label', $brandLocale) }}
            </a>
            <a href="{{ route('market-prices.index') }}"
                class="block px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                {{ __('common.nav.market_prices') }}
            </a>
            <a href="{{ route('wanted.index') }}"
                class="block px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                {{ __('common.nav.wanted_board') }}
            </a>
            <a href="{{ route('legal.points-packages') }}"
                class="block px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                {{ app()->getLocale() === 'en' ? 'Points Packages' : 'ලකුණු පැකේජ' }}
            </a>
            <button type="button" x-show="!isStandalone" @click="mobileMenu = false; triggerInstallApp()"
                class="w-full text-left flex items-center gap-2 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-bold text-primary-800 dark:text-gold-400 bg-primary-50 dark:bg-white/10 hover:bg-primary-100 dark:hover:bg-white/20">
                <span>{{ __('common.nav.install_app') }}</span>
            </button>
            <div class="pt-1.5 mt-1.5 border-t border-gray-100 dark:border-gray-800 grid grid-cols-2 gap-2">
                <button type="button" @click="toggleTheme()"
                    class="flex items-center justify-center gap-1.5 px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-white/10 hover:bg-gray-200 dark:hover:bg-white/20 cursor-pointer">
                    <span class="dark:hidden">🌙 Dark</span>
                    <span class="hidden dark:inline">☀️ Light</span>
                </button>
                <button type="button" x-show="!isStandalone" @click="mobileMenu = false; triggerInstallApp()"
                    class="flex items-center justify-center gap-1.5 px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-bold text-primary-800 dark:text-gold-400 bg-primary-50 dark:bg-white/10 hover:bg-primary-100 dark:hover:bg-white/20 cursor-pointer">
                    <span>📲 {{ __('common.nav.install_app') }}</span>
                </button>
            </div>
            @auth
                <a href="{{ route('bids.my') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-bold text-primary-800 dark:text-gold-400 hover:bg-primary-50 dark:hover:bg-white/10">
                    <span>📊 {{ __('common.nav.my_bids') }}</span>
                    @if (($navBidsBadgeCount ?? 0) > 0)
                        <span
                            class="rounded-full bg-gold-500 px-2 py-0.5 text-[10px] font-black text-white">{{ $navBidsBadgeCount }}</span>
                    @endif
                </a>
                <a href="{{ route('alerts.index') }}"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                    🔔 {{ __('common.nav.alerts') }}
                </a>
                @if (auth()->user()->isFarmer())
                    <a href="{{ route('farmer.dashboard') }}"
                        class="block px-3 py-2 rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                        🚜 {{ __('common.nav.farmer_dashboard') }}
                    </a>
                    <a href="{{ route('farmer.sales-notebook') }}"
                        class="block px-3 py-2 rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                        📒 {{ __('common.nav.sales_notebook') }}
                    </a>
                    <a href="{{ route('farmer.gate-qr') }}"
                        class="block px-3 py-2 rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                        📱 {{ __('common.nav.gate_qr') }}
                    </a>
                    <a href="{{ route('listings.create') }}"
                        class="block px-3 py-2 rounded-xl text-sm font-bold text-primary-700 dark:text-gold-400 hover:bg-primary-50 dark:hover:bg-white/10">
                        + {{ __('common.nav.create_listing') }}
                    </a>
                @endif
                @if (auth()->user()->isSuperAdmin() || auth()->user()->isModerator() || auth()->user()->isFinance())
                    <a href="/admin"
                        class="block px-3 py-2 rounded-xl text-sm font-bold text-amber-700 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-white/10">
                        🛡️ Admin Panel
                    </a>
                @endif
                <a href="{{ route('points.index') }}"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-gold-700 dark:text-gold-400 hover:bg-gold-50 dark:hover:bg-white/10">
                    🪙 {{ __('points.label') }}: {{ auth()->user()->points_balance }}
                </a>
                <a href="{{ route('notifications.index') }}"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold text-[#1F2937] dark:text-white hover:bg-primary-50 dark:hover:bg-white/10">
                    🔔 {{ __('common.nav.notifications') }}
                </a>
                <form method="POST" action="{{ route('logout') }}" class="pt-2">
                    @csrf
                    <button type="submit"
                        class="w-full text-left px-3 py-2 rounded-xl text-sm font-bold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30">
                        🚪 {{ __('common.nav.logout') }}
                    </button>
                </form>
            @else
                <div class="grid grid-cols-2 gap-2 pt-2">
                    <a href="{{ route('login') }}" class="btn-secondary text-center text-xs">
                        {{ __('common.nav.login') }}
                    </a>
                    <a href="{{ route('register') }}" class="btn-primary text-center text-xs">
                        {{ __('common.nav.register') }}
                    </a>
                </div>
            @endauth
        </div>
    </header>

    <!-- Global System Alerts -->
    @if (session('success') || session('error') || session('warning'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            @if (session('success'))
                <div
                    class="rounded-xl border border-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 dark:border-emerald-800 p-4 text-sm font-medium text-emerald-800 dark:text-emerald-200 shadow-sm flex items-center justify-between">
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div
                    class="rounded-xl border border-red-300 bg-red-50 dark:bg-red-950/40 dark:border-red-800 p-4 text-sm font-medium text-red-800 dark:text-red-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
                    <span>{{ session('error') }}</span>
                    @if (auth()->check() && session('open_points_packages'))
                        <button type="button" @click="quickPointsModal = true"
                            class="shrink-0 rounded-xl bg-amber-400 hover:bg-amber-300 px-3.5 py-1.5 text-xs font-black text-gray-950 shadow cursor-pointer">
                            🪙 {{ app()->getLocale() === 'si' ? 'ලකුණු පැකේජ විවෘත කරන්න' : 'Buy Points Now' }}
                        </button>
                    @endif
                </div>
            @endif
            @if (session('warning'))
                <div
                    class="rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 dark:border-amber-800 p-4 text-sm font-medium text-amber-800 dark:text-amber-200 shadow-sm flex items-center justify-between">
                    <span>{{ session('warning') }}</span>
                </div>
            @endif
        </div>
    @endif

    <!-- Main Content Area -->
    <main class="flex-grow min-w-0 w-full overflow-x-clip">
        @yield('content')
    </main>

    <!-- Footer with Legal Compliance Notice (Sri Lanka PDPA No. 9 of 2022) -->
    <footer class="mt-10 sm:mt-16 pb-20 lg:pb-0 bg-[#0e3813] text-white border-t border-primary-800">
        @php
            $fbUrl = trim($brandManager->get('social_facebook_url', 'all'));
            $ytUrl = trim($brandManager->get('social_youtube_url', 'all'));
            $waUrl = trim($brandManager->get('social_whatsapp_url', 'all'));
        @endphp
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-9">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="flex items-start gap-3">
                    @if ($brandManager->logoUrl())
                        <img src="{{ $brandManager->logoUrl() }}" alt="{{ $brandWordmark }}"
                            class="h-9 w-auto max-w-[100px] rounded-xl object-contain shrink-0">
                    @else
                        <span
                            class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/15 border border-white/20 text-white font-extrabold text-base shadow-sm shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 3v18m0-18c-3.5 0-6 2.5-6 6 0 2.5 1.8 4.6 6 5m0-11c3.5 0 6 2.5 6 6 0 2.5-1.8 4.6-6 5" />
                            </svg>
                        </span>
                    @endif
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="font-extrabold text-sm sm:text-base tracking-tight text-white uppercase">{{ $brandWordmark }}</span>
                            <span
                                class="text-xs font-semibold text-gold-300">{{ $brandManager->get('slogan', $brandLocale) }}</span>
                        </div>
                        <p class="text-[11px] text-emerald-200/90 mt-1 max-w-md">
                            {{ __('legal.settlement_notice') }}
                        </p>
                    </div>
                </div>

                <div
                    class="flex flex-wrap items-center gap-x-4 sm:gap-x-6 gap-y-2 text-xs font-medium text-emerald-100/95">
                    <a href="{{ route('legal.about') }}"
                        class="inline-flex items-center min-h-[36px] hover:text-gold-400 transition">{{ __('home.about_us') }}</a>
                    <a href="{{ route('legal.contact') }}"
                        class="inline-flex items-center min-h-[36px] hover:text-gold-400 transition">{{ __('home.contact') }}</a>
                    <a href="{{ route('legal.terms') }}"
                        class="inline-flex items-center min-h-[36px] hover:text-gold-400 transition">{{ __('home.terms_conditions') }}</a>
                    <a href="{{ route('legal.privacy') }}"
                        class="inline-flex items-center min-h-[36px] hover:text-gold-400 transition">{{ __('home.privacy_policy') }}</a>
                    <a href="{{ route('legal.help') }}"
                        class="inline-flex items-center min-h-[36px] hover:text-gold-400 transition">{{ __('home.help') }}</a>
                    <a href="{{ route('legal.points-packages') }}"
                        class="inline-flex items-center min-h-[36px] hover:text-gold-400 transition">{{ app()->getLocale() === 'en' ? 'Points Packages' : 'ලකුණු පැකේජ' }}</a>
                    <a href="{{ route('legal.points') }}"
                        class="inline-flex items-center min-h-[36px] hover:text-gold-400 transition">{{ __('common.footer.points_policy') }}</a>
                    <a href="{{ route('legal.refund') }}"
                        class="inline-flex items-center min-h-[36px] hover:text-gold-400 transition">{{ app()->getLocale() === 'en' ? 'Refund Policy' : 'මුදල් ආපසු ගෙවීමේ ප්‍රතිපත්තිය' }}</a>
                </div>

                @if ($fbUrl !== '' || $ytUrl !== '' || $waUrl !== '')
                    <div class="flex items-center gap-2.5 shrink-0">
                        @if ($fbUrl !== '')
                            <a href="{{ $fbUrl }}" target="_blank" rel="noopener noreferrer"
                                aria-label="Facebook"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/10 hover:bg-white/20 text-white transition">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        d="M13.5 9H16V6h-2.5C11.57 6 10 7.57 10 9.5V11H8v3h2v7h3v-7h2.3l.7-3H13v-1.5c0-.28.22-.5.5-.5z" />
                                </svg>
                            </a>
                        @endif
                        @if ($ytUrl !== '')
                            <a href="{{ $ytUrl }}" target="_blank" rel="noopener noreferrer"
                                aria-label="YouTube"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/10 hover:bg-white/20 text-white transition">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        d="M21.58 7.19a2.75 2.75 0 00-1.94-1.95C17.93 4.8 12 4.8 12 4.8s-5.93 0-7.64.44A2.75 2.75 0 002.42 7.2 28.6 28.6 0 002 12a28.6 28.6 0 00.42 4.81 2.75 2.75 0 001.94 1.95c1.71.44 7.64.44 7.64.44s5.93 0 7.64-.44a2.75 2.75 0 001.94-1.95A28.6 28.6 0 0022 12a28.6 28.6 0 00-.42-4.81zM10 15V9l5.2 3-5.2 3z" />
                                </svg>
                            </a>
                        @endif
                        @if ($waUrl !== '')
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                                aria-label="WhatsApp"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/10 hover:bg-white/20 text-white transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 20l1.3-3.9A8.5 8.5 0 1120.5 12a8.5 8.5 0 01-12.6 7.4L3 20z" />
                                </svg>
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            <div
                class="mt-5 sm:mt-6 pt-4 sm:pt-5 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between text-[11px] text-emerald-200/80 gap-2">
                <p>&copy; {{ date('Y') }} {{ $brandWordmark }}. {{ __('common.footer.copyright') }}</p>
                <p class="hidden sm:block text-gold-300 font-medium">{{ $brandManager->get('badge', $brandLocale) }}
                </p>
            </div>
        </div>
    </footer>
    <!-- Mobile Sticky Bottom App Navigation Bar (Clean 4-Tab Native Grid, Outline Icons, >=44px Tap Targets) -->
    <nav
        class="lg:hidden fixed bottom-0 inset-x-0 z-40 border-t border-gray-200 dark:border-gray-800 bg-white/95 dark:bg-darkbg-950/95 backdrop-blur-lg px-1 py-1.5 ios-safe-bottom grid grid-cols-4 items-center text-[10px] font-semibold shadow-2xl">
        <a href="{{ route('marketplace.index') }}"
            class="flex flex-col items-center justify-center min-h-[44px] py-1 px-1 rounded-lg min-w-0 {{ request()->routeIs('marketplace.*') ? 'text-primary-700 dark:text-gold-400 font-bold' : 'text-gray-600 dark:text-gray-400' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
            </svg>
            <span class="mt-0.5 truncate max-w-full">{{ __('common.nav.marketplace') }}</span>
        </a>

        @auth
            @if (auth()->user()->isFarmer())
                <a href="{{ route('farmer.dashboard') }}"
                    class="flex flex-col items-center justify-center min-h-[44px] py-1 px-1 rounded-lg min-w-0 {{ request()->routeIs('farmer.dashboard') ? 'text-primary-700 dark:text-gold-400 font-bold' : 'text-gray-600 dark:text-gray-400' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                    </svg>
                    <span class="mt-0.5 truncate max-w-full">{{ __('common.nav.farmer_dashboard') }}</span>
                </a>
                <a href="{{ route('listings.create') }}"
                    class="flex flex-col items-center justify-center min-h-[44px] py-1 px-1 mx-1 rounded-xl bg-primary-800 text-gold-400 font-bold shadow-sm min-w-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span class="mt-0.5 truncate max-w-full">{{ __('common.nav.create_listing') }}</span>
                </a>
                <a href="{{ route('bids.my') }}"
                    class="relative flex flex-col items-center justify-center min-h-[44px] py-1 px-1 rounded-lg min-w-0 {{ request()->routeIs('bids.my') ? 'text-primary-700 dark:text-gold-400 font-bold' : 'text-gray-700 dark:text-gray-300' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                    <span class="mt-0.5 truncate max-w-full">{{ __('common.nav.my_bids') }}</span>
                    @if (($navBidsBadgeCount ?? 0) > 0)
                        <span
                            class="absolute top-0 right-2 flex h-4 min-w-[16px] px-1 items-center justify-center rounded-full bg-gold-400 text-[9px] font-black text-primary-950">{{ $navBidsBadgeCount }}</span>
                    @endif
                </a>
            @else
                <a href="{{ route('market-prices.index') }}"
                    class="flex flex-col items-center justify-center min-h-[44px] py-1 px-1 rounded-lg min-w-0 {{ request()->routeIs('market-prices.*') ? 'text-primary-700 dark:text-gold-400 font-bold' : 'text-gray-600 dark:text-gray-400' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                    <span class="mt-0.5 truncate max-w-full">{{ __('common.nav.market_prices') }}</span>
                </a>
                <a href="{{ route('bids.my') }}"
                    class="relative flex flex-col items-center justify-center min-h-[44px] py-1 px-1 rounded-lg min-w-0 {{ request()->routeIs('bids.my') ? 'text-primary-700 dark:text-gold-400 font-bold' : 'text-gray-700 dark:text-gray-300' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                    <span class="mt-0.5 truncate max-w-full">{{ __('common.nav.my_bids') }}</span>
                    @if (($navBidsBadgeCount ?? 0) > 0)
                        <span
                            class="absolute top-0 right-2 flex h-4 min-w-[16px] px-1 items-center justify-center rounded-full bg-gold-400 text-[9px] font-black text-primary-950">{{ $navBidsBadgeCount }}</span>
                    @endif
                </a>
                <a href="{{ route('points.index') }}"
                    class="flex flex-col items-center justify-center min-h-[44px] py-1 px-1 rounded-lg min-w-0 text-primary-700 dark:text-gold-400 font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="mt-0.5 truncate max-w-full">{{ __('points.label') }}</span>
                </a>
            @endif
        @else
            <a href="{{ route('market-prices.index') }}"
                class="flex flex-col items-center justify-center min-h-[44px] py-1 px-1 rounded-lg min-w-0 {{ request()->routeIs('market-prices.*') ? 'text-primary-700 dark:text-gold-400 font-bold' : 'text-gray-600 dark:text-gray-400' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
                <span class="mt-0.5 truncate max-w-full">{{ __('common.nav.market_prices') }}</span>
            </a>
            <a href="{{ route('wanted.index') }}"
                class="flex flex-col items-center justify-center min-h-[44px] py-1 px-1 rounded-lg min-w-0 {{ request()->routeIs('wanted.*') ? 'text-primary-700 dark:text-gold-400 font-bold' : 'text-gray-600 dark:text-gray-400' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.835 2.535M10.34 6.66a23.847 23.847 0 008.835-2.535m0 0A23.74 23.74 0 0018.795 3m.38 1.125a23.91 23.91 0 011.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 001.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 010 3.46" />
                </svg>
                <span class="mt-0.5 truncate max-w-full">{{ __('common.nav.wanted_board') }}</span>
            </a>
            <a href="{{ route('login') }}"
                class="flex flex-col items-center justify-center min-h-[44px] py-1 px-1 rounded-lg min-w-0 text-gray-600 dark:text-gray-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                </svg>
                <span class="mt-0.5 truncate max-w-full">{{ __('common.nav.login') }}</span>
            </a>
        @endauth
    </nav>

    <!-- Automatic iPhone (iOS) Smart App Install Banner (only shown on iPhone/iPad outside standalone app) -->
    <div x-show="isIos && !isStandalone && !iosBannerDismissed" x-cloak
        class="md:hidden fixed bottom-16 inset-x-3 z-40 rounded-2xl bg-primary-950/95 text-white border border-emerald-500/40 p-3 shadow-2xl backdrop-blur-md flex items-center justify-between gap-2.5">
        <div class="flex items-center gap-2.5 min-w-0">
            <img src="/images/icons/apple-touch-icon-180.png" alt="{{ $brandWordmark }} iOS App"
                class="h-10 w-10 rounded-xl shadow shrink-0 border border-white/10">
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-white truncate">{{ $brandWordmark }} iPhone App</p>
                <p class="text-[11px] text-emerald-200 truncate">Add to Home Screen (iOS App)</p>
            </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" @click="triggerInstallApp()"
                class="rounded-xl bg-gold-400 hover:bg-gold-300 px-3 py-1.5 min-h-[44px] text-[11px] font-black text-primary-950 shadow cursor-pointer">
                Install
            </button>
            <button type="button" @click="dismissIosBanner()"
                class="p-1.5 rounded-lg text-white/60 hover:text-white text-xs"
                aria-label="Dismiss iPhone install prompt">✕</button>
        </div>
    </div>

    @if (auth()->check() && session('open_points_packages'))
        @php
            $quickModalPacks = \App\Models\PointPack::where('is_active', true)->orderBy('sort')->get();
            $quickModalUser = auth()->user();
        @endphp
        <!-- Instant Point Packages Popup Modal triggered automatically on Insufficient Points -->
        <div x-show="quickPointsModal" x-cloak @keydown.escape.window="quickPointsModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm overflow-y-auto">
            <div @click.outside="quickPointsModal = false"
                class="w-full max-w-2xl rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-700 p-5 sm:p-6 shadow-2xl text-gray-900 dark:text-white space-y-5 my-auto">
                <div class="flex items-start justify-between gap-3 border-b border-gray-200 dark:border-gray-700 pb-4">
                    <div>
                        <div
                            class="inline-flex items-center gap-1.5 rounded-full bg-red-100 dark:bg-red-950/70 border border-red-300 dark:border-red-800 px-3 py-1 text-[11px] font-bold text-red-700 dark:text-red-300">
                            ⚠️ {{ session('error') }}
                        </div>
                        <h3 class="mt-2 font-display text-xl sm:text-2xl font-extrabold text-gray-900 dark:text-white">
                            {{ app()->getLocale() === 'si' ? 'ලකුණු පැකේජ තෝරා ගෙවීම් කරන්න' : 'Choose a Point Pack to Continue' }}
                        </h3>
                        <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">
                            {{ app()->getLocale() === 'si' ? 'ඔබේ දැනට පවතින ශේෂය:' : 'Current Balance:' }}
                            <strong class="text-amber-600 dark:text-gold-400">{{ $quickModalUser->points_balance }}
                                {{ __('points.label') }}</strong>
                        </p>
                    </div>
                    <button type="button" @click="quickPointsModal = false"
                        class="p-2 rounded-xl text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-darkbg-900 cursor-pointer">✕</button>
                </div>

                @if ($quickModalPacks->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 max-h-[60vh] overflow-y-auto pr-1">
                        @foreach ($quickModalPacks as $modalPack)
                            @php $isPopularPack = (bool) ($modalPack->getAttributes()['is_popular'] ?? ($loop->iteration === 2)); @endphp
                            <div
                                class="rounded-2xl border p-4 flex flex-col justify-between gap-3 {{ $isPopularPack ? 'border-gold-400 bg-amber-50/40 dark:bg-amber-950/20 dark:border-gold-500/60' : 'border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-darkbg-900/70' }}">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span
                                            class="text-xs font-extrabold uppercase tracking-wider text-primary-700 dark:text-gold-400">{{ $modalPack->name }}</span>
                                        @if ($isPopularPack)
                                            <span
                                                class="rounded-full bg-gold-400 px-2 py-0.5 text-[10px] font-black text-primary-950">Popular</span>
                                        @endif
                                    </div>
                                    <div class="mt-1.5 flex items-baseline gap-1.5">
                                        <span
                                            class="font-display text-2xl font-black text-gray-900 dark:text-white">{{ $modalPack->points }}</span>
                                        <span
                                            class="text-xs font-bold text-gray-500 dark:text-gray-400">{{ __('points.label') }}</span>
                                    </div>
                                    <p
                                        class="text-sm font-bold text-emerald-700 dark:text-emerald-400 font-mono mt-0.5">
                                        {{ \App\Support\LocaleHelper::currency() }}
                                        {{ number_format((float) $modalPack->price_rs, 2) }}
                                    </p>
                                </div>

                                <div class="space-y-2 pt-2 border-t border-gray-200/70 dark:border-gray-700/70">
                                    <form method="POST" action="{{ route('points.checkout') }}">
                                        @csrf
                                        <input type="hidden" name="pack_id" value="{{ $modalPack->id }}">
                                        <input type="hidden" name="gateway" value="payhere">
                                        <input type="hidden" name="return_to" value="{{ url()->full() }}">
                                        <input type="hidden" name="idempotency_key"
                                            value="{{ 'quick_' . \Illuminate\Support\Str::random(24) }}">
                                        <button type="submit"
                                            class="btn-primary w-full !py-2 !text-xs font-bold shadow-sm cursor-pointer">
                                            💳
                                            {{ app()->getLocale() === 'si' ? 'මාර්ගගත ගෙවීමෙන් මිලදී ගන්න' : 'Pay Online Now' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('points.index', ['slip_pack' => $modalPack->id]) }}#point-packs"
                                        class="btn-secondary w-full !py-1.5 !text-[11px] font-bold text-center block">
                                        🏦
                                        {{ app()->getLocale() === 'si' ? 'බැංකු තැන්පතු (Bank Slip)' : 'Bank Transfer Slip' }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4 text-xs text-gray-500">
                        <a href="{{ route('points.index') }}" class="btn-primary !text-xs">View Points Page</a>
                    </div>
                @endif

                <div
                    class="flex items-center justify-between pt-2 border-t border-gray-200 dark:border-gray-700 text-xs">
                    <a href="{{ route('points.index') }}"
                        class="font-bold text-emerald-700 dark:text-gold-400 hover:underline">
                        {{ app()->getLocale() === 'si' ? 'ලකුණු පිටුවට පිවිසෙන්න →' : 'Open Full Points Page →' }}
                    </a>
                    <button type="button" @click="quickPointsModal = false"
                        class="btn-secondary !text-xs !py-1.5 cursor-pointer">
                        {{ app()->getLocale() === 'si' ? 'වසන්න' : 'Close' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- PWA Service Worker Registration -->
    <script nonce="{{ $csp_nonce ?? '' }}">
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js', {
                scope: '/',
                updateViaCache: 'none'
            }).then(function(reg) {
                if (reg && reg.update) reg.update();
            }).catch(function(err) {
                console.log('SW registration notice:', err);
            });
        }
    </script>
    @if (config('app.env') === 'local' && (bool) config('app.qa_switcher_enabled', false))
        <!-- Dev Role Switcher Bar (Development only; absent in production) -->
        <div
            class="fixed bottom-4 right-4 z-50 hidden lg:flex items-center gap-1.5 bg-soil-950/95 text-white border border-white/20 p-1.5 px-3 rounded-full shadow-2xl backdrop-blur text-xs">
            <span class="text-mist-400 font-bold hidden sm:inline mr-1">QA Role:</span>
            <a href="{{ route('qa.switch', 'super_admin') }}"
                class="px-2.5 py-1 rounded-full bg-emerald-700 hover:bg-emerald-600 text-white font-bold transition flex items-center gap-1"
                title="Log in as Super Admin and open /admin">
                🛡️ Admin
            </a>
            <a href="{{ route('qa.switch', 'farmer') }}"
                class="px-2.5 py-1 rounded-full bg-soil-800 hover:bg-soil-700 text-mist-200 transition"
                title="Log in as demo farmer">
                👨‍🌾 Farmer
            </a>
            <a href="{{ route('qa.switch', 'buyer') }}"
                class="px-2.5 py-1 rounded-full bg-soil-800 hover:bg-soil-700 text-mist-200 transition"
                title="Log in as demo buyer">
                🛒 Buyer
            </a>
            @auth
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="px-2 py-1 text-[11px] text-red-400 hover:text-red-200 transition font-bold" title="Logout">
                        ✕
                    </button>
                </form>
            @endauth
        </div>
    @endif
    <x-ad-slot slot-key="sticky_bottom_bar" page-type="home_feed" />
    <x-ad-slot slot-key="corner_popup" page-type="home_feed" />
</body>

</html>
