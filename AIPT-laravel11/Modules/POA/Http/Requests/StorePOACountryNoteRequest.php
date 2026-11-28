<?php

namespace Modules\POA\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePOACountryNoteRequest extends FormRequest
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
            ? $user->can('poa-note-edit')
            : $user->can('poa-note-create');
    }

    public function rules(): array
    {
        return [
            'country_id' => 'required|exists:countries,id',
            'title_en' => 'nullable|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'body_en' => 'required|string|max:500000',
            'body_ar' => 'nullable|string|max:500000',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ];
    }
};
