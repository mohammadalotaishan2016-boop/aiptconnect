<?php

namespace Modules\Tasks\Policies;

use App\Models\User;
use Modules\Tasks\Entities\TaskTemplate;

class TaskTemplatePolicy
{
    protected function manage(User $user): bool
    {
        if ((int) ($user->role_id ?? 0) === 1) {
            return true;
        }
        if (method_exists($user, 'hasRole') && ($user->hasRole('Super Admin') || $user->hasRole('System Admin'))) {
            return true;
        }

        return $user->can('tasks-task-template-manage');
    }

    /** Anyone who can use the Tasks module may browse the template list (sidebar link). */
    protected function canBrowse(User $user): bool
    {
        if ((int) ($user->role_id ?? 0) === 1) {
            return true;
        }
        if (method_exists($user, 'hasRole') && ($user->hasRole('Super Admin') || $user->hasRole('System Admin'))) {
            return true;
        }

        return $user->can('tasks-access');
    }

    public function viewAny(User $user): bool
    {
        return $this->canBrowse($user);
    }

    public function view(User $user, TaskTemplate $taskTemplate): bool
    {
        return $this->canBrowse($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, TaskTemplate $taskTemplate): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, TaskTemplate $taskTemplate): bool
    {
        return $this->manage($user);
    }
}
