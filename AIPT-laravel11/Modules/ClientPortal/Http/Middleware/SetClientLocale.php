<?php

namespace Modules\ClientPortal\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Modules\ClientPortal\Support\WorldLanguages;

class SetClientLocale
{
    public function handle(Request $request, Closure $next)
    {
        $client = Auth::guard('client')->user();
        $locale = $client->language ?? $request->session()->get('client_locale', 'en');

        if (! WorldLanguages::has($locale)) {
            $locale = 'en';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
