<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExcelSearchRequest extends FormRequest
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
        return [
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:10240', // 10MB max
            ],
            'country' => [
                'required',
                'integer',
                'exists:countries,id',
            ],
            'class' => [
                'nullable',
                'integer',
                'min:1',
                'max:45', // Trademark classes range from 1-45
            ],
            'from_row' => [
                'required',
                'integer',
                'min:1',
            ],
            'to_row' => [
                'required',
                'integer',
                'min:1',
                'gte:from_row', // Must be greater than or equal to from_row
            ],
            'search_modes' => [
                'nullable',
                'array',
            ],
            'search_modes.*' => [
                'in:exact,fuzzy,phonetic,semantic',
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
            'file.required' => 'Please upload an Excel file.',
            'file.mimes' => 'The file must be an Excel file (xlsx, xls, or csv).',
            'file.max' => 'The file size must not exceed 10MB.',
            'country.required' => 'Please select a country.',
            'country.exists' => 'The selected country is invalid.',
            'class.max' => 'Trademark class must be between 1 and 45.',
            'from_row.required' => 'Please specify the starting row.',
            'from_row.min' => 'Starting row must be at least 1.',
            'to_row.required' => 'Please specify the ending row.',
            'to_row.gte' => 'Ending row must be greater than or equal to starting row.',
            'search_modes.*.in' => 'Invalid search mode selected.',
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
            'file' => 'Excel file',
            'country' => 'country',
            'class' => 'trademark class',
            'from_row' => 'starting row',
            'to_row' => 'ending row',
            'search_modes' => 'search modes',
        ];
    }

    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        // Set default search modes if not provided
        if (!$this->has('search_modes') || empty($this->search_modes)) {
            $this->merge([
                'search_modes' => ['exact', 'fuzzy'],
            ]);
        }
    }
}

