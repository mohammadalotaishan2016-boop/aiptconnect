<?php

namespace Modules\Tasks\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Tasks\Entities\Workspace;

class EnsureWorkspaceMember
{
    /**
     * Verify the authenticated user is a member of the workspace bound to the route.
     * Looks up the {workspace} or {workspaceId} parameter.
     */
    public function handle(Request $request, Closure $next, ?string $minimumRole = null)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $param = $request->route('workspace') ?? $request->route('workspaceId');
        if ($param instanceof Workspace) {
            $workspace = $param;
        } else {
            $workspace = Workspace::find((int) $param);
        }
        if (! $workspace) {
            abort(404, 'Workspace not found.');
        }

        // Admin override: super-admins / role_id === 1.
        $isAdmin = ((int) ($user->role_id ?? 0) === 1)
            || (method_exists($user, 'hasRole') && ($user->hasRole('Super Admin') || $user->hasRole('System Admin')));

        if (! $isAdmin && ! $workspace->isMember((int) $user->id)) {
            abort(403, 'You are not a member of this workspace.');
        }

        if ($minimumRole && ! $isAdmin) {
            $rolesByPower = ['viewer' => 1, 'member' => 2, 'admin' => 3, 'owner' => 4];
            $userRole = $workspace->memberRole((int) $user->id) ?: 'member';
            if (($rolesByPower[$userRole] ?? 0) < ($rolesByPower[$minimumRole] ?? 0)) {
                abort(403, 'Insufficient workspace role.');
            }
        }

        $request->attributes->set('tasks_workspace', $workspace);
        return $next($request);
    }
}
