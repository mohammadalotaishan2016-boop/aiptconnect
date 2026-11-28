<?php

namespace Modules\FeeManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeeTypeRequest extends FormRequest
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
        $feeTypeId = $this->route('fee_type') ?? $this->route('type');
        
        $rules = [
            'category_id' => 'required|exists:fee_categories,id',
            'name' => 'required|string|max:255',
            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
            ],
            'description' => 'nullable|string|max:1000',
            'classification' => 'nullable|in:official,attorney,both',
            'is_recurring' => 'sometimes|boolean',
            'recurring_period_months' => 'nullable|integer|min:1|max:120|required_if:is_recurring,true',
            'requires_approval' => 'sometimes|boolean',
            'is_taxable' => 'sometimes|boolean',
            'tax_percentage' => 'nullable|numeric|min:0|max:100|required_if:is_taxable,true',
            'is_active' => 'sometimes|boolean',
            'metadata' => 'nullable|json',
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
            'category_id.required' => 'Please select a fee category.',
            'category_id.exists' => 'The selected category does not exist.',
            'name.required' => 'The fee type name is required.',
            'code.required' => 'The fee type code is required.',
            'code.alpha_dash' => 'The code may only contain letters, numbers, dashes and underscores.',
            'classification.in' => 'Invalid classification selected.',
            'recurring_period_months.required_if' => 'Please specify the recurring period when marking as recurring.',
            'tax_percentage.required_if' => 'Please specify the tax percentage when marking as taxable.',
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
            'category_id' => 'category',
            'name' => 'fee type name',
            'code' => 'fee type code',
            'classification' => 'classification',
            'is_recurring' => 'recurring',
            'recurring_period_months' => 'recurring period',
            'requires_approval' => 'requires approval',
            'is_taxable' => 'taxable',
            'tax_percentage' => 'tax percentage',
        ];
    }
}

