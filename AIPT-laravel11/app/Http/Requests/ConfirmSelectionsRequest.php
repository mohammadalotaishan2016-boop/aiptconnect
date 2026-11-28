<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmSelectionsRequest extends FormRequest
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
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Decode JSON if selections is a string
        if ($this->has('selections') && is_string($this->selections)) {
            $this->merge([
                'selections' => json_decode($this->selections, true)
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'selections' => [
                'required',
                'array',
                'min:1',
            ],
            'selections.*.row_number' => [
                'required',
                'integer',
                'min:1',
            ],
            'selections.*.search_term' => [
                'required',
                'string',
            ],
            'selections.*.search_language' => [
                'required',
                'in:en,ar',
            ],
            'selections.*.selected_product_id' => [
                'nullable',
                'integer',
                'exists:products_recognisers,id',
            ],
            'selections.*.match_type' => [
                'required',
                'in:exact,like,synonym,none',
            ],
            'selections.*.confidence_score' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],
            'selections.*.country_id' => [
                'nullable',
                'integer',
                'exists:countries,id',
            ],
            'selections.*.class' => [
                'nullable',
                'integer',
                'min:1',
                'max:45',
            ],
            'selections.*.notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'selections.required' => 'At least one selection is required.',
            'selections.*.selected_product_id.exists' => 'Selected product is invalid.',
            'selections.*.match_type.in' => 'Invalid match type.',
            'selections.*.search_language.in' => 'Invalid search language.',
        ];
    }
}
