<?php

namespace Modules\CompanyTasks\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\CompanyTasks\Entities\RecurringRule;
use Modules\CompanyTasks\Services\AuditLogger;

class RecurringRuleController extends Controller
{
    public function index(): Renderable
    {
        $rules = RecurringRule::query()
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('companytasks::recurring.index', [
            'rules' => $rules,
        ]);
    }

    public function create(): Renderable
    {
        return view('companytasks::recurring.create');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'schedule_type' => ['required', 'in:daily,weekly,monthly'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'every_n_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'days_of_week' => ['array'],
            'days_of_week.*' => ['integer', 'min:0', 'max:6'],
            'day_of_month' => ['nullable', 'integer', 'min:1', 'max:31'],
            'default_assignee_id' => ['nullable', 'exists:users,id'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
        ]);

        $rule = RecurringRule::create([
            'template_id' => null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'schedule_type' => $data['schedule_type'],
            'timezone' => $data['timezone'] ?? 'UTC',
            'cron' => null,
            'every_n_days' => $data['every_n_days'] ?? null,
            'days_of_week' => $data['days_of_week'] ?? null,
            'day_of_month' => $data['day_of_month'] ?? null,
            'department_id' => null,
            'team_id' => null,
            'default_assignee_id' => $data['default_assignee_id'] ?? null,
            'start_at' => $data['start_at'] ?? null,
            'end_at' => $data['end_at'] ?? null,
            'last_generated_at' => null,
        ]);

        $audit->system('recurring_rule_created', RecurringRule::class, $rule->id, null, $rule->toArray());

        return redirect()
            ->route('companytasks.recurring.index')
            ->with('success', 'Recurring rule created.');
    }
}

