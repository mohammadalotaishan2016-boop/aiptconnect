<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Broadcaster
    |--------------------------------------------------------------------------
    |
    | This option controls the default broadcaster that will be used by the
    | framework when an event needs to be broadcast. You may set this to
    | any of the connections defined in the "connections" array below.
    |
    | Supported: "pusher", "ably", "redis", "log", "null"
    |
    */

    /*
    | Default Broadcaster
    |
    | Hardened: if the operator selected the Pusher driver but did not configure
    | PUSHER_APP_KEY, fall back to "null" so pages cannot stall on a Guzzle
    | call to a non-existent websocket server.
    */

    'default' => (function () {
        $driver = env('BROADCAST_DRIVER', 'null');

        if ($driver === 'pusher' && empty(env('PUSHER_APP_KEY'))) {
            return 'null';
        }

        return $driver;
    })(),

    /*
    |--------------------------------------------------------------------------
    | Broadcast Connections
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the broadcast connections that will be used
    | to broadcast events to other systems or over websockets. Samples of
    | each available type of connection are provided inside this array.
    |
    */

    'connections' => [

        'pusher' => [
            'driver' => 'pusher',
            'key' => env('PUSHER_APP_KEY'),
            'secret' => env('PUSHER_APP_SECRET'),
            'app_id' => env('PUSHER_APP_ID'),
            'options' => [
                'cluster' => env('PUSHER_APP_CLUSTER'),
                // Allow local websocket servers (soketi / laravel-websockets)
                'host' => env('PUSHER_HOST', '127.0.0.1'),
                'port' => (int) env('PUSHER_PORT', 6001),
                'scheme' => env('PUSHER_SCHEME', 'http'),
                'encrypted' => env('PUSHER_SCHEME', 'http') === 'https',
                'useTLS' => env('PUSHER_SCHEME', 'http') === 'https',
                // Prevent request hangs when websocket server is down/misconfigured.
                // (Values are seconds; keep small to avoid blocking page loads.)
                'timeout' => (float) env('PUSHER_TIMEOUT', 2.0),
                'connect_timeout' => (float) env('PUSHER_CONNECT_TIMEOUT', 1.0),
            ],
            'client_options' => [
                // Guzzle client options: https://docs.guzzlephp.org/en/stable/request-options.html
                'timeout' => (float) env('PUSHER_TIMEOUT', 2.0),
                'connect_timeout' => (float) env('PUSHER_CONNECT_TIMEOUT', 1.0),
            ],
        ],

        'ably' => [
            'driver' => 'ably',
            'key' => env('ABLY_KEY'),
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
