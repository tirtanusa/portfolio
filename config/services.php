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

    'github' => [
        'username' => env('GITHUB_USERNAME', 'tirtanusa'),
        'token' => env('GITHUB_TOKEN'),
        'cache_ttl' => (int) env('GITHUB_STATS_CACHE_TTL', 1800),
    ],

    'chess' => [
        'platform' => env('CHESS_PLATFORM', 'chesscom'),
        'username' => env('CHESS_USERNAME', 'Raspwooooootyn'),
        'contact_email' => env('CHESS_CONTACT_EMAIL', 'info@tirtanusa.dev'),
        'cache_ttl' => (int) env('CHESS_STATS_CACHE_TTL', 1800),
    ],

];
