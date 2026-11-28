<?php

namespace Modules\TaskOps\Policies;

use App\Models\User;
use Modules\TaskOps\Entities\WorkItem;

class WorkItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('taskops-work-item-list');
    }

    public function view(User $user, WorkItem $workItem): bool
    {
        if ($user->can('taskops-work-item-view')) {
            return true;
        }

        return (int) $workItem->assignee_id === (int) $user->id
            || (int) $workItem->created_by === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('taskops-work-item-create');
    }

    public function update(User $user, WorkItem $workItem): bool
    {
        return $user->can('taskops-work-item-edit');
    }

    public function delete(User $user, WorkItem $workItem): bool
    {
        return $user->can('taskops-work-item-delete');
    }

    public function assign(User $user, WorkItem $workItem): bool
    {
        return $user->can('taskops-work-item-assign');
    }

    public function transition(User $user, WorkItem $workItem): bool
    {
        if ($user->can('taskops-work-item-transition')) {
            return true;
        }

        return (int) $workItem->assignee_id === (int) $user->id;
    }

    public function review(User $user, WorkItem $workItem): bool
    {
        return $user->can('taskops-work-item-review');
    }

    public function comment(User $user, WorkItem $workItem): bool
    {
        return $user->can('taskops-work-item-comment')
            || (int) $workItem->assignee_id === (int) $user->id
            || (int) $workItem->created_by === (int) $user->id;
    }

    public function toggleChecklist(User $user, WorkItem $workItem): bool
    {
        return $user->can('taskops-work-item-edit')
            || (int) $workItem->assignee_id === (int) $user->id;
    }

    /**
     * Mark work complete for a single ERP domain on this task (assignee or editor).
     */
    public function toggleWorkDomain(User $user, WorkItem $workItem): bool
    {
        return $user->can('taskops-work-item-edit')
            || (int) $workItem->assignee_id === (int) $user->id;
    }

    public function trackTime(User $user, WorkItem $workItem): bool
    {
        if (! $this->view($user, $workItem)) {
            return false;
        }

        if ($user->can('taskops-work-item-edit')) {
            return true;
        }

        return (int) $workItem->assignee_id === (int) $user->id
            || (int) $workItem->created_by === (int) $user->id;
    }
}
