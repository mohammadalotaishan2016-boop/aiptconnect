<?php

namespace Modules\Secretary\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SecretaryPermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string  $permission
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, string $permission)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Please login to access this resource.');
        }

        // Check if user has the required permission
        if (!Auth::user()->can($permission)) {
            // Check if user has Secretary Admin role (bypass permission check)
            if (Auth::user()->hasRole('Secretary Admin') || Auth::user()->hasRole('SuperAdmin')) {
                return $next($request);
            }

            // Return 403 Forbidden for API requests
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to perform this action.',
                    'permission_required' => $permission
                ], 403);
            }

            // Return 403 view for web requests
            return response()->view('errors.403', [
                'message' => 'You do not have permission to access this resource.',
                'permission_required' => $permission
            ], 403);
        }

        return $next($request);
    }
}
