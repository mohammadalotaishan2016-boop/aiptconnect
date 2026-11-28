<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TeamWatchAccess
{
    /**
     * Handle an incoming request.
     * Only allow TeamWatch department (ID: 7) or System Admin (ID: 1) to access
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            // For API requests, return JSON
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Please authenticate first.'
                ], 401);
            }
            // For web requests, redirect to login
            return redirect()->route('login');
        }

        $user = auth()->user();
        
        // Allow TeamWatch department (ID: 7) or System Admin (ID: 1)
        if ($user->department_id == 7 || $user->id == 1) {
            return $next($request);
        }

        // For API requests, return JSON
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. Only TeamWatch department has access to this resource.'
            ], 403);
        }

        // For web requests, show 403 error page
        abort(403, 'Access denied. Only TeamWatch department (ID: 7) or System Admin has access to this module.');
    }
}

