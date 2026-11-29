<?php

return [
    'queue' => env('ADS_QUEUE', 'ads'),
    'kill_switch' => filter_var(env('ADS_KILL_SWITCH', false), FILTER_VALIDATE_BOOLEAN),
    'serve_timeout_ms' => 50,
    'candidate_cache_ttl_seconds' => 60,
    'circuit_breaker_minutes' => 5,
    'circuit_breaker_threshold' => 5,
    'max_image_kb' => 2048,
    'cookie_name' => 'govipola_ad_freq',

    'formats' => [
        'top_banner',
        'side_card',
        'native_feed_card',
        'sticky_bottom_bar',
        'corner_popup',
        'sponsor_line',
    ],

    'categories' => [
        'fertiliser' => 'Fertiliser & Agro-Inputs',
        'seed' => 'Seeds & Planting Material',
        'equipment' => 'Farm Equipment & Machinery',
        'transport' => 'Agricultural Transport & Logistics',
        'services' => 'Agri Services & Advisory',
    ],

    'excluded_route_patterns' => [
        'login*',
        'register*',
        'otp*',
        'bids.*',
        'listings.*.bids.*',
        'points.checkout*',
        'payments.*',
        'admin*',
    ],
];
