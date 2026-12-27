<?php

return [

    'frontend' => [
        'url' => env('FRONTEND_URL', 'http://localhost:3000'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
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

    'bakong' => [
        'enabled' => env('BAKONG_PAYMENTS_ENABLED', false),
        'api_url' => env('BAKONG_API_URL', 'https://api-bakong.nbc.gov.kh'),
        'api_token' => env('BAKONG_API_TOKEN'),
        'account_id' => env('BAKONG_ACCOUNT_ID'),
        'merchant_name' => env('BAKONG_MERCHANT_NAME'),
        'merchant_city' => env('BAKONG_MERCHANT_CITY'),
        'merchant_id' => env('BAKONG_MERCHANT_ID'),
        'acquiring_bank' => env('BAKONG_ACQUIRING_BANK'),
        'merchant_category_code' => env('BAKONG_MERCHANT_CATEGORY_CODE'),
        'restaurant_deposit_per_guest_usd' => env('BAKONG_RESTAURANT_DEPOSIT_PER_GUEST_USD', 10),
        'usd_to_khr_rate' => env('BAKONG_USD_TO_KHR_RATE'),
        'qr_expiration_minutes' => env('BAKONG_QR_EXPIRATION_MINUTES', 10),
    ],

];
