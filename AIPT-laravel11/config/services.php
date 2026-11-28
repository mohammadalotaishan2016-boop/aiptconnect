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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    | OpenAI API (optional — other app features). Never commit keys.
    */
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'organization' => env('OPENAI_ORGANIZATION'),
        'base_url' => rtrim(env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/'),
    ],

    /*
    | DeepSeek API — OpenAI-compatible Chat Completions (TaskOps assistant default).
    | Keys: https://platform.deepseek.com — use DEEPSEEK_API_KEY in .env
    */
    'deepseek' => [
        'api_key' => env('DEEPSEEK_API_KEY'),
        'base_url' => rtrim(env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com/v1'), '/'),
    ],

    /*
    | Pusher Beams — Web Push for the Tasks module (and any other module that
    | publishes via App\Services\PusherBeamsService).
    */
    'pusher_beams' => [
        'instance_id' => env('PUSHER_BEAMS_INSTANCE_ID'),
        'secret_key'  => env('PUSHER_BEAMS_SECRET_KEY'),
    ],

    /*
    | SIS image-search sync — shared secret sent as X-Sync-Token to /trademark-logos.
    */
    'sis' => ['token' => env('SIS_SYNC_TOKEN')],

];
