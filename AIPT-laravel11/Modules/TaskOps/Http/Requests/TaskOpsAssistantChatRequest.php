<?php

namespace Modules\TaskOps\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaskOpsAssistantChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && ($this->user()->can('taskops-assistant-use') || $this->user()->can('taskops-work-item-list'));
    }

    public function rules(): array
    {
        return [
            'message' => 'required|string|min:1|max:8000',
            'history' => 'nullable|array|max:40',
            'history.*.role' => 'required_with:history|string|in:user,assistant',
            'history.*.content' => 'required_with:history|string|max:12000',
        ];
    }
}
