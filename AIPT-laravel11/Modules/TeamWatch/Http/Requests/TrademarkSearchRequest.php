<?php

namespace Modules\TeamWatch\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Trademark Search Request Validation
 * 
 * Validates all search parameters for the trademark search functionality.
 * Ensures data integrity and prevents malicious input.
 * 
 * @package Modules\TeamWatch\Http\Requests
 */
class TrademarkSearchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Quick search
            'q' => ['nullable', 'string', 'max:255'],
            
            // Field-specific searches
            'trademark_name' => ['nullable', 'string', 'max:255'],
            'aiptref' => ['nullable', 'string', 'max:100'],
            'clientref' => ['nullable', 'string', 'max:100'],
            'register_no' => ['nullable', 'string', 'max:100'],
            'filing_no' => ['nullable', 'string', 'max:100'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'applicant_name' => ['nullable', 'string', 'max:255'],
            
            // Search mode for trademark name (supports multiple modes)
            'search_mode' => ['nullable', 'array'],
            'search_mode.*' => ['nullable', Rule::in(['exact', 'partial', 'starts_with', 'ends_with', 'phonetic', 'smart'])],
            
            // Filters
            'country_id' => ['nullable', 'array'],
            'country_id.*' => ['integer', 'exists:countries,id'],
            'class' => ['nullable', 'string', 'max:100'], // Supports comma-separated values
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'applicant_id' => ['nullable', 'integer', 'exists:applicants,id'],
            'associate_id' => ['nullable', 'integer', 'exists:associates,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'tkt_type' => ['nullable', 'string', 'max:50'],
            'procedure_id' => ['nullable', 'integer', 'exists:procedures,id'],
            'methode_id' => ['nullable', 'integer', 'exists:methodes,id'],
            
            // Boolean filters
            'has_logo' => ['nullable', 'boolean'],
            'linked_to_case' => ['nullable', 'boolean'],
            
            // Date range filters
            'filing_date_from' => ['nullable', 'date', 'date_format:Y-m-d'],
            'filing_date_to' => ['nullable', 'date', 'date_format:Y-m-d', 'after_or_equal:filing_date_from'],
            'created_from' => ['nullable', 'date', 'date_format:Y-m-d'],
            'created_to' => ['nullable', 'date', 'date_format:Y-m-d', 'after_or_equal:created_from'],
            
            // Pagination & sorting
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort_by' => ['nullable', Rule::in([
                'relevance', 'trademark_name', 'aiptref', 'class', 
                'country', 'client', 'applicant', 'filing_date', 
                'created_at', 'updated_at'
            ])],
            'sort_dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.max' => 'Search term cannot exceed 255 characters.',
            'trademark_name.max' => 'Trademark name cannot exceed 255 characters.',
            'country_id.*.exists' => 'Selected country is invalid.',
            'client_id.exists' => 'Selected client is invalid.',
            'applicant_id.exists' => 'Selected applicant is invalid.',
            'filing_date_to.after_or_equal' => 'End date must be after or equal to start date.',
            'created_to.after_or_equal' => 'End date must be after or equal to start date.',
            'per_page.in' => 'Results per page must be 10, 25, 50, or 100.',
            'sort_by.in' => 'Invalid sort field selected.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'q' => 'search term',
            'trademark_name' => 'trademark name',
            'aiptref' => 'AIPT reference',
            'clientref' => 'client reference',
            'register_no' => 'registration number',
            'filing_no' => 'filing number',
            'client_name' => 'client name',
            'applicant_name' => 'applicant name',
            'country_id' => 'country',
            'client_id' => 'client',
            'applicant_id' => 'applicant',
            'associate_id' => 'associate',
            'assigned_to' => 'assigned user',
            'tkt_type' => 'ticket type',
            'procedure_id' => 'procedure',
            'methode_id' => 'method',
            'filing_date_from' => 'filing date from',
            'filing_date_to' => 'filing date to',
            'created_from' => 'created date from',
            'created_to' => 'created date to',
            'per_page' => 'results per page',
            'sort_by' => 'sort field',
            'sort_dir' => 'sort direction',
        ];
    }

    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        // Convert string booleans to actual booleans
        if ($this->has('has_logo') && !is_bool($this->has_logo)) {
            $this->merge([
                'has_logo' => filter_var($this->has_logo, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            ]);
        }
        
        if ($this->has('linked_to_case') && !is_bool($this->linked_to_case)) {
            $this->merge([
                'linked_to_case' => filter_var($this->linked_to_case, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            ]);
        }
        
        // Trim search inputs
        $fieldsToTrim = ['q', 'trademark_name', 'aiptref', 'clientref', 'register_no', 'filing_no', 'client_name', 'applicant_name'];
        
        foreach ($fieldsToTrim as $field) {
            if ($this->has($field) && is_string($this->$field)) {
                $this->merge([$field => trim($this->$field)]);
            }
        }
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param \Illuminate\Contracts\Validation\Validator $validator
     * @return void
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        // For AJAX requests, return JSON response
        if ($this->expectsJson()) {
            $response = response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
            
            throw new \Illuminate\Validation\ValidationException($validator, $response);
        }
        
        parent::failedValidation($validator);
    }
}
