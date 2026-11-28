<?php

namespace Modules\TaskOps\Services;

use Illuminate\Support\Facades\DB;
use Modules\TaskOps\Entities\ChecklistTemplate;
use Modules\TaskOps\Entities\RecurringTaskSeries;
use Modules\TaskOps\Entities\TaskTemplate;
use Modules\TaskOps\Entities\WorkItem;
use Modules\TaskOps\Entities\WorkItemActivity;
use Modules\TaskOps\Entities\WorkItemChecklistItem;
use Modules\TaskOps\Entities\WorkItemDomain;

class TaskOpsService
{
    /**
     * @return array<string, array<int, string>>
     */
    public static function allowedTransitions(): array
    {
        return [
            'triage' => ['in_progress', 'cancelled'],
            'in_progress' => ['blocked', 'review', 'done', 'cancelled'],
            'blocked' => ['in_progress', 'cancelled'],
            'review' => ['done', 'in_progress', 'cancelled'],
            'done' => [],
            'cancelled' => [],
        ];
    }

    public function canTransition(WorkItem $item, string $toStatus): bool
    {
        $map = self::allowedTransitions();

        return in_array($toStatus, $map[$item->status] ?? [], true);
    }

    public function transition(WorkItem $item, string $toStatus, ?int $performedBy = null, ?string $note = null): WorkItem
    {
        if (! $this->canTransition($item, $toStatus)) {
            throw new \InvalidArgumentException("Cannot transition from {$item->status} to {$toStatus}.");
        }

        $performedBy = $performedBy ?? auth()->id();
        $oldStatus = $item->status;

        return DB::transaction(function () use ($item, $toStatus, $oldStatus, $performedBy, $note) {
            $updates = ['status' => $toStatus];

            if ($toStatus === 'in_progress' && ! $item->started_at) {
                $updates['started_at'] = now();
            }

            if ($toStatus === 'done') {
                $updates['completed_at'] = now();
            }

            if (in_array($toStatus, ['cancelled', 'triage', 'review', 'blocked', 'in_progress'], true) && $oldStatus === 'done') {
                $updates['completed_at'] = null;
            }

            $item->update($updates);
            $item->refresh();

            $description = $note ?: "Status changed from {$oldStatus} to {$toStatus}";
            $this->logActivity($item, 'status_changed', $description, [
                'status' => $oldStatus,
            ], [
                'status' => $toStatus,
            ], $performedBy);

            return $item;
        });
    }

    public function assign(WorkItem $item, ?int $assigneeId, ?int $performedBy = null, ?string $handoffNote = null): WorkItem
    {
        $performedBy = $performedBy ?? auth()->id();
        $old = $item->assignee_id;

        return DB::transaction(function () use ($item, $assigneeId, $old, $performedBy, $handoffNote) {
            $item->update(['assignee_id' => $assigneeId]);
            $item->refresh();

            $note = trim((string) $handoffNote);
            $description = 'Assignee updated';
            if ($note !== '') {
                $description .= '. Handoff: '.$note;
            }

            $this->logActivity($item, 'assigned', $description, [
                'assignee_id' => $old,
            ], [
                'assignee_id' => $assigneeId,
            ], $performedBy);

            return $item;
        });
    }

    public function generateReference(): string
    {
        $prefix = 'OPS-'.now()->format('Y').'-';
        $last = WorkItem::withTrashed()
            ->where('reference', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('reference');

        $next = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $m)) {
            $next = (int) $m[1] + 1;
        }

        return $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Create a work item from a recurring series (scheduler). Returns null if the template is inactive or assignee rules block creation.
     */
    public function spawnWorkItemFromRecurringSeries(RecurringTaskSeries $series): ?WorkItem
    {
        $template = TaskTemplate::with('checklistLines')->find($series->task_template_id);
        if (! $template || ! $template->is_active) {
            return null;
        }

        if ($template->require_assignee && ! $series->default_assignee_id) {
            return null;
        }

        $actorId = $series->configured_by ?? (int) config('taskops.recurring_system_user_id', 1);

        return DB::transaction(function () use ($series, $template, $actorId) {
            $ref = $this->generateReference();

            $dueAt = null;
            if ($template->due_relative_minutes) {
                $dueAt = now()->addMinutes((int) $template->due_relative_minutes);
            }

            $title = trim($template->default_title).' — '.now()->format('Y-m-d');

            $domainInput = $template->default_work_domain ? [$template->default_work_domain] : [];
            $domainKeys = WorkDomainResolver::resolveMany(null, $domainInput);

            $workItem = WorkItem::create([
                'reference' => $ref,
                'title' => $title,
                'description' => $template->default_description,
                'status' => 'triage',
                'priority' => $template->default_priority,
                'assignee_id' => $series->default_assignee_id,
                'created_by' => $actorId,
                'due_at' => $dueAt,
                'expected_duration_minutes' => $template->expected_duration_minutes,
                'checklist_template_id' => $template->checklist_template_id,
                'task_template_id' => $template->id,
                'recurring_series_id' => $series->id,
            ]);

            $this->syncWorkDomains($workItem, $domainKeys);

            $this->logActivity(
                $workItem,
                'created',
                'Recurring task instance created',
                null,
                [
                    'reference' => $ref,
                    'status' => 'triage',
                    'recurring_series_id' => $series->id,
                    'work_domains' => $domainKeys,
                ],
                $actorId
            );

            $this->applyChecklistTemplate($workItem, $template->checklist_template_id);
            if ($template->checklistLines->isNotEmpty()) {
                $this->applyTaskTemplateChecklistLines($workItem, $template);
            }

            return $workItem;
        });
    }

    public function applyChecklistTemplate(WorkItem $workItem, ?int $templateId): void
    {
        if (! $templateId) {
            return;
        }

        $template = ChecklistTemplate::with('lines')->find($templateId);
        if (! $template) {
            return;
        }

        foreach ($template->lines as $line) {
            WorkItemChecklistItem::create([
                'work_item_id' => $workItem->id,
                'label' => $line->label,
                'position' => $line->position,
            ]);
        }
    }

    /**
     * Append checklist rows defined on a task template (after shared checklist template, if any).
     */
    public function applyTaskTemplateChecklistLines(WorkItem $workItem, TaskTemplate $taskTemplate): void
    {
        $lines = $taskTemplate->relationLoaded('checklistLines')
            ? $taskTemplate->checklistLines
            : $taskTemplate->checklistLines()->orderBy('position')->get();

        if ($lines->isEmpty()) {
            return;
        }

        $max = (int) WorkItemChecklistItem::query()
            ->where('work_item_id', $workItem->id)
            ->max('position');

        $position = $max + 1;

        foreach ($lines as $line) {
            WorkItemChecklistItem::create([
                'work_item_id' => $workItem->id,
                'label' => $line->label,
                'position' => $position++,
            ]);
        }
    }

    /**
     * Append ad-hoc checklist lines from the create form (after shared template + task template lines).
     *
     * @param  array<int, mixed>|null  $rawLines
     */
    public function applyAdhocChecklistLines(WorkItem $workItem, ?array $rawLines): void
    {
        if (! is_array($rawLines)) {
            return;
        }

        $labels = [];
        foreach ($rawLines as $label) {
            $label = trim((string) $label);
            if ($label !== '') {
                $labels[] = $label;
            }
        }

        if ($labels === []) {
            return;
        }

        $max = (int) WorkItemChecklistItem::query()
            ->where('work_item_id', $workItem->id)
            ->max('position');

        $position = $max + 1;

        foreach ($labels as $label) {
            WorkItemChecklistItem::create([
                'work_item_id' => $workItem->id,
                'label' => $label,
                'position' => $position++,
            ]);
        }
    }

    public function logActivity(
        WorkItem $item,
        string $action,
        ?string $description,
        ?array $oldValues,
        ?array $newValues,
        ?int $performedBy
    ): WorkItemActivity {
        return $item->activities()->create([
            'action' => $action,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'performed_by' => $performedBy,
        ]);
    }

    public function toggleChecklistItem(WorkItemChecklistItem $item, int $userId): WorkItemChecklistItem
    {
        if ($item->done_at) {
            $item->update([
                'done_at' => null,
                'done_by' => null,
            ]);
        } else {
            $item->update([
                'done_at' => now(),
                'done_by' => $userId,
            ]);
        }

        return $item->refresh();
    }

    /**
     * @param  array<int, string>  $domainKeys
     */
    public function syncWorkDomains(WorkItem $workItem, array $domainKeys): void
    {
        $allowed = array_keys(config('taskops.work_domains', []));
        $keys = array_values(array_unique(array_filter(
            $domainKeys,
            fn ($k) => is_string($k) && in_array($k, $allowed, true)
        )));
        if ($keys === []) {
            $keys = ['general'];
        }
        sort($keys);

        $workItem->workDomains()->whereNotIn('domain', $keys)->delete();

        foreach ($keys as $domain) {
            WorkItemDomain::firstOrCreate(
                [
                    'work_item_id' => $workItem->id,
                    'domain' => $domain,
                ],
                []
            );
        }
    }
}
