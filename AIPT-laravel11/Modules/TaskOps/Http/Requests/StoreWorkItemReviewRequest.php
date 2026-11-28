<?php

namespace Modules\TaskOps\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWorkItemReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('workItem'));
    }

    public function rules(): array
    {
        return [
            'score' => 'nullable|integer|min:1|max:5',
            'comment' => 'nullable|string|max:5000',
        ];
    }
}
