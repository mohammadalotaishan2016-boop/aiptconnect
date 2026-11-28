<?php

namespace Modules\FeeManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeeScheduleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $scheduleId = $this->route('fee_schedule') ?? $this->route('schedule');
        
        $rules = [
            'name' => 'required|string|max:255',
            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('fee_schedules', 'code')->ignore($scheduleId),
            ],
            'description' => 'nullable|string|max:1000',
            'category_id' => 'nullable|exists:fee_categories,id',
            'schedule_type' => 'required|in:standard,promotional,custom,contract',
            'client_id' => 'nullable|exists:acc_clients,id',
            'valid_from' => 'required|date',
            'valid_to' => 'nullable|date|after:valid_from',
            'is_active' => 'sometimes|boolean',
            'priority' => 'sometimes|integer|min:0|max:100',
            'conditions' => 'nullable|json',
            'approved_by' => 'nullable|exists:users,id',
            'approved_at' => 'nullable|date',
        ];

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'name.required' => 'The schedule name is required.',
            'code.required' => 'The schedule code is required.',
            'code.unique' => 'This schedule code already exists.',
            'code.alpha_dash' => 'The code may only contain letters, numbers, dashes and underscores.',
            'category_id.exists' => 'The selected category does not exist.',
            'schedule_type.required' => 'Please select a schedule type.',
            'schedule_type.in' => 'Invalid schedule type selected.',
            'client_id.exists' => 'The selected client does not exist.',
            'valid_from.required' => 'Please specify when this schedule becomes valid.',
            'valid_to.after' => 'The end date must be after the start date.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            'name' => 'schedule name',
            'code' => 'schedule code',
            'category_id' => 'category',
            'schedule_type' => 'schedule type',
            'client_id' => 'client',
            'valid_from' => 'valid from date',
            'valid_to' => 'valid to date',
            'is_active' => 'active status',
        ];
    }
}

