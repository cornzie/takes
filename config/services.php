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

    'supabase' => [
        // Public values only. The anon key can read only id, body, spice and
        // created_at on `takes`: no authors, votes or counts.
        'url' => env('SUPABASE_URL'),
        'anon_key' => env('SUPABASE_ANON_KEY'),
    ],

    'ipinfo' => [
        // IPinfo Lite: ASN, network name and country for an IP. Free tier.
        'token' => env('IPINFO_TOKEN'),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY', env('CLAUDE_API')),
        // Small, fast model: used once per unfamiliar network, never per request.
        'network_model' => env('ANTHROPIC_NETWORK_MODEL', 'claude-haiku-5-5'),
    ],

];
