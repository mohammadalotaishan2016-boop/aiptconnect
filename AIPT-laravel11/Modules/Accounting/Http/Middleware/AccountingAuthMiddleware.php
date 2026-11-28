<?php

namespace Modules\Accounting\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class AccountingAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            Log::warning('Unauthorized access attempt to accounting module', [
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
                'method' => $request->method()
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Unauthorized access. Please login to continue.',
                    'redirect' => '/login'
                ], 401);
            }

            return redirect('/login')->with('error', 'Please login to access the accounting module.');
        }

        $user = Auth::user();

        // Check if user account is active
        if ($user->status == 0) {
            Auth::logout();
            Log::warning('Inactive user attempted to access accounting module', [
                'user_id' => $user->id,
                'username' => $user->username,
                'ip_address' => $request->ip()
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Your account has been deactivated. Please contact administrator.',
                    'redirect' => route('login')
                ], 403);
            }

            return redirect()->route('login')->with('error', 'Your account has been deactivated. Please contact administrator.');
        }

        // Check if user has access to accounting module
        $hasAccountingAccess = $this->checkAccountingAccess($user);
        
        if (!$hasAccountingAccess) {
            Log::warning('User attempted to access accounting module without permission', [
                'user_id' => $user->id,
                'username' => $user->username,
                'department_id' => $user->department_id,
                'ip_address' => $request->ip()
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Access denied. You do not have permission to access the accounting module.',
                    'redirect' => '/home'
                ], 403);
            }

            return redirect('/home')->with('error', 'Access denied. You do not have permission to access the accounting module.');
        }

        // Log successful access
        Log::info('User accessed accounting module', [
            'user_id' => $user->id,
            'username' => $user->username,
            'department_id' => $user->department_id,
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip()
        ]);

        // Add user info to request for use in controllers
        $request->merge(['accounting_user' => $user]);

        return $next($request);
    }

    /**
     * Check if user has access to accounting module
     *
     * @param \App\Models\User $user
     * @return bool
     */
    private function checkAccountingAccess($user)
    {
        // Check if user has accounting department access
        $accountingDepartments = [1, 2, 3, 4, 5, 6, 8]; // Accounting related department IDs
        
        if (in_array($user->department_id, $accountingDepartments)) {
            return true;
        }

        // Check if user has accounting permissions
        if ($user->hasPermissionTo('accounting-access')) {
            return true;
        }

        // Check if user has accounting roles
        if ($user->hasRole(['accounting-manager', 'accounting-employee', 'accounting-viewer'])) {
            return true;
        }

        // Check if user is admin or super admin
        if ($user->hasRole(['admin', 'super-admin'])) {
            return true;
        }

        return false;
    }
} 