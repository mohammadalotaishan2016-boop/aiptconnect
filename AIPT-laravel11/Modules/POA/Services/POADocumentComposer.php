<?php

namespace Modules\POA\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POAAction;
use Modules\POA\Entities\POAAgent;
use Modules\POA\Entities\POAClause;
use Modules\POA\Entities\POADurationType;
use Modules\POA\Entities\POALegalPower;
use Modules\POA\Entities\POASubjectMatter;
use Modules\POA\Entities\POATemplate;
use Modules\POA\Entities\POAType;

class POADocumentComposer
{
    public function __construct(
        protected POAListFormatter $listFormatter,
        protected POAAgentFormatter $agentFormatter,
        protected POALegalizedCountryProfile $legalizedProfiles,
        protected POAEnglishArabicTransliterator $transliterator
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{content_en: string, content_ar: string|null, html: string}
     */
    public function compose(array $data): array
    {
        $type = POAType::findOrFail($data['type_id']);
        $countryId = $data['primary_country_id'] ?? ($data['country_ids'][0] ?? null);
        $isLegalized = $type->code === 'legalized';
        $legalizedProfile = $isLegalized ? $this->legalizedProfiles->resolve($countryId ? (int) $countryId : null) : null;

        $template = isset($data['template_id'])
            ? POATemplate::with('clauses')->find($data['template_id'])
            : POATemplate::getDefaultForType($type->id, $countryId);

        $clauses = $this->resolveClauses($type, $countryId, $template);

        $agentIds = $data['agent_ids'] ?? [];
        if ($legalizedProfile && empty($agentIds)) {
            $agentIds = $this->legalizedProfiles->agentIds($legalizedProfile);
        }

        $agents = POAAgent::whereIn('id', $agentIds)->orderBy('sort_order')->get();
        if ($legalizedProfile && ! empty($legalizedProfile['agent_codes'])) {
            // Preserve country profile order
            $byCode = $agents->keyBy('code');
            $ordered = collect();
            foreach ($legalizedProfile['agent_codes'] as $code) {
                if (isset($byCode[$code])) {
                    $ordered->push($byCode[$code]);
                }
            }
            if ($ordered->isNotEmpty()) {
                $agents = $ordered;
            }
        }

        $actions = POAAction::whereIn('id', $data['action_ids'] ?? [])->orderBy('sort_order')->get();
        $subjects = POASubjectMatter::whereIn('id', $data['subject_ids'] ?? [])->orderBy('sort_order')->get();
        $legalPowers = $this->resolveLegalPowers($data['legal_power_ids'] ?? null);
        $duration = POADurationType::findOrFail($data['duration_type_id']);

        $countryNamesEn = $this->countryNames($data['country_ids'] ?? [], 'en', $legalizedProfile);
        $countryNamesAr = $this->countryNames($data['country_ids'] ?? [], 'ar', $legalizedProfile);

        $replacementsEn = $this->buildReplacements(
            $data, $agents, $actions, $subjects, $legalPowers, $duration, $countryNamesEn, 'en', $isLegalized, $legalizedProfile
        );
        $replacementsAr = $this->buildReplacements(
            $data, $agents, $actions, $subjects, $legalPowers, $duration, $countryNamesAr ?: $countryNamesEn, 'ar', $isLegalized, $legalizedProfile
        );

        $sectionsEn = [];
        $sectionsAr = [];

        foreach ($clauses as $clause) {
            // Title is rendered in the document header — skip duplicate title clause body
            if ($clause->clause_key === 'title') {
                continue;
            }

            $sectionsEn[] = $this->replacePlaceholders($clause->content_en, $replacementsEn);
            if ($clause->content_ar) {
                $sectionsAr[] = $this->replacePlaceholders($clause->content_ar, $replacementsAr);
            }
        }

        $contentEn = implode("\n\n", array_filter($sectionsEn));
        $contentAr = count($sectionsAr) ? implode("\n\n", array_filter($sectionsAr)) : null;

        $layout = $template?->layout ?? ($isLegalized ? 'bilingual_table' : 'single_column');
        $headerEn = $template?->header_en ?? 'Power of Attorney (POA)';
        $headerAr = $template?->header_ar ?? ($isLegalized ? 'وكالة' : 'توكيل (POA)');

        $html = view('poa::pdf.partials.document-body', [
            'layout' => $layout,
            'headerEn' => $headerEn,
            'headerAr' => $headerAr,
            'sectionsEn' => $sectionsEn,
            'sectionsAr' => $sectionsAr,
            'type' => $type,
        ])->render();

        return [
            'content_en' => $contentEn,
            'content_ar' => $contentAr,
            'html' => $html,
            'template_id' => $template?->id,
            'sections_en' => $sectionsEn,
            'sections_ar' => $sectionsAr,
            'header_en' => $headerEn,
            'header_ar' => $headerAr,
            'layout' => $layout,
            'country_names_en' => $countryNamesEn,
            'country_names_ar' => $countryNamesAr,
            'representative_name' => trim((string) ($data['representative_name'] ?? '')),
            'representative_title' => trim((string) ($data['representative_title'] ?? '')),
        ];
    }

    protected function resolveClauses(POAType $type, ?int $countryId, ?POATemplate $template): Collection
    {
        if ($template && $template->clauses->isNotEmpty()) {
            return $template->clauses;
        }

        $query = POAClause::active()->where(function ($q) use ($type) {
            $q->whereNull('type_id')->orWhere('type_id', $type->id);
        });

        if ($countryId && $type->code === 'legalized') {
            $countryClauses = (clone $query)->where('country_id', $countryId)->orderBy('sort_order')->get();
            if ($countryClauses->isNotEmpty()) {
                return $countryClauses;
            }
        }

        return $query->whereNull('country_id')->orderBy('sort_order')->get();
    }

    /**
     * @param  array<int>  $countryIds
     * @param  array<string, mixed>|null  $legalizedProfile
     * @return array<int, string>
     */
    protected function countryNames(array $countryIds, string $locale, ?array $legalizedProfile): array
    {
        if (empty($countryIds)) {
            return [];
        }

        // Prefer profile Arabic label when a single known legalized country is selected
        if ($locale === 'ar' && $legalizedProfile && count($countryIds) === 1) {
            return [$legalizedProfile['country_ar']];
        }

        if ($locale === 'ar' && count($countryIds) > 1) {
            $names = [];
            foreach ($countryIds as $id) {
                $profile = $this->legalizedProfiles->resolve((int) $id);
                $names[] = $profile['country_ar']
                    ?? DB::table('countries')->where('id', $id)->value('country_name');
            }

            return array_values(array_filter($names));
        }

        return DB::table('countries')
            ->whereIn('id', $countryIds)
            ->orderBy('country_name')
            ->pluck('country_name')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<int>|null  $ids
     */
    protected function resolveLegalPowers(?array $ids): Collection
    {
        if ($ids === null || $ids === []) {
            return POALegalPower::active()->get();
        }

        return POALegalPower::whereIn('id', $ids)->orderBy('sort_order')->get();
    }

    /**
     * @param  array<string, mixed>|null  $legalizedProfile
     */
    protected function buildReplacements(
        array $data,
        Collection $agents,
        Collection $actions,
        Collection $subjects,
        Collection $legalPowers,
        POADurationType $duration,
        array $countryNames,
        string $locale,
        bool $isLegalized,
        ?array $legalizedProfile
    ): array {
        $isAr = $locale === 'ar';
        $countriesList = $isAr
            ? $this->listFormatter->formatAr($countryNames)
            : $this->listFormatter->formatEn($countryNames);

        $actionLabels = $actions->pluck($isAr ? 'label_ar' : 'label_en')
            ->map(fn ($l, $i) => $l ?: $actions[$i]->label_en)->all();
        $subjectLabels = $subjects->pluck($isAr ? 'label_ar' : 'label_en')
            ->map(fn ($l, $i) => $l ?: $subjects[$i]->label_en)->all();

        $powerLabels = $legalPowers->map(function (POALegalPower $power) use ($isAr) {
            $label = $isAr ? ($power->label_ar ?: $power->label_en) : $power->label_en;

            return trim((string) $label);
        })->all();

        // Actions + subjects always use Signed-style prose (Oxford comma / و)
        $actionsList = $isAr
            ? $this->listFormatter->formatAr($actionLabels)
            : $this->listFormatter->formatEn($actionLabels);
        $subjectsList = $isAr
            ? $this->listFormatter->formatAr($subjectLabels)
            : $this->listFormatter->formatEn($subjectLabels);

        // Legalized: court bullet punctuation (، / , … final .)
        // Signed/Draft: plain lines ending with period
        if ($isLegalized) {
            $legalPowersList = $this->listFormatter->formatCourtPowerBullets($powerLabels, $locale);
        } else {
            $legalPowersList = $powerLabels
                ? implode("\n", array_map(function (string $line) {
                    $line = rtrim($line, '.');

                    return $line !== '' ? $line.'.' : '';
                }, $powerLabels))
                : '';
        }

        $durationText = $isAr ? $duration->text_ar : $duration->text_en;
        if ($duration->requires_years && ! empty($data['duration_years'])) {
            $durationText = str_replace('__________', (string) $data['duration_years'], $durationText);
            $durationText = str_replace('{years}', (string) $data['duration_years'], $durationText);
        }

        $jointlyText = '';
        if ($agents->count() > 1 || ($legalizedProfile && count($legalizedProfile['lines_en'] ?? []) > 1)) {
            $jointlyText = $isAr
                ? 'مجتمعين او منفردين '
                : 'Jointly or separately, ';
        }

        if ($legalizedProfile) {
            $agentsBlock = $this->legalizedProfiles->formatAgentsBlock($legalizedProfile, $locale);
        } else {
            $agentsBlock = $isAr
                ? $this->agentFormatter->formatAr($agents)
                : $this->agentFormatter->formatEn($agents);
        }
        $applicantName = $data['applicant_name'] ?? $data['applicant_name_en'] ?? '';
        $applicantAddress = $data['applicant_address'] ?? $data['applicant_address_en'] ?? '';
        $representative = trim((string) ($data['representative_name'] ?? ''));
        $representativeTitle = trim((string) ($data['representative_title'] ?? ''));

        if ($isAr) {
            // Spell the same English words. A stored Arabic value that is not those words is not used.
            $applicantName = $this->transliterator->transliterate($applicantName);
            $applicantAddress = $this->transliterator->transliterate($applicantAddress);
            $representative = $this->transliterator->transliterate($representative);
            $representativeTitle = $this->transliterator->transliterate($representativeTitle);
        }

        return [
            '{applicant_name}' => $applicantName,
            '{applicant_address}' => $applicantAddress,
            '{agents_block}' => $agentsBlock,
            '{jointly_or_separately}' => $jointlyText,
            '{actions_list}' => $actionsList,
            '{subject_matters_list}' => $subjectsList,
            '{legal_powers_list}' => $legalPowersList,
            '{countries_list}' => $countriesList,
            '{countries_list_repeat}' => $countriesList,
            '{duration_text}' => $durationText ?: '',
            '{signature_block}' => $isAr
                ? "الاسم: {$representative}\n\nالمنصب: {$representativeTitle}\n\nالتوقيع:\n\nالتاريخ:"
                : "NAME: {$representative}\n\nPOSITION: {$representativeTitle}\n\nSIGNATURE:\n\nDATE:",
        ];
    }

    protected function replacePlaceholders(string $content, array $replacements): string
    {
        $result = str_replace(array_keys($replacements), array_values($replacements), $content);

        // Capitalize EN scope opener when jointly prefix is absent (single-agent docs)
        if (empty($replacements['{jointly_or_separately}']) && str_starts_with(ltrim($result), 'to act as our agents')) {
            $trimmed = ltrim($result);
            $result = 'T' . substr($trimmed, 1);
        }

        return trim($result);
    }
}
