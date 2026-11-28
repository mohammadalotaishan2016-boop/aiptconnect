<?php

namespace Modules\TaskOps\Policies;

use App\Models\User;
use Modules\TaskOps\Entities\TaskTemplate;

class TaskTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('taskops-task-template-manage');
    }

    public function view(User $user, TaskTemplate $taskTemplate): bool
    {
        return $user->can('taskops-task-template-manage');
    }

    public function create(User $user): bool
    {
        return $user->can('taskops-task-template-manage');
    }

    public function update(User $user, TaskTemplate $taskTemplate): bool
    {
        return $user->can('taskops-task-template-manage');
    }

    public function delete(User $user, TaskTemplate $taskTemplate): bool
    {
        return $user->can('taskops-task-template-manage');
    }
}
