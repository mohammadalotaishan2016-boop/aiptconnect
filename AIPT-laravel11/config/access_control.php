<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Master switch
    |--------------------------------------------------------------------------
    |
    | When false, the RestrictAccess middleware lets every request through.
    | Use this as an emergency kill-switch (e.g. set to false in .env if
    | something goes wrong and IT needs to reach the app from outside).
    |
    */
    'enabled' => filter_var(env('ACCESS_CONTROL_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Allowed IP addresses / CIDR ranges
    |--------------------------------------------------------------------------
    |
    | Comma-separated list. Supports plain IPv4/IPv6 addresses and IPv4 CIDR
    | notation (e.g. 172.16.0.0/23). 127.0.0.1 and ::1 are kept by default
    | so administrators can still reach the app directly from the server.
    |
    */
    'allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ACCESS_CONTROL_ALLOWED_IPS', '172.16.0.0/23,127.0.0.1,::1'))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Device policy
    |--------------------------------------------------------------------------
    |
    | block_phones  : block smartphones (iPhone, Android phone, Windows Phone, …)
    | block_tablets : also block tablets (iPad, Android tablet, …)
    |
    */
    'block_phones'  => filter_var(env('ACCESS_CONTROL_BLOCK_PHONES', true), FILTER_VALIDATE_BOOLEAN),
    'block_tablets' => filter_var(env('ACCESS_CONTROL_BLOCK_TABLETS', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Path exceptions
    |--------------------------------------------------------------------------
    |
    | Routes that must always be reachable regardless of IP / device.
    | Comma-separated, supports wildcards (e.g. "health,monitoring/*").
    |
    */
    'except_paths' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ACCESS_CONTROL_EXCEPT_PATHS', ''))
    ))),

];
