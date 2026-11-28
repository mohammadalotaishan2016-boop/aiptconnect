<?php

namespace Modules\TaskOps\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\TaskOps\Entities\TaskTemplate;

class StoreWorkItemRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('expected_duration_minutes') && $this->input('expected_duration_minutes') === '') {
            $this->merge(['expected_duration_minutes' => null]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()->can('taskops-work-item-create');
    }

    public function rules(): array
    {
        $morphKeys = array_keys(Relation::morphMap());
        $domains = implode(',', array_keys(config('taskops.work_domains', [])));

        return [
            'title' => 'required|string|max:500',
            'description' => 'nullable|string|max:20000',
            'status' => 'sometimes|string|in:triage,in_progress,blocked,review,done,cancelled',
            'priority' => 'required|string|in:low,medium,high,urgent',
            'assignee_id' => 'nullable|exists:users,id',
            'due_at' => 'nullable|date',
            'expected_duration_minutes' => 'nullable|integer|min:1|max:525600',
            'work_domains' => 'required|array|min:1',
            'work_domains.*' => 'string|in:'.$domains,
            'subject_type' => 'nullable|string|in:'.implode(',', $morphKeys),
            'subject_id' => 'nullable|integer|min:1',
            'checklist_template_id' => 'nullable|exists:task_ops_checklist_templates,id',
            'task_template_id' => 'nullable|integer|exists:task_ops_task_templates,id',
            'checklist_extra_lines' => 'nullable|array|max:100',
            'checklist_extra_lines.*' => 'nullable|string|max:500',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $tid = $this->input('task_template_id');
            if (! $tid) {
                return;
            }

            $template = TaskTemplate::find($tid);
            if (! $template || ! $template->isSelectableForWorkItemCreation($this->user())) {
                $validator->errors()->add('task_template_id', 'The selected task template is not available.');

                return;
            }

            if ($template->require_assignee && ! $this->filled('assignee_id')) {
                $validator->errors()->add('assignee_id', 'This task template requires an assignee.');
            }
        });
    }
}
