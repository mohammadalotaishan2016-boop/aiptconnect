<?php
namespace Modules\TeamWatch\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TeamWatchAccess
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
        // Check if user has access to TeamWatch module
        // You can customize this logic based on your requirements
        // For example, check user role, department, or permissions
        
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // Example: Only allow users with specific department or role
        // You can modify this condition based on your business logic
        $user = auth()->user();
        
        // Check if user has access to TeamWatch (customize this condition)
        // Allow users from TMWatch department (ID: 7) and System Admin (ID: 1)
        // For example: $user->department_id == 7 (TMWatch department)
        
        if (!$this->hasTeamWatchAccess($user)) {
            abort(403, 'Access denied. You do not have permission to access TeamWatch module.');
        }

        return $next($request);
    }

    /**
     * Check if user has TeamWatch access
     *
     * @param \App\Models\User $user
     * @return bool
     */
    private function hasTeamWatchAccess($user)
    {
        // Allow users from TMWatch department (ID: 7) and System Admin (ID: 1)
        return $user->department_id == 7 || $user->id == 1;
        
        // Alternative access control options:
        
        // 1. Check role
        // return $user->hasRole('tmw_user') || $user->hasRole('admin');
        
        // 2. Check permission
        // return $user->can('access_teamwatch');
        
        // 3. Check specific user IDs
        // return in_array($user->id, [1, 2, 3, 4, 5]);
        
        // 4. Check multiple departments
        // return in_array($user->department_id, [7, 15]); // TMW and Accounting
    }
}
