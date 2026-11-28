<?php

namespace Modules\TaskOps\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTaskTemplateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('expected_duration_minutes') && $this->input('expected_duration_minutes') === '') {
            $this->merge(['expected_duration_minutes' => null]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if (! $this->boolean('recurring_enabled')) {
                return;
            }
            if ($this->boolean('require_assignee') && ! $this->filled('recurring_default_assignee_id')) {
                $v->errors()->add(
                    'recurring_default_assignee_id',
                    'Choose a default assignee for recurring tasks when assignee is required.'
                );
            }
        });
    }

    public function authorize(): bool
    {
        return $this->user()->can('create', \Modules\TaskOps\Entities\TaskTemplate::class);
    }

    public function rules(): array
    {
        $domains = implode(',', array_keys(config('taskops.work_domains', [])));

        return [
            'name' => 'required|string|max:255',
            'department_id' => 'nullable|exists:departments,id',
            'default_title' => 'required|string|max:500',
            'default_description' => 'nullable|string|max:20000',
            'default_priority' => 'required|string|in:low,medium,high,urgent',
            'default_work_domain' => 'nullable|string|in:'.$domains,
            'due_relative_minutes' => 'nullable|integer|min:1|max:525600',
            'expected_duration_minutes' => 'nullable|integer|min:1|max:525600',
            'require_assignee' => 'sometimes|boolean',
            'checklist_template_id' => 'nullable|exists:task_ops_checklist_templates,id',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'nullable|integer|min:0|max:65535',
            'checklist_lines' => 'nullable|array|max:100',
            'checklist_lines.*' => 'nullable|string|max:500',

            'recurring_enabled' => 'sometimes|boolean',
            'recurring_frequency' => 'required_if:recurring_enabled,1|nullable|string|in:daily,weekly,monthly',
            'recurring_run_at' => 'required_if:recurring_enabled,1|nullable|date_format:H:i',
            'recurring_day_of_week' => 'required_if:recurring_frequency,weekly|nullable|integer|between:0,6',
            'recurring_day_of_month' => 'required_if:recurring_frequency,monthly|nullable|integer|between:1,28',
            'recurring_default_assignee_id' => 'nullable|exists:users,id',
        ];
    }
}
