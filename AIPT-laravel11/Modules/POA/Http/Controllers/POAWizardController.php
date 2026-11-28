<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POAAction;
use Modules\POA\Entities\POAAgent;
use Modules\POA\Entities\POADocument;
use Modules\POA\Entities\POADurationType;
use Modules\POA\Entities\POALegalPower;
use Modules\POA\Entities\POASubjectMatter;
use Modules\POA\Entities\POAType;
use Modules\POA\Http\Requests\StorePOADocumentRequest;
use Modules\POA\Services\POAApplicantLookupService;
use Modules\POA\Services\POAApplicantResolver;
use Modules\POA\Services\POADocumentComposer;
use Modules\POA\Services\POADocumentDisplayService;
use Modules\POA\Services\POADocumentService;

class POAWizardController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected POADocumentComposer $composer,
        protected POADocumentService $documentService,
        protected POAApplicantLookupService $applicantLookup,
        protected POAApplicantResolver $applicantResolver,
        protected POADocumentDisplayService $displayService
    ) {
        $this->middleware('auth');
        $this->middleware('permission:poa-document-create', ['only' => ['create', 'applicants', 'preview', 'store']]);
    }

    public function applicants(Request $request)
    {
        $request->validate([
            'module' => 'required|in:trademarks,patent,litigation',
            'search' => 'nullable|string|max:100',
            'id' => 'nullable|integer|min:1',
        ]);

        $module = $request->input('module');

        if ($request->filled('id')) {
            $applicant = $this->applicantLookup->find($module, (int) $request->input('id'));

            return response()->json([
                'success' => (bool) $applicant,
                'applicant' => $applicant,
            ]);
        }

        return response()->json([
            'success' => true,
            'results' => $this->applicantLookup->search($module, $request->input('search')),
        ]);
    }

    public function create(Request $request)
    {
        $this->authorize('create', POADocument::class);

        return view('poa::wizard.create', $this->wizardData($request));
    }

    public function preview(Request $request)
    {
        $this->authorize('create', POADocument::class);

        return response()->json($this->buildPreview($request));
    }

    public function buildPreview(Request $request): array
    {
        $data = $this->validatedPreviewData($request);
        $composed = $this->composer->compose($data);

        $sheet = $this->displayService->renderFromComposed($composed, null, null, POADocumentDisplayService::LANG_BOTH, POADocumentDisplayService::SIG_NORMAL, true);
        $notes = $this->displayService->notesPageHtml($data['country_ids'] ?? [], POADocumentDisplayService::LANG_BOTH, false);

        return [
            'success' => true,
            'html' => $sheet.$notes,
            'content_en' => $composed['content_en'],
            'content_ar' => $composed['content_ar'],
        ];
    }

    public function formData(Request $request): array
    {
        return $this->wizardData($request);
    }

    public function store(StorePOADocumentRequest $request)
    {
        $this->authorize('create', POADocument::class);

        $validated = $request->validated();
        $batchItemId = $validated['batch_item'] ?? null;
        unset($validated['batch_item']);

        $document = $this->documentService->create(
            $validated,
            (bool) $request->boolean('save_as_draft')
        );

        if ($batchItemId) {
            $item = \Modules\POA\Entities\POABatchItem::with('batch')->find($batchItemId);
            $user = $request->user();
            $owns = $item && $user && (
                (int) $item->batch->created_by === (int) $user->id
                || $user->can('poa-document-view-all')
                || $user->can('poa-document-list-all')
            );
            if ($owns) {
                $item->update([
                    'document_id' => $document->id,
                    'type_id' => $document->type_id,
                ]);

                return redirect()
                    ->route('poa.batches.show', $item->batch_id)
                    ->with('success', 'This country is ready to print.');
            }
        }

        return redirect()
            ->route('poa.documents.show', $document->reference)
            ->with('success', 'POA document created successfully.');
    }

    protected function wizardData(Request $request): array
    {
        $legalizedProfiles = app(\Modules\POA\Services\POALegalizedCountryProfile::class);
        $legalizedType = POAType::where('code', 'legalized')->first();

        $lockedAgentId = POAAgent::requiredId();

        return [
            'types' => POAType::active()->get(),
            'agents' => POAAgent::active()->get()
                ->sortBy(fn ($agent) => (int) $agent->id === (int) $lockedAgentId ? 0 : 1)
                ->values(),
            'lockedAgentId' => $lockedAgentId,
            'actions' => POAAction::with('subjectMatters')->active()->get(),
            'subjects' => POASubjectMatter::active()->get(),
            'legalPowers' => POALegalPower::active()->get(),
            'actionSubjectMap' => POAAction::with('subjectMatters:id')->get()->mapWithKeys(
                fn ($a) => [$a->id => $a->subjectMatters->pluck('id')->values()]
            ),
            'durations' => POADurationType::ordered()->get(),
            'countries' => DB::table('countries')->whereNull('deleted_at')->orderBy('country_name')->get(['id', 'country_name']),
            'applicantModules' => $this->applicantLookup->modules(),
            'legalizedTypeId' => $legalizedType?->id,
            'legalizedCountryAgents' => $legalizedProfiles->wizardDefaults(),
            'legalizedCountryProfiles' => $legalizedProfiles->wizardProfiles(),
            'prefill' => [
                'type_id' => $request->query('type_id'),
                'applicant_name' => $request->query('applicant_name'),
                'applicant_address' => $request->query('applicant_address'),
                'applicant_id' => $request->query('applicant_id'),
                'client_id' => $request->query('client_id'),
                'source_module' => $request->query('source_module'),
                'template_id' => $request->query('template_id'),
                'country_id' => $request->query('country_id'),
                'batch_item' => $request->query('batch_item'),
            ],
        ];
    }

    protected function validatedPreviewData(Request $request): array
    {
        $type = POAType::find($request->input('type_id'));
        $isLegalized = $type && $type->code === 'legalized';

        if ($isLegalized) {
            $template = $request->filled('template_id')
                ? \Modules\POA\Entities\POATemplate::find($request->input('template_id'))
                : null;
            if ($template?->country_id) {
                $countryId = (int) $template->country_id;
                $profiles = app(\Modules\POA\Services\POALegalizedCountryProfile::class);
                $profile = $profiles->resolve($countryId);
                $request->merge([
                    'country_ids' => [$countryId],
                    'agent_ids' => $profile ? $profiles->agentIds($profile) : ($request->input('agent_ids') ?? []),
                ]);
            }
        } else {
            $request->merge([
                'agent_ids' => POAAgent::withRequiredAgent((array) $request->input('agent_ids', [])),
            ]);
        }

        $request->merge($this->applicantResolver->normalizeFieldNames($request->all()));

        $mode = $request->input('applicant_mode', $request->filled('applicant_id') ? 'existing' : 'new');
        // Preview may clear id for "new"; store request keeps API-created ids.
        $applicantId = $mode === 'new' ? null : $request->input('applicant_id');

        if ($mode === 'new') {
            $request->merge([
                'applicant_name' => $request->input('applicant_name_en') ?: $request->input('applicant_name'),
                'applicant_name_ar' => $request->input('applicant_name_ar'),
                'applicant_address' => $request->input('applicant_address_en') ?: $request->input('applicant_address'),
                'applicant_address_ar' => $request->input('applicant_address_ar'),
            ]);
        }

        if ($mode === 'existing' && $applicantId && $request->filled('source_module')) {
            $fields = $this->applicantLookup->documentFields(
                $request->input('source_module'),
                (int) $applicantId
            );
            if ($fields) {
                $fields['applicant_name'] = trim((string) (
                    $request->input('applicant_name_en_edit')
                    ?: $request->input('applicant_name_en')
                    ?: $request->input('applicant_name')
                    ?: $fields['applicant_name']
                ));
                $fields['applicant_address'] = trim((string) (
                    $request->input('applicant_address_en_edit')
                    ?: $request->input('applicant_address_en')
                    ?: $request->input('applicant_address')
                    ?: $fields['applicant_address']
                ));
                $fields['applicant_name_ar'] = null;
                $fields['applicant_address_ar'] = null;
                $request->merge($fields);
            }
        }

        $request->validate([
            'type_id' => 'required|exists:poa_types,id',
            'template_id' => ($isLegalized ? 'required' : 'nullable').'|exists:poa_templates,id',
            'source_module' => 'required|in:trademarks,patent,litigation',
            'applicant_mode' => 'nullable|in:existing,new',
            'applicant_id' => 'nullable|integer|min:1',
            'applicant_name' => 'required_if:applicant_mode,new|nullable|string|max:500',
            'applicant_name_ar' => 'nullable|string|max:500',
            'applicant_address' => 'required_if:applicant_mode,new|nullable|string|max:2000',
            'applicant_address_ar' => 'nullable|string|max:2000',
            'agent_ids' => $isLegalized ? 'nullable|array' : 'required|array|min:1',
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
        ]);

        if ($mode === 'existing') {
            if (! $applicantId) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'applicant_id' => ['Select an applicant or switch to Add new.'],
                ]);
            }

            if (! $this->applicantLookup->exists($request->input('source_module'), (int) $applicantId)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'applicant_id' => ['The selected applicant is invalid for the chosen module.'],
                ]);
            }
        }

        $payload = $request->only([
            'type_id', 'template_id', 'source_module',
            'applicant_name', 'applicant_name_ar', 'applicant_address', 'applicant_address_ar',
            'representative_name', 'representative_title',
            'agent_ids', 'action_ids', 'subject_ids', 'legal_power_ids', 'country_ids',
            'duration_type_id', 'duration_years',
        ]) + [
            'applicant_id' => $applicantId,
            'primary_country_id' => $request->input('country_ids.0'),
        ];

        return $this->applicantResolver->resolve($this->applyLegalizedAgentDefaults($payload));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function applyLegalizedAgentDefaults(array $data): array
    {
        $type = POAType::find($data['type_id'] ?? null);
        if (! $type || $type->code !== 'legalized') {
            return $data;
        }

        $profiles = app(\Modules\POA\Services\POALegalizedCountryProfile::class);
        $countryId = $data['primary_country_id'] ?? ($data['country_ids'][0] ?? null);
        $profile = $profiles->resolve($countryId ? (int) $countryId : null);
        if ($profile) {
            $data['agent_ids'] = $profiles->agentIds($profile);
        }

        return $data;
    }
}
