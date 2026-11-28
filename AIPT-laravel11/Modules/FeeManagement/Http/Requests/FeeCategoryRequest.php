<?php

namespace Modules\FeeManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeeCategoryRequest extends FormRequest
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
        $categoryId = $this->route('fee_category') ?? $this->route('category');
        
        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('fee_categories', 'name')->ignore($categoryId),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('fee_categories', 'code')->ignore($categoryId),
            ],
            'description' => 'nullable|string|max:1000',
            'type' => 'required|in:official,attorney,both',
            'is_active' => 'sometimes|boolean',
            'display_order' => 'sometimes|integer|min:0|max:999',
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
            'name.required' => 'The category name is required.',
            'name.unique' => 'This category name already exists.',
            'code.required' => 'The category code is required.',
            'code.unique' => 'This category code already exists.',
            'code.alpha_dash' => 'The code may only contain letters, numbers, dashes and underscores.',
            'type.required' => 'Please select a category type.',
            'type.in' => 'Invalid category type selected.',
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
            'name' => 'category name',
            'code' => 'category code',
            'type' => 'category type',
            'is_active' => 'active status',
            'display_order' => 'display order',
        ];
    }
}

