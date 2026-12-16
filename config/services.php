<?php

use App\Jobs\ProcessMonitoringVideo;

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

    'fishtrack' => [
        'initial_registration' => (bool) filter_var(
            env('FISHTRACK_INITIAL_REGISTRATION', false),
            FILTER_VALIDATE_BOOLEAN,
        ),
    ],

    'fishtrack_python' => [
        'url' => env('FISHTRACK_PYTHON_URL', 'http://127.0.0.1:8100'),
        'processing_timeout' => max(1, min(
            (int) env('FISHTRACK_PYTHON_PROCESSING_TIMEOUT', 81900),
            ProcessMonitoringVideo::TimeoutSeconds - 900,
        )),
    ],

    'fishtrack_vast' => [
        'url' => env('FISHTRACK_VAST_URL'),
        'token' => env('FISHTRACK_VAST_TOKEN'),
    ],

];
