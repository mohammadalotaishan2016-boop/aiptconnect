<?php

namespace Modules\FeeManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttorneyFeeRequest extends FormRequest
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
            'country_id' => 'required|exists:pt_countries,id',
            'service_tier' => 'nullable|string|max:100',
            'pricing_model' => 'required|in:fixed,hourly,percentage,tiered,custom',
            'base_amount' => 'required|numeric|min:0|max:9999999999.99',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.00000001|max:99999999.99999999',
            'minimum_amount' => 'nullable|numeric|min:0|max:9999999999.99|lte:base_amount',
            'maximum_amount' => 'nullable|numeric|min:0|max:9999999999.99|gte:base_amount',
            'hourly_rate' => 'nullable|numeric|min:0|max:9999999999.99|required_if:pricing_model,hourly',
            'estimated_hours' => 'nullable|integer|min:1|max:10000',
            'percentage_rate' => 'nullable|numeric|min:0|max:100|required_if:pricing_model,percentage',
            'tiered_pricing' => 'nullable|json',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after:effective_from',
            'status' => 'required|in:draft,active,archived,superseded',
            'superseded_by' => 'nullable|exists:attorney_fees,id',
            'description' => 'nullable|string|max:5000',
            'terms_and_conditions' => 'nullable|string|max:10000',
            'requires_client_approval' => 'sometimes|boolean',
            'is_negotiable' => 'sometimes|boolean',
            'discounts' => 'nullable|json',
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
            'country_id.required' => 'Please select a country.',
            'country_id.exists' => 'The selected country does not exist.',
            'pricing_model.required' => 'Please select a pricing model.',
            'pricing_model.in' => 'Invalid pricing model selected.',
            'base_amount.required' => 'The fee amount is required.',
            'base_amount.numeric' => 'The fee amount must be a valid number.',
            'base_amount.min' => 'The fee amount cannot be negative.',
            'currency.required' => 'Please specify the currency.',
            'currency.size' => 'The currency code must be exactly 3 characters (e.g., USD, SAR, EUR).',
            'exchange_rate.required' => 'The exchange rate is required.',
            'exchange_rate.min' => 'The exchange rate must be greater than zero.',
            'minimum_amount.lte' => 'The minimum amount cannot exceed the base amount.',
            'maximum_amount.gte' => 'The maximum amount cannot be less than the base amount.',
            'hourly_rate.required_if' => 'The hourly rate is required for hourly pricing model.',
            'percentage_rate.required_if' => 'The percentage rate is required for percentage pricing model.',
            'effective_from.required' => 'Please specify when this fee becomes effective.',
            'effective_to.after' => 'The end date must be after the start date.',
            'status.required' => 'Please select a status.',
            'status.in' => 'Invalid status selected.',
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
            'service_tier' => 'service tier',
            'pricing_model' => 'pricing model',
            'base_amount' => 'fee amount',
            'exchange_rate' => 'exchange rate',
            'minimum_amount' => 'minimum amount',
            'maximum_amount' => 'maximum amount',
            'hourly_rate' => 'hourly rate',
            'estimated_hours' => 'estimated hours',
            'percentage_rate' => 'percentage rate',
            'tiered_pricing' => 'tiered pricing',
            'effective_from' => 'effective from date',
            'effective_to' => 'effective to date',
            'terms_and_conditions' => 'terms and conditions',
            'requires_client_approval' => 'requires client approval',
            'is_negotiable' => 'negotiable',
        ];
    }
}

