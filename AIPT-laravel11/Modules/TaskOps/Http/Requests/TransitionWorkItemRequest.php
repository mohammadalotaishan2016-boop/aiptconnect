<?php

namespace Modules\TaskOps\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\TaskOps\Entities\WorkItem;
use Modules\TaskOps\Services\TaskOpsService;

class TransitionWorkItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('workItem');

        return $this->user()->can('transition', $item);
    }

    public function rules(): array
    {
        return [
            'status' => 'required|string|max:32',
            'note' => 'nullable|string|max:2000',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            /** @var WorkItem|null $item */
            $item = $this->route('workItem');
            $to = (string) $this->input('status');
            if (! $item || $to === '') {
                return;
            }
            $service = app(TaskOpsService::class);
            if (! $service->canTransition($item, $to)) {
                $v->errors()->add('status', 'This status change is not allowed from the current state.');
            }
        });
    }
}
