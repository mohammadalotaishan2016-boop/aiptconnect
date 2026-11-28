<?php

namespace Modules\Tasks\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\Workspace;
use Modules\Tasks\Entities\WorkspaceMember;

abstract class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /** Throw 403 unless authed user is a member of $workspace (admin override allowed). */
    protected function ensureMember(Workspace $workspace): void
    {
        $user = auth()->user();
        abort_unless($user, 401);
        if ((int) ($user->role_id ?? 0) === 1) {
            return;
        }
        if (method_exists($user, 'hasRole') && ($user->hasRole('Super Admin') || $user->hasRole('System Admin'))) {
            return;
        }
        abort_unless($workspace->isMember((int) $user->id), 403, 'Not a member of this workspace.');
    }

    /** Ensure the current user can access the workspace; enroll as member if needed. */
    protected function ensureMemberOrEnroll(Workspace $workspace): void
    {
        $user = auth()->user();
        abort_unless($user, 401);
        if ((int) ($user->role_id ?? 0) === 1) {
            return;
        }
        if (method_exists($user, 'hasRole') && ($user->hasRole('Super Admin') || $user->hasRole('System Admin'))) {
            return;
        }
        if ($workspace->isMember((int) $user->id)) {
            return;
        }
        WorkspaceMember::firstOrCreate(
            ['workspace_id' => $workspace->id, 'user_id' => (int) $user->id],
            ['role' => 'member', 'joined_at' => now()]
        );
    }

    protected function ensureTaskAccess(Task $task): Workspace
    {
        $workspace = $task->workspace;
        abort_unless($workspace, 404);
        $this->ensureMember($workspace);
        return $workspace;
    }
}
