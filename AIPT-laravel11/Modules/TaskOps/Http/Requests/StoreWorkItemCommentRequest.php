<?php

namespace Modules\TaskOps\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWorkItemCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('comment', $this->route('workItem'));
    }

    public function rules(): array
    {
        return [
            'body' => 'nullable|string|max:10000',
            'attachments' => 'nullable|array|max:15',
            'attachments.*' => 'file|max:10240',
            'voice_recordings' => 'nullable|array|max:5',
            'voice_recordings.*' => 'file|max:10240',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $hasBody = filled($this->input('body'));
            $hasFiles = $this->hasAttachments() || $this->hasVoice();

            if (! $hasBody && ! $hasFiles) {
                $validator->errors()->add('body', 'Add a message, files, or a voice recording.');
            }
        });
    }

    protected function hasAttachments(): bool
    {
        foreach ($this->file('attachments', []) ?: [] as $file) {
            if ($file && $file->isValid()) {
                return true;
            }
        }

        return false;
    }

    protected function hasVoice(): bool
    {
        foreach ($this->file('voice_recordings', []) ?: [] as $file) {
            if ($file && $file->isValid()) {
                return true;
            }
        }

        return false;
    }
}
