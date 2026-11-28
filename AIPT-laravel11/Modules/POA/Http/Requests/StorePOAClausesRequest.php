<?php

namespace Modules\POA\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePOAClausesRequest extends FormRequest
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
            ? $user->can('poa-clause-edit')
            : $user->can('poa-clause-create');
    }

    public function rules(): array
    {
        // بيجيب الموديل من الـ route binding (poa_clauses/{poaClause})
        // لو الطلب store، مش هيلاقي حاجة فهيرجع null تلقائي
        $ignoreId = $this->route('poaClause')?->id;
 
        return [
            'clause_key'  => [
                'required', 'string', 'max:255',
                Rule::unique('poa_clauses', 'clause_key')->ignore($ignoreId),
            ],
            'type_id'     => ['required', 'integer', 'exists:poa_types,id'],
            'country_id'  => [ 'nullable','integer', 'exists:countries,id'],
            'content_en'  => ['required', 'string'],
            'content_ar'  => ['required', 'string'],
            'sort_order'  => ['nullable', 'integer', 'min:0'],
            'is_active'   => ['sometimes', 'boolean'],
        ];
    }
 
    public function messages(): array
    {
        return [
            'clause_key.required' => 'Clause key is required.',
            'clause_key.unique'   => 'This clause key already exists.',
            'type_id.exists'      => 'Selected POA type does not exist.',
            'country_id.exists'   => 'Selected country does not exist.',
        ];
    }
}