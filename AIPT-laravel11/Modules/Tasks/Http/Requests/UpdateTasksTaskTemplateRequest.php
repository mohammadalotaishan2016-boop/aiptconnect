<?php

namespace Modules\Tasks\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Tasks\Entities\TaskTemplate;
use Modules\Tasks\Entities\Workspace;

class UpdateTasksTaskTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var TaskTemplate|null $tpl */
        $tpl = $this->route('taskTemplate');

        return $tpl && $this->user() && $this->user()->can('update', $tpl);
    }

    public function rules(): array
    {
        /** @var TaskTemplate $tpl */
        $tpl = $this->route('taskTemplate');
        $workspaceId = $this->filled('workspace_id') ? (int) $this->workspace_id : null;

        return [
            'name'                     => ['required', 'string', 'max:160'],
            'slug'                     => [
                'nullable', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('tasks_task_templates', 'slug')
                    ->ignore($tpl->id)
                    ->where(
                        fn ($q) => $workspaceId === null
                            ? $q->whereNull('workspace_id')
                            : $q->where('workspace_id', $workspaceId)
                    ),
            ],
            'workspace_id'             => ['nullable', 'integer', 'exists:tasks_workspaces,id'],
            'default_title'            => ['required', 'string', 'max:500'],
            'default_description'      => ['nullable', 'string', 'max:20000'],
            'default_priority'         => ['nullable', 'string', 'in:low,normal,high,urgent,critical'],
            'require_assignee'         => ['sometimes', 'boolean'],
            'due_relative_minutes'     => ['nullable', 'integer', 'min:1', 'max:525600'],
            'estimate_minutes'         => ['nullable', 'integer', 'min:1', 'max:525600'],
            'checklist_section_title'  => ['nullable', 'string', 'max:200'],
            'checklist_lines'          => ['nullable', 'array', 'max:100'],
            'checklist_lines.*'        => ['nullable', 'string', 'max:500'],
            'is_active'                => ['sometimes', 'boolean'],
            'sort_order'               => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v): void {
            $wid = $this->filled('workspace_id') ? (int) $this->workspace_id : null;
            if ($wid === null) {
                return;
            }
            $user = $this->user();
            if (! $user) {
                return;
            }
            $ws = Workspace::query()->find($wid);
            if (! $ws || ! $ws->isMember((int) $user->id)) {
                $v->errors()->add('workspace_id', 'You must be a member of the selected workspace.');
            }
        });
    }
}
