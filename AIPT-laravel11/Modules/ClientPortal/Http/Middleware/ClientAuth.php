<?php

namespace Modules\ClientPortal\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('client')->check()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Unauthenticated'], 401);
            }
            return redirect()->route('client.login');
        }

        // Check if client is active
        $client = Auth::guard('client')->user();
        if (!$client->status) {
            Auth::guard('client')->logout();
            return redirect()->route('client.login')->with('error', __('clientportal::portal.account_deactivated'));
        }

        return $next($request);
    }
}

