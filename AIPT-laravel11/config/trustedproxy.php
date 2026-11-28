<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Proxies / load balancers whose X-Forwarded-* headers are honoured, so the
    | client IP checked by RestrictAccess is the real visitor and not the proxy.
    | Comma-separated IPs or CIDR ranges, e.g. "127.0.0.1,::1" for an ngrok agent
    | or nginx on the same host. Empty = trust none; a request that still arrives
    | with X-Forwarded-For from a local address is then refused by RestrictAccess.
    | Never use "*" while the IP allow-list is enabled: any visitor could then
    | fake an allowed IP with the X-Forwarded-For header.
    |
    | Read by Illuminate\Http\Middleware\TrustProxies when
    | App\Http\Middleware\TrustProxies::$proxies is empty.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
