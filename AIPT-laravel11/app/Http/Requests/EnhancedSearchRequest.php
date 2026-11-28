<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnhancedSearchRequest extends FormRequest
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
                'nullable',
                'in:ar,en',
            ],
            'country_id' => [
                'nullable',
                'integer',
                'exists:countries,id',
            ],
            'class' => [
                'nullable',
                'integer',
                'min:1',
                'max:45',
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
            'language.in' => 'Language must be either Arabic (ar) or English (en).',
            'country_id.exists' => 'The selected country is invalid.',
            'class.min' => 'Trademark class must be between 1 and 45.',
            'class.max' => 'Trademark class must be between 1 and 45.',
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
    }
}
