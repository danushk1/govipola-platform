@php
    $format = $served['format'] ?? 'top_banner';
    $width = max(1, (int) ($served['width'] ?? 728));
    $height = max(1, (int) ($served['height'] ?? 90));
    $campaignId = (string) ($served['campaign_id'] ?? '');
    $slotId = (int) ($served['slot_id'] ?? 0);
    $creativeId = (string) ($served['creative_id'] ?? '');
    $adLabel = (string) ($served['ad_label'] ?? __('ads::ads.ad_label'));
    $isTest = (bool) ($served['is_test'] ?? false);
    $wrapperId = 'gv-ad-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $slotKey) . '-' . substr(md5($campaignId . $slotId), 0, 6);
@endphp

@once
    <style nonce="{{ $csp_nonce ?? '' }}">
        .gv-ad-wrap { position: relative; border-radius: 12px; border: 1px solid rgba(15, 23, 42, 0.09); background: #ffffff; color: #0f172a; overflow: hidden; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05); }
        html.dark .gv-ad-wrap { background: #161f1a; border-color: rgba(255, 255, 255, 0.12); color: #f1f5f9; }
        .gv-ad-badge { display: inline-flex; align-items: center; gap: 4px; font-size: 10px; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; padding: 2px 7px; border-radius: 999px; background: rgba(21, 128, 61, 0.12); color: #166534; }
        html.dark .gv-ad-badge { background: rgba(74, 222, 128, 0.16); color: #86efac; }
        .gv-ad-close { border: 0; background: rgba(15, 23, 42, 0.08); color: inherit; width: 24px; height: 24px; border-radius: 999px; font-size: 13px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; }
        html.dark .gv-ad-close { background: rgba(255, 255, 255, 0.14); }
        .gv-ad-sticky { position: fixed; left: 0; right: 0; bottom: 0; z-index: 45; padding: 8px 12px; background: rgba(255, 255, 255, 0.96); backdrop-filter: blur(8px); border-top: 1px solid rgba(15, 23, 42, 0.1); box-shadow: 0 -4px 18px rgba(0, 0, 0, 0.08); }
        html.dark .gv-ad-sticky { background: rgba(17, 24, 20, 0.96); border-top-color: rgba(255, 255, 255, 0.12); }
        .gv-ad-popup { position: fixed; right: 16px; bottom: 72px; z-index: 46; max-width: 320px; width: calc(100vw - 32px); display: none; }
        .gv-ad-sponsor { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 12px; font-size: 13px; }
        .gv-ad-cta { display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 8px; background: #15803d; color: #ffffff !important; font-size: 12px; font-weight: 700; text-decoration: none; white-space: nowrap; }
        .gv-ad-cta:hover { background: #166534; }
        .gv-ad-native { grid-column: 1 / -1; }
    </style>
@endonce

@if ($format === 'sticky_bottom_bar')
    <div id="{{ $wrapperId }}"
         class="gv-ad-sticky gv-ad-observed"
         data-ad-campaign="{{ $campaignId }}"
         data-ad-slot="{{ $slotId }}"
         data-ad-creative="{{ $creativeId }}"
         data-ad-district="{{ $served['district'] ?? '' }}"
         data-ad-device="{{ $served['device'] ?? 'desktop' }}"
         data-ad-impression-url="{{ $isTest ? '' : ($served['impression_url'] ?? '') }}"
         role="region"
         aria-label="{{ $adLabel }}">
        <div style="max-width: 1120px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 10px;">
            <a href="{{ $served['click_url'] }}" target="{{ ($served['cta_type'] ?? 'link') === 'link' ? '_blank' : '_self' }}" rel="noopener noreferrer sponsored" style="display:flex; align-items:center; gap:10px; flex:1; min-width:0; text-decoration:none; color:inherit;">
                @if (!empty($served['image_url']))
                    <img src="{{ $served['image_url'] }}" alt="{{ $served['title'] }}" style="width: 48px; height: 48px; object-fit: cover; border-radius: 8px; flex-shrink:0;">
                @endif
                <div style="min-width:0;">
                    <div style="display:flex; align-items:center; gap:6px; margin-bottom:2px;">
                        <span class="gv-ad-badge">{{ $adLabel }}</span>
                        <strong style="font-size:13px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $served['title'] }}</strong>
                    </div>
                    @if (!empty($served['body']))
                        <p style="font-size:12px; opacity:0.8; margin:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $served['body'] }}</p>
                    @endif
                </div>
            </a>
            <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                <a href="{{ $served['click_url'] }}" target="{{ ($served['cta_type'] ?? 'link') === 'link' ? '_blank' : '_self' }}" rel="noopener noreferrer sponsored" class="gv-ad-cta">{{ $served['cta_label'] }}</a>
                <button type="button" class="gv-ad-close" data-ad-dismiss="{{ $wrapperId }}" aria-label="Close ad">&times;</button>
            </div>
        </div>
    </div>
@elseif ($format === 'corner_popup')
    @php
        $maxShare = max(10, min(25, (int) ($served['popup_max_screen_share_pct'] ?? 20)));
        $delaySec = max(0, (int) ($served['popup_delay_seconds'] ?? 5));
        $dismissDays = max(1, (int) ($served['popup_dismiss_days'] ?? 7));
    @endphp
    <div id="{{ $wrapperId }}"
         class="gv-ad-wrap gv-ad-popup gv-ad-observed"
         style="max-height: {{ $maxShare }}vh;"
         data-ad-popup="1"
         data-ad-delay="{{ $delaySec }}"
         data-ad-dismiss-days="{{ $dismissDays }}"
         data-ad-campaign="{{ $campaignId }}"
         data-ad-slot="{{ $slotId }}"
         data-ad-creative="{{ $creativeId }}"
         data-ad-district="{{ $served['district'] ?? '' }}"
         data-ad-device="{{ $served['device'] ?? 'desktop' }}"
         data-ad-impression-url="{{ $isTest ? '' : ($served['impression_url'] ?? '') }}"
         role="complementary"
         aria-label="{{ $adLabel }}">
        <div style="padding: 10px 12px; display:flex; align-items:center; justify-content:space-between; gap:8px; border-bottom:1px solid rgba(128,128,128,0.14);">
            <span class="gv-ad-badge">{{ $adLabel }}</span>
            <button type="button" class="gv-ad-close" data-ad-dismiss="{{ $wrapperId }}" data-ad-dismiss-store="1" aria-label="Dismiss ad">&times;</button>
        </div>
        <a href="{{ $served['click_url'] }}" target="{{ ($served['cta_type'] ?? 'link') === 'link' ? '_blank' : '_self' }}" rel="noopener noreferrer sponsored" style="display:flex; align-items:center; gap:10px; padding:10px 12px; text-decoration:none; color:inherit;">
            @if (!empty($served['image_url']))
                <img src="{{ $served['image_url'] }}" alt="{{ $served['title'] }}" style="width: 56px; height: 56px; object-fit: cover; border-radius: 8px; flex-shrink:0;">
            @endif
            <div style="min-width:0; flex:1;">
                <div style="font-size:13px; font-weight:700; line-height:1.25;">{{ $served['title'] }}</div>
                @if (!empty($served['body']))
                    <div style="font-size:11px; opacity:0.8; margin-top:3px;">{{ \Illuminate\Support\Str::limit($served['body'], 75) }}</div>
                @endif
                <span class="gv-ad-cta" style="margin-top:6px;">{{ $served['cta_label'] }}</span>
            </div>
        </a>
    </div>
@elseif ($format === 'sponsor_line')
    <div id="{{ $wrapperId }}"
         class="gv-ad-wrap gv-ad-sponsor gv-ad-observed"
         data-ad-campaign="{{ $campaignId }}"
         data-ad-slot="{{ $slotId }}"
         data-ad-creative="{{ $creativeId }}"
         data-ad-district="{{ $served['district'] ?? '' }}"
         data-ad-device="{{ $served['device'] ?? 'desktop' }}"
         data-ad-impression-url="{{ $isTest ? '' : ($served['impression_url'] ?? '') }}">
        <div style="display:flex; align-items:center; gap:8px; min-width:0;">
            <span class="gv-ad-badge">{{ $adLabel }}</span>
            <span style="font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $served['title'] }}</span>
        </div>
        <a href="{{ $served['click_url'] }}" target="{{ ($served['cta_type'] ?? 'link') === 'link' ? '_blank' : '_self' }}" rel="noopener noreferrer sponsored" class="gv-ad-cta">{{ $served['cta_label'] }}</a>
    </div>
@else
    {{-- top_banner, side_card, native_feed_card --}}
    <div id="{{ $wrapperId }}"
         class="gv-ad-wrap gv-ad-observed my-3 {{ $format === 'native_feed_card' ? 'gv-ad-native' : '' }}"
         data-ad-campaign="{{ $campaignId }}"
         data-ad-slot="{{ $slotId }}"
         data-ad-creative="{{ $creativeId }}"
         data-ad-district="{{ $served['district'] ?? '' }}"
         data-ad-device="{{ $served['device'] ?? 'desktop' }}"
         data-ad-impression-url="{{ $isTest ? '' : ($served['impression_url'] ?? '') }}">
        <div style="display:flex; align-items:center; justify-content:space-between; padding:6px 10px; border-bottom:1px solid rgba(128,128,128,0.12);">
            <span class="gv-ad-badge">{{ $adLabel }}</span>
            @if ($isTest)
                <span style="font-size:10px; opacity:0.7;">TEST PREVIEW</span>
            @endif
        </div>
        <a href="{{ $served['click_url'] }}"
           target="{{ ($served['cta_type'] ?? 'link') === 'link' ? '_blank' : '_self' }}"
           rel="noopener noreferrer sponsored"
           style="display:block; text-decoration:none; color:inherit;">
            @if (!empty($served['image_url']))
                <div style="width:100%; aspect-ratio: {{ $width }} / {{ $height }}; max-height: 220px; overflow:hidden; background:rgba(15,23,42,0.04);">
                    <img src="{{ $served['image_url'] }}" alt="{{ $served['title'] }}" style="width:100%; height:100%; object-fit:cover; display:block;" loading="lazy">
                </div>
            @endif
            <div style="padding: 10px 12px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                <div style="min-width:0; flex:1;">
                    <div style="font-size:14px; font-weight:700; line-height:1.3;">{{ $served['title'] }}</div>
                    @if (!empty($served['body']))
                        <div style="font-size:12px; opacity:0.82; margin-top:2px;">{{ $served['body'] }}</div>
                    @endif
                </div>
                <span class="gv-ad-cta">{{ $served['cta_label'] }}</span>
            </div>
        </a>
    </div>
@endif

@once
    <script nonce="{{ $csp_nonce ?? '' }}">
        (function () {
            if (window.__govipolaAdsInitialized) return;
            window.__govipolaAdsInitialized = true;

            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
            var sentImpressions = {};

            // Handle dismiss buttons without inline onclick handlers (strict CSP compatible)
            document.addEventListener('click', function (ev) {
                var btn = ev.target && ev.target.closest ? ev.target.closest('[data-ad-dismiss]') : null;
                if (!btn) return;
                var targetId = btn.getAttribute('data-ad-dismiss');
                var box = document.getElementById(targetId);
                if (!box) return;
                box.style.display = 'none';
                if (btn.getAttribute('data-ad-dismiss-store') === '1') {
                    var days = parseInt(box.getAttribute('data-ad-dismiss-days') || '7', 10);
                    var camp = box.getAttribute('data-ad-campaign') || 'slot';
                    var until = Date.now() + (days * 86400 * 1000);
                    try { localStorage.setItem('govipola_ad_dismiss_' + camp, String(until)); } catch (e) {}
                }
            });

            // Initialize corner popup delay + once per session + localStorage dismissal check
            document.querySelectorAll('[data-ad-popup="1"]').forEach(function (popup) {
                var camp = popup.getAttribute('data-ad-campaign') || 'slot';
                var delaySec = parseInt(popup.getAttribute('data-ad-delay') || '5', 10);
                try {
                    var dismissUntil = parseInt(localStorage.getItem('govipola_ad_dismiss_' + camp) || '0', 10);
                    if (dismissUntil > Date.now()) return;
                    if (sessionStorage.getItem('govipola_ad_popup_shown_' + camp) === '1') return;
                } catch (e) {}

                setTimeout(function () {
                    popup.style.display = 'block';
                    try { sessionStorage.setItem('govipola_ad_popup_shown_' + camp, '1'); } catch (e) {}
                }, Math.max(0, delaySec) * 1000);
            });

            // IntersectionObserver: count impression only after >= 50% visible for 1 full second
            function sendImpression(el) {
                var key = (el.getAttribute('data-ad-campaign') || '') + ':' + (el.getAttribute('data-ad-slot') || '');
                var url = el.getAttribute('data-ad-impression-url');
                if (!url || sentImpressions[key]) return;
                sentImpressions[key] = true;

                var payload = JSON.stringify({
                    campaign_id: el.getAttribute('data-ad-campaign'),
                    slot_id: parseInt(el.getAttribute('data-ad-slot') || '0', 10),
                    creative_id: el.getAttribute('data-ad-creative'),
                    district: el.getAttribute('data-ad-district') || null,
                    device: el.getAttribute('data-ad-device') || 'desktop'
                });

                if (navigator.sendBeacon) {
                    var blob = new Blob([payload], { type: 'application/json' });
                    // Fallback to fetch with CSRF token so Laravel accepts web middleware POST cleanly
                }
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: payload,
                    keepalive: true
                }).catch(function () {});
            }

            if ('IntersectionObserver' in window) {
                var timers = new WeakMap();
                var obs = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        var el = entry.target;
                        if (entry.isIntersecting && entry.intersectionRatio >= 0.5) {
                            if (!timers.has(el)) {
                                timers.set(el, setTimeout(function () {
                                    sendImpression(el);
                                    obs.unobserve(el);
                                }, 1000));
                            }
                        } else if (timers.has(el)) {
                            clearTimeout(timers.get(el));
                            timers.delete(el);
                        }
                    });
                }, { threshold: [0.5] });

                document.querySelectorAll('.gv-ad-observed').forEach(function (el) {
                    obs.observe(el);
                });
            }
        })();
    </script>
@endonce
