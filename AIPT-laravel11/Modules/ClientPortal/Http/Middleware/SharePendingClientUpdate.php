<?php

namespace Modules\ClientPortal\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Modules\ClientPortal\Entities\PortalClientUpdate;

class SharePendingClientUpdate
{
    public function handle(Request $request, Closure $next)
    {
        $pending = null;

        if (Auth::guard('client')->check()
            && ! $request->ajax()
            && ! $request->expectsJson()
            && ! $request->routeIs(['client.updates.acknowledge', 'client.logout'])
        ) {
            try {
                $pending = PortalClientUpdate::nextPendingFor(Auth::guard('client')->user());
            } catch (\Throwable $e) {
                $pending = null;
            }
        }

        View::share('pendingClientUpdate', $pending);

        return $next($request);
    }
}
