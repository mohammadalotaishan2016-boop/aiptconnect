<?php

namespace Modules\POA\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePOADraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && (
            $user->can('poa-template-create')
            || $user->can('poa-template-edit')
            || $user->can('poa-admin-manage')
        );
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'body_en' => 'required|string|max:500000',
            'body_ar' => 'nullable|string|max:500000',
            'country_ids' => 'required|array|min:1',
            'country_ids.*' => 'integer|exists:countries,id',
            'is_active' => 'nullable|boolean',
        ];
    }
}
