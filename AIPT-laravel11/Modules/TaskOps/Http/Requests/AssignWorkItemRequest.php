<?php

namespace Modules\TaskOps\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignWorkItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assign', $this->route('workItem'));
    }

    public function rules(): array
    {
        return [
            'assignee_id' => 'nullable|exists:users,id',
            'handoff_note' => 'nullable|string|max:500',
        ];
    }
}
