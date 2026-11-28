<?php

namespace Modules\Secretary\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSecretaryTicketCommentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('comment') && ! $this->has('comments')) {
            $this->merge(['comments' => [$this->input('comment')]]);
        }

        // Normalize to real booleans (form uses hidden 0 + checkbox 1 so POST is always "0" or "1").
        $this->merge([
            'is_internal' => (bool) (int) $this->input('is_internal', 0),
            'is_visible_to_client' => (bool) (int) $this->input('is_visible_to_client', 0),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules()
    {
        return [
            'comments' => 'required|array|min:1',
            'comments.*' => 'nullable|string|max:5000',
            'type' => 'nullable|in:comment,status_change,assignment,resolution,internal_note',
            'is_internal' => 'boolean',
            'is_visible_to_client' => 'boolean',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:20480|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif,mp3,m4a,wav,aac,ogg,opus,webm,flac',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $lines = array_values(array_filter(array_map('trim', $this->input('comments', []))));
            if (count($lines) === 0) {
                $validator->errors()->add('comments', __('Add at least one comment with text.'));
            }
        });
    }

    /**
     * Non-empty comment bodies after trim (for the controller).
     *
     * @return array<int, string>
     */
    public function commentBodies(): array
    {
        return array_values(array_filter(array_map('trim', $this->input('comments', []))));
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages()
    {
        return [
            'comments.required' => 'Add at least one comment.',
            'comments.min' => 'Add at least one comment.',
            'comments.*.max' => 'Each comment may not be greater than 5000 characters.',
            'type.in' => 'The selected type is invalid.',
            'is_internal.boolean' => 'The internal field must be true or false.',
            'is_visible_to_client.boolean' => 'The visible to client field must be true or false.',
            'attachments.array' => 'The attachments must be an array.',
            'attachments.*.file' => 'Each attachment must be a file.',
            'attachments.*.max' => 'Each attachment may not be greater than 20MB.',
            'attachments.*.mimes' => 'Each attachment must be a document, image, or audio file (including voice recordings: MP3, M4A, WAV, etc.).',
        ];
    }
}














