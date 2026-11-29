<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'payhere' => [
        'merchant_id' => env('PAYHERE_MERCHANT_ID', '1220000'),
        'merchant_secret' => env('PAYHERE_MERCHANT_SECRET', 'test_secret_key_govipola'),
        'sandbox' => env('PAYHERE_SANDBOX', true),
        'app_id' => env('PAYHERE_APP_ID', ''),
        'app_secret' => env('PAYHERE_APP_SECRET', ''),
    ],

    'wa_gateway' => [
        'base_url' => env('WA_GATEWAY_URL', 'http://127.0.0.1:3000'),
        'secret' => env('WA_GATEWAY_SECRET', 'govipola-wa-secret-token-32-chars'),
    ],

    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'wa_gateway'),
        'url' => env('WHATSAPP_API_URL'),
        'token' => env('WHATSAPP_API_TOKEN'),
        'phone_id' => env('WHATSAPP_PHONE_ID'),
    ],

];
