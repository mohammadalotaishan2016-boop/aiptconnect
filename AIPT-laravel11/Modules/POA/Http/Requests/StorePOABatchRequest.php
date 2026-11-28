<?php

namespace Modules\POA\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePOABatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->can('poa-document-create');
    }

    public function rules(): array
    {
        return [
            'source_module' => 'required|in:trademarks,patent,litigation',
            'applicant_id' => 'nullable|integer|min:1',
            'applicant_name' => 'required|string|max:500',
            'applicant_name_ar' => 'nullable|string|max:500',
            'applicant_address' => 'required|string|max:2000',
            'applicant_address_ar' => 'nullable|string|max:2000',
            'representative_name' => 'nullable|string|max:255',
            'representative_title' => 'nullable|string|max:255',
            'country_ids' => 'required|array|min:1',
            'country_ids.*' => 'integer|distinct|exists:countries,id',
        ];
    }
}
