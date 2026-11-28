<?php

namespace Modules\Accounting\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AccountingRoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string  $role
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, $role)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Please login to access this resource.');
        }

        $user = Auth::user();

        // Check if user has the required role
        if (!$user->hasRole($role)) {
            Log::warning('User attempted to access accounting resource without required role', [
                'user_id' => $user->id,
                'username' => $user->username,
                'required_role' => $role,
                'user_roles' => $user->roles->pluck('name')->toArray(),
                'url' => $request->fullUrl()
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Access denied. You do not have the required role to perform this action.',
                    'required_role' => $role
                ], 403);
            }

            return redirect()->route('accounting.dashboard')
                ->with('error', 'Access denied. You do not have the required role to perform this action.');
        }

        // Log successful access
        Log::info('User accessed accounting resource with role', [
            'user_id' => $user->id,
            'username' => $user->username,
            'role' => $role,
            'url' => $request->fullUrl()
        ]);

        return $next($request);
    }
} 