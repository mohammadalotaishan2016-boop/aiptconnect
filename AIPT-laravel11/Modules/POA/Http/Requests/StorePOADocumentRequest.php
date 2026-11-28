<?php

namespace Modules\POA\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\POA\Entities\POAAgent;
use Modules\POA\Entities\POADurationType;
use Modules\POA\Entities\POATemplate;
use Modules\POA\Entities\POAType;
use Modules\POA\Services\POAApplicantLookupService;
use Modules\POA\Services\POAApplicantResolver;
use Modules\POA\Services\POALegalizedCountryProfile;

class StorePOADocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (auth('client')->check() && $this->routeIs('client.poa.store')) {
            return true;
        }

        return auth()->check() && auth()->user()->can('poa-document-create');
    }

    protected function prepareForValidation(): void
    {
        $mode = $this->input('applicant_mode', $this->filled('applicant_id') ? 'existing' : 'new');
        $normalized = app(POAApplicantResolver::class)->normalizeFieldNames($this->all());

        $merge = [
            'template_id' => $this->filled('template_id') ? $this->input('template_id') : null,
            'client_id' => $this->filled('client_id') ? $this->input('client_id') : null,
            'applicant_mode' => $mode,
            // Keep applicant_id in "new" when the wizard just created the applicant via module API.
            'applicant_id' => $this->filled('applicant_id') ? $this->input('applicant_id') : null,
            'applicant_name' => $normalized['applicant_name'] ?? $this->input('applicant_name'),
            'applicant_address' => $normalized['applicant_address'] ?? $this->input('applicant_address'),
        ];

        // Form posts applicant_name_en / applicant_address_en in "new" mode.
        if ($mode === 'new') {
            $merge['applicant_name'] = $this->input('applicant_name_en') ?: ($merge['applicant_name'] ?? null);
            $merge['applicant_name_ar'] = $this->input('applicant_name_ar');
            $merge['applicant_address'] = $this->input('applicant_address_en') ?: ($merge['applicant_address'] ?? null);
            $merge['applicant_address_ar'] = $this->input('applicant_address_ar');
        }

        // Legalized: country + agents come from the selected country template (not wizard steps)
        if ($this->isLegalizedType()) {
            $defaults = $this->legalizedDefaultsFromTemplate();
            if (! empty($defaults['country_ids'])) {
                $merge['country_ids'] = $defaults['country_ids'];
            }
            if (! empty($defaults['agent_ids'])) {
                $merge['agent_ids'] = $defaults['agent_ids'];
            } elseif (! $this->filled('agent_ids')) {
                // Allow empty agent_ids when profile text is used; DocumentService will re-apply
                $merge['agent_ids'] = $defaults['agent_ids'] ?? [];
            }
        } else {
            $merge['agent_ids'] = POAAgent::withRequiredAgent((array) $this->input('agent_ids', []));
        }

        if ($mode === 'existing' && $this->filled('applicant_id') && $this->filled('source_module')) {
            $fields = app(POAApplicantLookupService::class)->documentFields(
                $this->input('source_module'),
                (int) $this->input('applicant_id')
            );
            if ($fields) {
                $fields['applicant_name'] = trim((string) (
                    $this->input('applicant_name_en_edit')
                    ?: $this->input('applicant_name_en')
                    ?: $this->input('applicant_name')
                    ?: $fields['applicant_name']
                ));
                $fields['applicant_address'] = trim((string) (
                    $this->input('applicant_address_en_edit')
                    ?: $this->input('applicant_address_en')
                    ?: $this->input('applicant_address')
                    ?: $fields['applicant_address']
                ));
                $fields['applicant_name_ar'] = null;
                $fields['applicant_address_ar'] = null;
                $merge = array_merge($merge, $fields);
            }
        }

        // In "new" mode, applicant_id may exist because the applicant was created via module API.
        if ($mode === 'new' && $this->filled('applicant_id') && $this->filled('source_module')) {
            $exists = app(POAApplicantLookupService::class)->exists(
                $this->input('source_module'),
                (int) $this->input('applicant_id')
            );
            if (! $exists) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'applicant_id' => ['The selected applicant does not exist in the selected source module.'],
                ]);
            }
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        $legalized = $this->isLegalizedType();

        $rules = [
            'type_id' => 'required|exists:poa_types,id',
            'template_id' => ($legalized ? 'required' : 'nullable').'|exists:poa_templates,id',
            'applicant_mode' => 'required|in:existing,new',
            'applicant_name' => 'required_if:applicant_mode,new|nullable|string|max:500',
            'applicant_name_ar' => 'nullable|string|max:500',
            'applicant_address' => 'required_if:applicant_mode,new|nullable|string|max:2000',
            'applicant_address_ar' => 'nullable|string|max:2000',
            'source_module' => 'required|in:trademarks,patent,litigation',
            'applicant_id' => [
                'nullable',
                'required_if:applicant_mode,existing',
                'integer',
                'min:1',
                function ($attribute, $value, $fail) {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $module = $this->input('source_module');
                    if ($module && ! app(POAApplicantLookupService::class)->exists($module, (int) $value)) {
                        $fail('The selected applicant is invalid for the chosen module.');
                    }
                },
            ],
            'agent_ids' => $legalized ? 'nullable|array' : 'required|array|min:1',
            'agent_ids.*' => 'integer|exists:poa_agents,id',
            'action_ids' => 'required|array|min:1',
            'action_ids.*' => 'exists:poa_actions,id',
            'subject_ids' => 'required|array|min:1',
            'subject_ids.*' => 'exists:poa_subject_matters,id',
            'legal_power_ids' => 'required|array|min:1',
            'legal_power_ids.*' => 'exists:poa_legal_powers,id',
            'country_ids' => 'required|array|min:1',
            'country_ids.*' => 'exists:countries,id',
            'duration_type_id' => 'required|exists:poa_duration_types,id',
            'duration_years' => 'nullable|integer|min:1|max:99',
            'representative_name' => 'required_if:applicant_mode,existing|nullable|string|max:255',
            'representative_title' => 'required_if:applicant_mode,existing|nullable|string|max:255',
            'client_id' => 'nullable|integer',
            'save_as_draft' => 'nullable|boolean',
            'batch_item' => 'nullable|integer|exists:poa_batch_items,id',
        ];

        $durationType = POADurationType::find($this->input('duration_type_id'));
        if ($durationType?->requires_years) {
            $rules['duration_years'] = 'required|integer|min:1|max:99';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'template_id.required' => 'Select a Legalized country template (Saudi Arabia, Bahrain, Kuwait, UAE, Qatar, Oman, or Egypt).',
            'country_ids.required' => 'Select a Legalized country template so the country can be set automatically.',
            'country_ids.min' => 'Select a Legalized country template so the country can be set automatically.',
            'representative_name.required_if' => 'Enter the legal representative name.',
            'representative_title.required_if' => 'Enter the legal representative position.',
        ];
    }

    protected function isLegalizedType(): bool
    {
        $typeId = $this->input('type_id');
        if (! $typeId) {
            return false;
        }

        return POAType::where('id', $typeId)->where('code', 'legalized')->exists();
    }

    /**
     * @return array{country_ids?: array<int, int>, agent_ids?: array<int, int>}
     */
    protected function legalizedDefaultsFromTemplate(): array
    {
        $templateId = $this->input('template_id');
        if (! $templateId) {
            return [];
        }

        $template = POATemplate::find($templateId);
        if (! $template || ! $template->country_id) {
            return [];
        }

        $countryId = (int) $template->country_id;
        $profiles = app(POALegalizedCountryProfile::class);
        $profile = $profiles->resolve($countryId);

        return [
            'country_ids' => [$countryId],
            'agent_ids' => $profile ? $profiles->agentIds($profile) : [],
        ];
    }
}
