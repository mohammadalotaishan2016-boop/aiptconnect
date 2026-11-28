<?php

namespace Modules\POA\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePOAAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->can('poa-admin-manage')) {
            return true;
        }

        return $this->isMethod('PUT') || $this->isMethod('PATCH')
            ? $user->can('poa-agent-edit')
            : $user->can('poa-agent-create');
    }

    public function rules(): array
    {
        return [
            'name_en' => 'required|string|max:500',
            'name_ar' => 'nullable|string|max:500',
            'company_type_en' => 'nullable|string|max:255',
            'company_type_ar' => 'nullable|string|max:255',
            'address_en' => 'required|string|max:2000',
            'address_ar' => 'nullable|string|max:2000',
            'civil_record_no' => 'nullable|string|max:100',
            'country_id' => 'nullable|exists:countries,id',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ];
    }
}
