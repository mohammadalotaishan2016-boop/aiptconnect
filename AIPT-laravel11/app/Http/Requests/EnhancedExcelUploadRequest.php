<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnhancedExcelUploadRequest extends FormRequest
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
                'max:20480', // 20MB max
            ],
            'has_header_row' => [
                'nullable',
                'boolean',
            ],
            'start_row' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'end_row' => [
                'nullable',
                'integer',
                'min:1',
                'gte:start_row',
            ],
            'default_country_id' => [
                'nullable',
                'integer',
                'exists:countries,id',
            ],
            'default_class' => [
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
            'file.required' => 'Please upload an Excel file.',
            'file.mimes' => 'The file must be an Excel file (xlsx, xls, or csv).',
            'file.max' => 'The file size must not exceed 20MB.',
            'start_row.min' => 'Starting row must be at least 1.',
            'end_row.min' => 'Ending row must be at least 1.',
            'end_row.gte' => 'Ending row must be greater than or equal to starting row.',
            'default_country_id.exists' => 'The selected country is invalid.',
            'default_class.min' => 'Trademark class must be between 1 and 45.',
            'default_class.max' => 'Trademark class must be between 1 and 45.',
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
            'has_header_row' => 'header row option',
            'start_row' => 'starting row',
            'end_row' => 'ending row',
            'default_country_id' => 'default country',
            'default_class' => 'default class',
        ];
    }
}
