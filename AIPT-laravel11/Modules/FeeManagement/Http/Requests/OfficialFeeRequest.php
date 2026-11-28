<?php

namespace Modules\FeeManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OfficialFeeRequest extends FormRequest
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
        $rules = [
            'fee_type_id' => 'required|exists:fee_types,id',
            'country_id' => 'nullable|exists:countries,id',
            'jurisdiction' => 'nullable|string|max:255',
            'official_body' => 'nullable|string|max:255',
            'base_amount' => 'required|numeric|min:0|max:9999999999.99',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.00000001|max:99999999.99999999',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after:effective_from',
            'status' => 'required|in:draft,active,archived,superseded',
            'superseded_by' => 'nullable|exists:official_fees,id',
            'notes' => 'nullable|string|max:5000',
            'conditions' => 'nullable|json',
            'reference_number' => 'nullable|string|max:255',
            'source_url' => 'nullable|url|max:500',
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
            'fee_type_id.required' => 'Please select a fee type.',
            'fee_type_id.exists' => 'The selected fee type does not exist.',
            'country_id.exists' => 'The selected country does not exist.',
            'base_amount.required' => 'The fee amount is required.',
            'base_amount.numeric' => 'The fee amount must be a valid number.',
            'base_amount.min' => 'The fee amount cannot be negative.',
            'currency.required' => 'Please specify the currency.',
            'currency.size' => 'The currency code must be exactly 3 characters (e.g., USD, SAR, EUR).',
            'exchange_rate.required' => 'The exchange rate is required.',
            'exchange_rate.min' => 'The exchange rate must be greater than zero.',
            'effective_from.required' => 'Please specify when this fee becomes effective.',
            'effective_to.after' => 'The end date must be after the start date.',
            'status.required' => 'Please select a status.',
            'status.in' => 'Invalid status selected.',
            'source_url.url' => 'Please enter a valid URL.',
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
            'fee_type_id' => 'fee type',
            'country_id' => 'country',
            'official_body' => 'official body',
            'base_amount' => 'fee amount',
            'exchange_rate' => 'exchange rate',
            'effective_from' => 'effective from date',
            'effective_to' => 'effective to date',
            'reference_number' => 'reference number',
            'source_url' => 'source URL',
        ];
    }
}

