<?php

namespace Modules\POA\Services;

use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POAAction;
use Modules\POA\Entities\POAAgent;
use Modules\POA\Entities\POABatch;
use Modules\POA\Entities\POABatchItem;
use Modules\POA\Entities\POACountryRoute;
use Modules\POA\Entities\POADocument;
use Modules\POA\Entities\POADraft;
use Modules\POA\Entities\POADurationType;
use Modules\POA\Entities\POALegalPower;
use Modules\POA\Entities\POASubjectMatter;
use Modules\POA\Entities\POATemplate;
use Modules\POA\Entities\POAType;

class POABatchService
{
    public function __construct(
        protected POALegalizedCountryProfile $legalizedProfiles,
        protected POADocumentService $documents
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): POABatch
    {
        $countryIds = array_values(array_unique(array_map('intval', $data['country_ids'] ?? [])));
        $countries = DB::table('countries')
            ->whereIn('id', $countryIds)
            ->whereNull('deleted_at')
            ->get(['id', 'country_name'])
            ->keyBy('id');

        return DB::transaction(function () use ($data, $countryIds, $countries) {
            $batch = POABatch::create([
                'reference' => POABatch::generateReference(),
                'applicant_name' => $data['applicant_name'],
                'applicant_name_ar' => $data['applicant_name_ar'] ?? null,
                'applicant_address' => $data['applicant_address'],
                'applicant_address_ar' => $data['applicant_address_ar'] ?? null,
                'representative_name' => $data['representative_name'] ?? null,
                'representative_title' => $data['representative_title'] ?? null,
                'source_module' => $data['source_module'] ?? null,
                'applicant_id' => $data['applicant_id'] ?? null,
                'client_id' => $data['client_id'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($countryIds as $countryId) {
                $country = $countries->get($countryId);
                if (! $country) {
                    continue;
                }

                $type = $this->typeForCountry($countryId);
                $item = $batch->items()->create([
                    'country_id' => $countryId,
                    'type_id' => $type->id,
                ]);

                $document = $this->documentForItem($batch, $item, $type, (string) $country->country_name);
                if ($document) {
                    $item->update(['document_id' => $document->id]);
                }
            }

            return $batch->load(['items.country', 'items.type', 'items.document']);
        });
    }

    public function typeForCountry(int $countryId): POAType
    {
        $routed = POACountryRoute::with('type')->where('country_id', $countryId)->first();
        if ($routed?->type) {
            return $routed->type;
        }

        if ($this->draftForCountry($countryId)) {
            return $this->typeByCode('draft');
        }

        if ($this->legalizedProfiles->resolve($countryId)) {
            return $this->typeByCode('legalized');
        }

        return $this->typeByCode('signed');
    }

    public function draftForCountry(int $countryId): ?POADraft
    {
        $specific = POADraft::query()
            ->where('is_active', true)
            ->whereHas('countries', fn ($query) => $query->where('countries.id', $countryId))
            ->latest('id')
            ->first();

        if ($specific) {
            return $specific;
        }

        return POADraft::query()
            ->where('is_active', true)
            ->whereDoesntHave('countries')
            ->latest('id')
            ->first();
    }

    public function ensureDocuments(POABatch $batch): POABatch
    {
        $batch->load(['items.type', 'items.country', 'items.document']);

        foreach ($batch->items as $item) {
            if ($item->document_id || ! $item->type) {
                continue;
            }

            $document = $this->documentForItem(
                $batch,
                $item,
                $item->type,
                (string) ($item->country->country_name ?? '')
            );
            if ($document) {
                $item->update(['document_id' => $document->id]);
                $item->setRelation('document', $document);
            }
        }

        return $batch->load(['items.country', 'items.type', 'items.document']);
    }

    protected function documentForItem(POABatch $batch, POABatchItem $item, POAType $type, string $countryName): ?POADocument
    {
        if ($type->code === 'draft' && $this->draftForCountry((int) $item->country_id)) {
            return $this->documentFromDraft($batch, $item, $type, $countryName);
        }

        return $this->documentFromComposer($batch, $type, (int) $item->country_id);
    }

    protected function documentFromComposer(POABatch $batch, POAType $type, int $countryId): ?POADocument
    {
        $duration = POADurationType::ordered()->get()->first(fn ($row) => ! $row->requires_years)
            ?? POADurationType::ordered()->first();
        if (! $duration) {
            return null;
        }

        $template = POATemplate::getDefaultForType($type->id, $countryId);
        $template?->load(['actions', 'subjectMatters']);

        $actionIds = $template?->actions->pluck('id')->map(fn ($id) => (int) $id)->all() ?? [];
        $subjectIds = $template?->subjectMatters->pluck('id')->map(fn ($id) => (int) $id)->all() ?? [];
        if ($actionIds === []) {
            $actionIds = POAAction::active()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }
        if ($subjectIds === []) {
            $subjectIds = POASubjectMatter::active()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $agentIds = [];
        if ($type->code === 'legalized') {
            $profile = $this->legalizedProfiles->resolve($countryId);
            $agentIds = $profile ? $this->legalizedProfiles->agentIds($profile) : [];
        }
        if ($agentIds === []) {
            $agentIds = POAAgent::withRequiredAgent([]);
        }

        return $this->documents->create([
            'type_id' => $type->id,
            'template_id' => $template?->id,
            'applicant_mode' => $batch->applicant_id ? 'existing' : 'new',
            'applicant_name' => $batch->applicant_name,
            'applicant_name_ar' => $batch->applicant_name_ar,
            'applicant_address' => $batch->applicant_address,
            'applicant_address_ar' => $batch->applicant_address_ar,
            'representative_name' => $batch->representative_name ?: $batch->applicant_name,
            'representative_title' => $batch->representative_title ?: 'Authorized representative',
            'source_module' => $batch->source_module,
            'applicant_id' => $batch->applicant_id,
            'client_id' => $batch->client_id,
            'created_by' => $batch->created_by,
            'agent_ids' => $agentIds,
            'action_ids' => $actionIds,
            'subject_ids' => $subjectIds,
            'legal_power_ids' => POALegalPower::active()->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'country_ids' => [$countryId],
            'primary_country_id' => $countryId,
            'duration_type_id' => $duration->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function wizardQuery(POABatch $batch, POABatchItem $item): array
    {
        $item->loadMissing('type');
        $query = [
            'type_id' => $item->type_id,
            'country_id' => $item->country_id,
            'batch_item' => $item->id,
            'applicant_id' => $batch->applicant_id,
            'applicant_name' => $batch->applicant_name,
            'applicant_address' => $batch->applicant_address,
            'source_module' => $batch->source_module,
            'client_id' => $batch->client_id,
        ];

        if ($item->type && $item->type->code === 'legalized') {
            $template = POATemplate::getDefaultForType((int) $item->type_id, (int) $item->country_id);
            if ($template) {
                $query['template_id'] = $template->id;
            }
        }

        return array_filter($query, fn ($value) => $value !== null && $value !== '');
    }

    protected function documentFromDraft(POABatch $batch, POABatchItem $item, POAType $type, string $countryName): ?POADocument
    {
        $draft = $this->draftForCountry((int) $item->country_id);
        if (! $draft) {
            return null;
        }

        $durationId = POADurationType::ordered()->value('id');
        if (! $durationId) {
            return null;
        }

        $vars = [
            '{{applicant_name}}' => e($batch->applicant_name),
            '{{applicant_name_ar}}' => e((string) $batch->applicant_name_ar),
            '{{applicant_address}}' => e($batch->applicant_address),
            '{{applicant_address_ar}}' => e((string) $batch->applicant_address_ar),
            '{{country}}' => e($countryName),
            '{{representative_name}}' => e((string) $batch->representative_name),
            '{{representative_title}}' => e((string) $batch->representative_title),
        ];

        $bodyEn = strtr((string) $draft->body_en, $vars);
        $bodyAr = strtr((string) $draft->body_ar, $vars);
        $html = '<article class="poa-sheet poa-sheet--single" data-poa-user-edited="1">'
            .'<div class="poa-sheet__body" dir="ltr" lang="en">'.$bodyEn.'</div>';
        if (trim(strip_tags($bodyAr)) !== '') {
            $html .= '<hr><div class="poa-sheet__body" dir="rtl" lang="ar">'.$bodyAr.'</div>';
        }
        $html .= '</article>';

        $document = POADocument::create([
            'reference' => POADocument::generateReference(),
            'type_id' => $type->id,
            'applicant_name' => $batch->applicant_name,
            'applicant_name_ar' => $batch->applicant_name_ar,
            'applicant_address' => $batch->applicant_address,
            'applicant_address_ar' => $batch->applicant_address_ar,
            'representative_name' => $batch->representative_name,
            'representative_title' => $batch->representative_title,
            'duration_type_id' => $durationId,
            'rendered_content_en' => trim(strip_tags($bodyEn)),
            'rendered_content_ar' => trim(strip_tags($bodyAr)),
            'rendered_payload' => [
                'header_en' => 'Draft POA',
                'header_ar' => 'مسودة توكيل',
                'layout' => 'single_column',
                'sections_en' => [$bodyEn],
                'sections_ar' => [$bodyAr],
                'draft_id' => $draft->id,
            ],
            'rendered_html_snapshot' => $html,
            'status' => 'generated',
            'source_module' => $batch->source_module,
            'applicant_id' => $batch->applicant_id,
            'client_id' => $batch->client_id,
            'created_by' => $batch->created_by,
        ]);

        $document->countries()->sync([(int) $item->country_id]);

        return $document;
    }

    protected function typeByCode(string $code): POAType
    {
        $type = POAType::where('code', $code)->first();
        if (! $type) {
            throw new \RuntimeException('POA type '.$code.' is not configured.');
        }

        return $type;
    }
}
