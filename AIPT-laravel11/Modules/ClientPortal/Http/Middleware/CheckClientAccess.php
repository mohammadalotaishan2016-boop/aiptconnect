<?php

namespace Modules\ClientPortal\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckClientAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $department
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $department)
    {
        $client = Auth::guard('client')->user();
        
        if (!$client) {
            return redirect()->route('client.login');
        }

        // Check if client has access to the specified department
        if (!$client->hasAccessTo($department)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Access denied to this department'], 403);
            }
            return redirect()->route('client.dashboard')->with('error', __('clientportal::portal.section_denied'));
        }

        return $next($request);
    }
}

