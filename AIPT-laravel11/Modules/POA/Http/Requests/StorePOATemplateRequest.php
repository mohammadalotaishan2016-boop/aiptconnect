<?php

namespace Modules\POA\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePOATemplateRequest extends FormRequest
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
            ? $user->can('poa-template-edit')
            : $user->can('poa-template-create');
    }

    public function rules(): array
    {
        return [
            'template_name' => 'required|string|max:255',
            'type_id' => 'required|exists:poa_types,id',
            'country_id' => 'nullable|exists:countries,id',
            'layout' => 'required|in:single_column,bilingual_table',
            'header_en' => 'nullable|string|max:255',
            'header_ar' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'css_styles' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'requires_signature' => 'nullable|boolean',
            'clause_ids' => 'nullable|array',
            'clause_ids.*' => 'exists:poa_clauses,id',
            'action_ids' => 'nullable|array',
            'action_ids.*' => 'exists:poa_actions,id',
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:poa_subject_matters,id',
        ];
    }
}
