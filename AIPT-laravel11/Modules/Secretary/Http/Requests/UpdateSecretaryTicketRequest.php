<?php

namespace Modules\Secretary\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Secretary\Http\Requests\Concerns\MergesFullSecretaryDataPreparationForValidated;

class UpdateSecretaryTicketRequest extends FormRequest
{
    use MergesFullSecretaryDataPreparationForValidated;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareRichTextFields();
        $this->lockSuggestedSolutionText();

        if (! $this->has('secretary_data_preparation_payload')) {
            return;
        }
        $raw = $this->input('secretary_data_preparation_payload');
        // Empty payload = do not merge: avoids wiping saved JSON on every update when the hidden
        // field is missing or JS did not run before submit (multipart + large forms).
        if ($raw === null || $raw === '') {
            return;
        }
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded) && array_key_exists('team', $decoded) && $decoded['team'] === '') {
            $decoded['team'] = null;
        }
        $this->merge(['secretary_data_preparation' => is_array($decoded) ? $decoded : null]);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'is_private' => 'nullable|boolean',
            'description' => 'required|string|max:200000',
            'suggested_solutions' => 'nullable|array|max:30',
            'suggested_solutions.*.text' => 'required|string|max:1000',
            'suggested_solutions.*.checked' => 'boolean',
            'suggested_solution_checks' => 'nullable|array',
            'suggested_solution_checks.*' => 'integer|min:0',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'status' => 'required|in:open,in_progress,pending,resolved,closed,cancelled',
            'category_id' => 'nullable|exists:categories,id',
            'assigned_to' => 'nullable|exists:users,id',
            'department_id' => 'nullable|exists:departments,id',
            'access_user_ids' => 'nullable|array',
            'access_user_ids.*' => 'integer|exists:users,id',
            'related_trademark_id' => 'nullable|exists:trade_mark_tickets,id',
            'related_litigation_id' => 'nullable|exists:li_cases,id',
            'related_patent_id' => 'nullable|exists:pt_patent_tkts,id',
            'related_patent_country_detail_id' => 'nullable|exists:pt_country_details_tkts,id',
            'due_date' => 'nullable|date',
            'resolution_notes' => 'nullable|string|max:5000',
            'atty_instructions' => 'nullable|string|max:5000',
            'estimated_hours' => 'nullable|integer|min:0',
            'actual_hours' => 'nullable|integer|min:0',
            'estimated_cost' => 'nullable|numeric|min:0',
            'actual_cost' => 'nullable|numeric|min:0',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:20480|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif,mp3,m4a,wav,aac,ogg,opus,webm,flac',
            'secretary_data_preparation' => 'nullable|array',
            'secretary_data_preparation.team' => 'nullable|in:clients,agents,general',
        ];
    }

    /**
     * Edit and show pages cannot change solution wording. Only the checkbox state is applied
     * onto the text already stored on the ticket.
     */
    protected function lockSuggestedSolutionText(): void
    {
        if (! $this->exists('suggested_solutions_present')) {
            $this->request->remove('suggested_solutions');

            return;
        }

        $ticket = $this->route('ticket');
        $checks = $this->input('suggested_solution_checks', []);
        if (! is_array($checks)) {
            $checks = [];
        }

        $items = $ticket instanceof \Modules\Secretary\Entities\SecretaryTicket
            ? $ticket->withSuggestedSolutionChecks($checks)
            : [];

        $this->merge([
            'suggested_solutions' => $items,
        ]);
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages()
    {
        return [
            'title.required' => 'The title field is required.',
            'title.max' => 'The title may not be greater than 255 characters.',
            'description.required' => 'The description field is required.',
            'description.max' => 'The description is too long.',
            'priority.required' => 'The priority field is required.',
            'priority.in' => 'The selected priority is invalid.',
            'status.required' => 'The status field is required.',
            'status.in' => 'The selected status is invalid.',
            'category_id.exists' => 'The selected category is invalid.',
            'assigned_to.exists' => 'The selected user does not exist.',
            'department_id.exists' => 'The selected department does not exist.',
            'related_trademark_id.exists' => 'The selected trademark does not exist.',
            'related_litigation_id.exists' => 'The selected litigation case does not exist.',
            'related_patent_id.exists' => 'The selected patent does not exist.',
            'related_patent_country_detail_id.exists' => 'The selected patent country detail does not exist.',
            'due_date.date' => 'The due date must be a valid date.',
            'resolution_notes.max' => 'The resolution notes may not be greater than 5000 characters.',
            'atty_instructions.max' => 'Atty\'s instructions may not be greater than 5000 characters.',
            'estimated_hours.integer' => 'The estimated hours must be an integer.',
            'estimated_hours.min' => 'The estimated hours must be at least 0.',
            'actual_hours.integer' => 'The actual hours must be an integer.',
            'actual_hours.min' => 'The actual hours must be at least 0.',
            'estimated_cost.numeric' => 'The estimated cost must be a number.',
            'estimated_cost.min' => 'The estimated cost must be at least 0.',
            'actual_cost.numeric' => 'The actual cost must be a number.',
            'actual_cost.min' => 'The actual cost must be at least 0.',
            'attachments.array' => 'The attachments must be an array.',
            'attachments.*.file' => 'Each attachment must be a file.',
            'attachments.*.max' => 'Each attachment may not be greater than 20MB.',
            'attachments.*.mimes' => 'Each attachment must be a document, image, or audio file (including voice recordings: MP3, M4A, WAV, etc.).'
        ];
    }
}














