<?php

return [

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

    /*
    | LabPay — Labyrinthe RDC (paiement réel uniquement)
    | Doc : https://doc.api.labyrinthe-rdc.com/
    */
    'labpay' => [
        'api_url' => env('LABPAY_API_URL', 'https://api.labyrinthe-rdc.com'),
        'api_key' => trim((string) env('LABPAY_API_KEY', '')),
        'mock' => filter_var(env('LABPAY_MOCK', false), FILTER_VALIDATE_BOOLEAN),
        'verify_ssl' => filter_var(env('LABPAY_VERIFY_SSL', false), FILTER_VALIDATE_BOOLEAN),
        'webhook_secret' => env('LABPAY_WEBHOOK_SECRET'),
        'callback_url' => env('LABPAY_CALLBACK_URL'),
        'currency' => 'CDF',
        'reference_mpesa_phone' => \App\Support\LabPayOperator::REFERENCE_MPESA_PHONE_LOCAL,
        'reference_mpesa_phone_e164' => \App\Support\LabPayOperator::REFERENCE_MPESA_PHONE_INTERNATIONAL,
    ],

    'payment' => [
        'driver' => env('PAYMENT_DRIVER', 'labpay'),
    ],

];
