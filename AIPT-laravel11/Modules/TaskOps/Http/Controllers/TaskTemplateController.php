<?php

namespace Modules\TaskOps\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\TaskOps\Entities\ChecklistTemplate;
use Modules\TaskOps\Entities\RecurringTaskSeries;
use Modules\TaskOps\Entities\TaskTemplate;
use Modules\TaskOps\Entities\TaskTemplateChecklistLine;
use Modules\TaskOps\Http\Requests\StoreTaskTemplateRequest;
use Modules\TaskOps\Http\Requests\UpdateTaskTemplateRequest;
use Modules\TaskOps\Services\RecurringNextRunCalculator;

class TaskTemplateController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:taskops-task-template-manage');
        $this->authorizeResource(TaskTemplate::class, 'task_template');
    }

    public function index()
    {
        $items = TaskTemplate::query()
            ->with(['department', 'checklistTemplate', 'recurringSeries'])
            ->withCount('checklistLines')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('taskops::task-templates.index', compact('items'));
    }

    public function create()
    {
        return view('taskops::task-templates.create', $this->formDependencies());
    }

    public function store(StoreTaskTemplateRequest $request)
    {
        $data = collect($request->validated())->except(['checklist_lines'])->all();
        $data['require_assignee'] = $request->boolean('require_assignee');
        $data['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($request, $data) {
            $template = TaskTemplate::create($data);
            $this->syncChecklistLines($template, $request->input('checklist_lines', []));
            $this->syncRecurringSeries($template, $request);
        });

        return redirect()->route('taskops.task-templates.index')
            ->with('success', 'Task template created.');
    }

    public function edit(TaskTemplate $task_template)
    {
        $task_template->load(['checklistLines', 'recurringSeries']);

        return view('taskops::task-templates.edit', array_merge(
            ['taskTemplate' => $task_template],
            $this->formDependencies()
        ));
    }

    public function update(UpdateTaskTemplateRequest $request, TaskTemplate $task_template)
    {
        $data = collect($request->validated())->except(['checklist_lines'])->all();
        $data['require_assignee'] = $request->boolean('require_assignee');
        $data['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($request, $data, $task_template) {
            $task_template->update($data);
            $this->syncChecklistLines($task_template, $request->input('checklist_lines', []));
            $this->syncRecurringSeries($task_template, $request);
        });

        return redirect()->route('taskops.task-templates.index')
            ->with('success', 'Task template updated.');
    }

    public function destroy(TaskTemplate $task_template)
    {
        $task_template->delete();

        return redirect()->route('taskops.task-templates.index')
            ->with('success', 'Task template removed.');
    }

    /**
     * @return array{departments: \Illuminate\Database\Eloquent\Collection, checklistTemplates: \Illuminate\Database\Eloquent\Collection, workDomains: array}
     */
    protected function formDependencies(): array
    {
        return [
            'departments' => Department::query()->orderBy('department_name')->get(),
            'checklistTemplates' => ChecklistTemplate::query()->orderBy('name')->get(),
            'workDomains' => config('taskops.work_domains', []),
            'users' => User::query()->orderBy('name')->limit(500)->get(['id', 'name']),
        ];
    }

    protected function syncRecurringSeries(TaskTemplate $template, Request $request): void
    {
        if (! $request->boolean('recurring_enabled')) {
            RecurringTaskSeries::query()->where('task_template_id', $template->id)->delete();

            return;
        }

        $frequency = (string) $request->input('recurring_frequency');
        $rawTime = (string) $request->input('recurring_run_at', '09:00');
        if (strlen($rawTime) === 5) {
            $rawTime .= ':00';
        }

        $data = [
            'is_active' => true,
            'frequency' => $frequency,
            'run_at_time' => $rawTime,
            'day_of_week' => $frequency === 'weekly' ? (int) $request->input('recurring_day_of_week') : null,
            'day_of_month' => $frequency === 'monthly' ? (int) $request->input('recurring_day_of_month') : null,
            'default_assignee_id' => $request->filled('recurring_default_assignee_id') ? (int) $request->input('recurring_default_assignee_id') : null,
            'configured_by' => auth()->id(),
        ];

        $series = RecurringTaskSeries::updateOrCreate(
            ['task_template_id' => $template->id],
            $data
        );

        $series->refresh();
        $series->next_run_at = RecurringNextRunCalculator::firstRunFromNow($series);
        $series->save();
    }

    /**
     * @param  array<int, mixed>|null  $lines
     */
    protected function syncChecklistLines(TaskTemplate $template, ?array $lines): void
    {
        $template->checklistLines()->delete();

        if (! is_array($lines)) {
            return;
        }

        $position = 0;
        foreach ($lines as $label) {
            $label = trim((string) $label);
            if ($label === '') {
                continue;
            }

            TaskTemplateChecklistLine::create([
                'task_template_id' => $template->id,
                'label' => $label,
                'position' => $position++,
            ]);
        }
    }
}
