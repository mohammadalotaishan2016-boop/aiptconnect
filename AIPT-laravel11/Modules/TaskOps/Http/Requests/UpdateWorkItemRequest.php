<?php

namespace Modules\TaskOps\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Database\Eloquent\Relations\Relation;

class UpdateWorkItemRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('expected_duration_minutes') && $this->input('expected_duration_minutes') === '') {
            $this->merge(['expected_duration_minutes' => null]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()->can('taskops-work-item-edit');
    }

    public function rules(): array
    {
        $morphKeys = array_keys(Relation::morphMap());
        $domains = implode(',', array_keys(config('taskops.work_domains', [])));

        return [
            'title' => 'sometimes|required|string|max:500',
            'description' => 'nullable|string|max:20000',
            'priority' => 'sometimes|required|string|in:low,medium,high,urgent',
            'assignee_id' => 'nullable|exists:users,id',
            'due_at' => 'nullable|date',
            'expected_duration_minutes' => 'nullable|integer|min:1|max:525600',
            'work_domains' => 'required|array|min:1',
            'work_domains.*' => 'string|in:'.$domains,
            'subject_type' => 'nullable|string|in:'.implode(',', $morphKeys),
            'subject_id' => 'nullable|integer|min:1',
        ];
    }
}
