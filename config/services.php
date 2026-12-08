<?php

return [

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

    'ams' => [
        'url' => rtrim(env('AMS_URL', 'http://localhost:8002'), '/'),
        'sso_key' => env('AMS_SSO_KEY'),
        'sso_start_path' => '/auth/aws/start',
        'sso_callback_path' => '/auth/aws/callback',
    ],

    'tarasibale' => [
        'url' => rtrim(env('TARASIBALE_URL', 'http://localhost:5174'), '/'),
        'sso_enabled' => env('TARASIBALE_SSO_ENABLED', false),
        'sso_key' => env('TARASIBALE_SSO_KEY'),
        'sso_start_path' => '/api/auth/aws/start',
        'sso_callback_path' => '/api/auth/aws/callback',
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

];
