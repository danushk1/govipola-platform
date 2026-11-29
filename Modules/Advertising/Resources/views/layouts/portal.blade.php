<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('ads::ads.portal_title')) — Govipola</title>
    <script nonce="{{ $csp_nonce ?? '' }}">
        (function () {
            var theme = localStorage.getItem('theme');
            if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <style nonce="{{ $csp_nonce ?? '' }}">
        :root {
            --ads-bg: #f6f8f4;
            --ads-card: #ffffff;
            --ads-text: #111827;
            --ads-muted: #4b5563;
            --ads-border: #d1d5db;
            --ads-accent: #15803d;
            --ads-accent-hover: #166534;
            --ads-soft: #eef5ee;
            --ads-danger: #b91c1c;
            --ads-warn: #b45309;
        }
        html.dark {
            --ads-bg: #0f1612;
            --ads-card: #16201a;
            --ads-text: #f3f4f6;
            --ads-muted: #9ca3af;
            --ads-border: #2a3a30;
            --ads-accent: #22c55e;
            --ads-accent-hover: #16a34a;
            --ads-soft: #1d2e23;
            --ads-danger: #f87171;
            --ads-warn: #fbbf24;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background: var(--ads-bg); color: var(--ads-text); line-height: 1.5; }
        a { color: var(--ads-accent); text-decoration: none; }
        .ads-header { background: var(--ads-card); border-bottom: 1px solid var(--ads-border); position: sticky; top: 0; z-index: 30; }
        .ads-container { max-width: 1100px; margin: 0 auto; padding: 16px; }
        .ads-nav-inner { max-width: 1100px; margin: 0 auto; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
        .ads-brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 17px; color: var(--ads-text); }
        .ads-pill-nav { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .ads-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 9px 14px; border-radius: 9px; font-weight: 600; font-size: 14px; border: 1px solid var(--ads-border); background: var(--ads-card); color: var(--ads-text); cursor: pointer; text-decoration: none; }
        .ads-btn-primary { background: #15803d; border-color: #15803d; color: #ffffff !important; }
        .ads-btn-primary:hover { background: #166534; }
        .ads-btn-sm { padding: 5px 10px; font-size: 12px; }
        .ads-card { background: var(--ads-card); border: 1px solid var(--ads-border); border-radius: 14px; padding: 18px; margin-bottom: 16px; }
        .ads-grid { display: grid; grid-template-columns: 1fr; gap: 16px; }
        @media (min-width: 768px) {
            .ads-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ads-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ads-grid-main { grid-template-columns: 1.4fr 1fr; }
        }
        .ads-field { margin-bottom: 12px; }
        .ads-label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: var(--ads-text); }
        .ads-input, .ads-select, .ads-textarea { width: 100%; padding: 9px 11px; border-radius: 8px; border: 1px solid var(--ads-border); background: var(--ads-bg); color: var(--ads-text); font-size: 14px; }
        .ads-alert-ok { padding: 12px 14px; border-radius: 10px; background: rgba(21,128,61,0.12); border: 1px solid rgba(21,128,61,0.35); color: #166534; margin-bottom: 14px; font-weight: 500; }
        html.dark .ads-alert-ok { color: #86efac; }
        .ads-alert-err { padding: 12px 14px; border-radius: 10px; background: rgba(185,28,28,0.12); border: 1px solid rgba(185,28,28,0.35); color: var(--ads-danger); margin-bottom: 14px; font-size: 14px; }
        .ads-badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; background: var(--ads-soft); color: var(--ads-text); border: 1px solid var(--ads-border); }
        .ads-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .ads-table th, .ads-table td { text-align: left; padding: 10px 8px; border-bottom: 1px solid var(--ads-border); }
    </style>
</head>
<body>
<header class="ads-header">
    <div class="ads-nav-inner">
        <a href="{{ route('ads.dashboard') }}" class="ads-brand">
            <span style="display:inline-flex;width:30px;height:30px;border-radius:8px;background:#15803d;color:#fff;align-items:center;justify-content:center;font-weight:900;">G</span>
            <span>{{ __('ads::ads.portal_title') }}</span>
        </a>
        <div class="ads-pill-nav">
            <a href="{{ url('/') }}" class="ads-btn ads-btn-sm">{{ __('ads::ads.back_marketplace') }}</a>
            @foreach (['si' => 'සිං', 'en' => 'EN', 'ta' => 'த'] as $code => $lbl)
                <a href="{{ route('ads.locale', $code) }}"
                   class="ads-btn ads-btn-sm {{ app()->getLocale() === $code ? 'ads-btn-primary' : '' }}">{{ $lbl }}</a>
            @endforeach
            <button type="button" id="ads-theme-toggle" class="ads-btn ads-btn-sm" aria-label="Toggle theme">Theme</button>
            @if (auth('advertiser')->check())
                <a href="{{ route('ads.campaigns.create') }}" class="ads-btn ads-btn-sm ads-btn-primary">+ {{ __('ads::ads.create_campaign') }}</a>
                <form method="POST" action="{{ route('ads.logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="ads-btn ads-btn-sm">{{ __('ads::ads.logout') }}</button>
                </form>
            @endif
        </div>
    </div>
</header>

<main class="ads-container">
    @if (session('success'))
        <div class="ads-alert-ok">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="ads-alert-err">
            <ul style="margin:0; padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<script nonce="{{ $csp_nonce ?? '' }}">
    (function () {
        var btn = document.getElementById('ads-theme-toggle');
        if (btn) {
            btn.addEventListener('click', function () {
                var isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            });
        }
    })();
</script>
</body>
</html>
