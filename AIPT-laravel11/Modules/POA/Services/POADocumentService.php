<?php

namespace Modules\POA\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\POA\Entities\POADocument;
use Modules\POA\Entities\POASignature;

class POADocumentService
{
    public function __construct(
        protected POADocumentComposer $composer,
        protected POALegalizedCountryProfile $legalizedProfiles,
        protected POAApplicantResolver $applicantResolver
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, bool $asDraft = false): POADocument
    {
        $data = $this->applicantResolver->resolve($data);
        $data = $this->applyLegalizedDefaults($data);
        $composed = $this->composer->compose($data);

        return DB::transaction(function () use ($data, $composed, $asDraft) {
            $document = POADocument::create([
                'reference' => POADocument::generateReference(),
                'type_id' => $data['type_id'],
                'template_id' => $composed['template_id'],
                'applicant_name' => $data['applicant_name'],
                'applicant_name_ar' => $data['applicant_name_ar'] ?? null,
                'applicant_address' => $data['applicant_address'],
                'applicant_address_ar' => $data['applicant_address_ar'] ?? null,
                'representative_name' => $data['representative_name'] ?? null,
                'representative_title' => $data['representative_title'] ?? null,
                'jointly_or_separately' => null,
                'duration_type_id' => $data['duration_type_id'],
                'duration_years' => $data['duration_years'] ?? null,
                'rendered_content_en' => $composed['content_en'],
                'rendered_content_ar' => $composed['content_ar'],
                'rendered_payload' => [
                    'header_en' => $composed['header_en'],
                    'header_ar' => $composed['header_ar'],
                    'layout' => $composed['layout'],
                    'sections_en' => $composed['sections_en'],
                    'sections_ar' => $composed['sections_ar'],
                ],
                'rendered_html_snapshot' => null,
                'status' => $asDraft ? 'draft' : 'generated',
                'source_module' => $data['source_module'] ?? null,
                'linkable_type' => $data['linkable_type'] ?? null,
                'linkable_id' => $data['linkable_id'] ?? null,
                'client_id' => $data['client_id'] ?? null,
                'applicant_id' => $data['applicant_id'] ?? null,
                'portal_client_id' => $data['portal_client_id'] ?? null,
                'created_by' => array_key_exists('created_by', $data) ? $data['created_by'] : auth()->id(),
            ]);

            $document->agents()->sync($data['agent_ids'] ?? []);
            $document->actions()->sync($data['action_ids'] ?? []);
            $document->subjectMatters()->sync($data['subject_ids'] ?? []);
            $document->legalPowers()->sync($data['legal_power_ids'] ?? []);
            $document->countries()->sync($data['country_ids'] ?? []);

            return $document->load(['type', 'agents', 'actions', 'subjectMatters', 'legalPowers', 'countries', 'durationType']);
        });
    }

    /**
     * Legacy rows have no rendered_payload. Compose once from stored fields
     * (lookup only if Arabic was never copied) and freeze the result.
     */
    public function ensureFrozen(POADocument $document): POADocument
    {
        $payload = $document->rendered_payload;
        if (is_array($payload) && ! empty($payload['sections_en'])) {
            return $document;
        }

        $document->loadMissing(['agents', 'actions', 'subjectMatters', 'legalPowers', 'countries', 'type']);

        $data = [
            'type_id' => $document->type_id,
            'template_id' => $document->template_id,
            'applicant_name' => $document->applicant_name,
            'applicant_name_ar' => $document->applicant_name_ar,
            'applicant_address' => $document->applicant_address,
            'applicant_address_ar' => $document->applicant_address_ar,
            'applicant_id' => $document->applicant_id,
            'source_module' => $document->source_module,
            'applicant_mode' => $document->applicant_id ? 'existing' : 'new',
            'agent_ids' => $document->agents->pluck('id')->all(),
            'action_ids' => $document->actions->pluck('id')->all(),
            'subject_ids' => $document->subjectMatters->pluck('id')->all(),
            'legal_power_ids' => $document->legalPowers->pluck('id')->all(),
            'country_ids' => $document->countries->pluck('id')->all(),
            'duration_type_id' => $document->duration_type_id,
            'duration_years' => $document->duration_years,
            'primary_country_id' => $document->countries->first()?->id,
        ];

        if ($document->applicant_id && $document->source_module && trim((string) $document->applicant_name_ar) === '') {
            $data = $this->applicantResolver->resolve($data);
        }

        $data = $this->applyLegalizedDefaults($data);
        $composed = $this->composer->compose($data);

        $document->update([
            'applicant_name' => $data['applicant_name'] ?? $document->applicant_name,
            'applicant_name_ar' => $data['applicant_name_ar'] ?? null,
            'applicant_address' => $data['applicant_address'] ?? $document->applicant_address,
            'applicant_address_ar' => $data['applicant_address_ar'] ?? null,
            'rendered_content_en' => $composed['content_en'],
            'rendered_content_ar' => $composed['content_ar'],
            'rendered_payload' => [
                'header_en' => $composed['header_en'],
                'header_ar' => $composed['header_ar'],
                'layout' => $composed['layout'],
                'sections_en' => $composed['sections_en'],
                'sections_ar' => $composed['sections_ar'],
            ],
        ]);

        return $document->refresh();
    }

    /**
     * For Legalized POA, force the country appointment agents from the GCC profile.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function applyLegalizedDefaults(array $data): array
    {
        $type = \Modules\POA\Entities\POAType::find($data['type_id'] ?? null);
        if (! $type || $type->code !== 'legalized') {
            return $data;
        }

        // Country from template when wizard did not post country_ids
        if (empty($data['country_ids']) && ! empty($data['template_id'])) {
            $template = \Modules\POA\Entities\POATemplate::find($data['template_id']);
            if ($template?->country_id) {
                $data['country_ids'] = [(int) $template->country_id];
                $data['primary_country_id'] = (int) $template->country_id;
            }
        }

        $countryId = $data['primary_country_id'] ?? ($data['country_ids'][0] ?? null);
        $profile = $this->legalizedProfiles->resolve($countryId ? (int) $countryId : null);
        if (! $profile) {
            return $data;
        }

        $agentIds = $this->legalizedProfiles->agentIds($profile);
        if ($agentIds !== []) {
            $data['agent_ids'] = $agentIds;
        }

        return $data;
    }

    public function sign(POADocument $document, array $signatureData): POASignature
    {
        $signature = POASignature::create([
            'poa_template_id' => $document->template_id,
            'poa_document_id' => $document->id,
            'document_reference' => $document->reference,
            'variables_data' => [],
            'signature_data' => $signatureData['signature_data'],
            'signer_name' => $signatureData['signer_name'],
            'signer_email' => $signatureData['signer_email'] ?? null,
            'signer_ip' => $signatureData['signer_ip'] ?? request()->ip(),
            'signer_user_agent' => $signatureData['signer_user_agent'] ?? request()->userAgent(),
            'signed_at' => now(),
            'signed_by' => array_key_exists('signed_by', $signatureData)
                ? $signatureData['signed_by']
                : auth()->id(),
            'signature_notes' => $signatureData['signature_notes'] ?? null,
            'verification_code' => strtoupper(Str::random(32)),
        ]);

        $document->update([
            'status' => 'signed',
            'signed_at' => now(),
        ]);

        return $signature;
    }
}
