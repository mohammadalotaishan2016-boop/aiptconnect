<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WordSearchRequest extends FormRequest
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
            'search_term' => [
                'required',
                'string',
                'min:2',
                'max:500',
            ],
            'language' => [
                'required',
                'in:ar,en',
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
                'max:45',
            ],
            'product_number' => [
                'nullable',
                'string',
                'max:100',
            ],
            'search_modes' => [
                'nullable',
                'array',
            ],
            'search_modes.*' => [
                'in:exact,fuzzy,phonetic,semantic',
            ],
            'limit' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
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
            'search_term.required' => 'Please enter a search term.',
            'search_term.min' => 'Search term must be at least 2 characters.',
            'search_term.max' => 'Search term must not exceed 500 characters.',
            'language.required' => 'Please select a language.',
            'language.in' => 'Language must be either Arabic (ar) or English (en).',
            'country.required' => 'Please select a country.',
            'country.exists' => 'The selected country is invalid.',
            'class.max' => 'Trademark class must be between 1 and 45.',
            'search_modes.*.in' => 'Invalid search mode selected.',
            'limit.max' => 'Result limit must not exceed 100.',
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
            'search_term' => 'search term',
            'language' => 'language',
            'country' => 'country',
            'class' => 'trademark class',
            'product_number' => 'product number',
            'search_modes' => 'search modes',
            'limit' => 'result limit',
        ];
    }

    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        // Trim search term
        if ($this->has('search_term')) {
            $this->merge([
                'search_term' => trim($this->search_term),
            ]);
        }

        // Set default search modes if not provided
        if (!$this->has('search_modes') || empty($this->search_modes)) {
            $this->merge([
                'search_modes' => ['exact', 'fuzzy'],
            ]);
        }

        // Set default limit
        if (!$this->has('limit')) {
            $this->merge([
                'limit' => 50,
            ]);
        }
    }
}

