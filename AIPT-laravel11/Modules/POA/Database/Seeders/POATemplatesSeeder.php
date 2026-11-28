<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POAAction;
use Modules\POA\Entities\POAClause;
use Modules\POA\Entities\POASubjectMatter;
use Modules\POA\Entities\POATemplate;
use Modules\POA\Entities\POAType;
use Modules\POA\Services\POACountryResolver;
use Modules\POA\Services\POALegalizedCountryProfile;

class POATemplatesSeeder extends Seeder
{
    public function run(): void
    {
        $signedType = POAType::where('code', 'signed')->first();
        $legalizedType = POAType::where('code', 'legalized')->first();
        $adminId = DB::table('users')->orderBy('id')->value('id') ?? 1;
        $resolver = app(POACountryResolver::class);

        if ($signedType) {
            $defaultCountryId = DB::table('countries')->whereNull('deleted_at')->orderBy('id')->value('id') ?? 1;
            $signed = POATemplate::updateOrCreate(
                ['template_name' => 'Standard Signed POA', 'type_id' => $signedType->id],
                [
                    'country_id' => $defaultCountryId,
                    'layout' => 'single_column',
                    'header_en' => 'Power of Attorney (POA)',
                    'header_ar' => null,
                    'template_content' => '',
                    'description' => 'Default signed POA template for all countries',
                    'is_active' => true,
                    'is_default' => true,
                    'requires_signature' => true,
                    'added_by' => $adminId,
                ]
            );
            $this->syncClauses($signed, $signedType->id, null);
            $this->syncScope($signed);
        }

        if (! $legalizedType) {
            return;
        }

        // Generic legalized fallback (null country) — bilingual table
        $generic = POATemplate::updateOrCreate(
            ['template_name' => 'Legalized POA', 'type_id' => $legalizedType->id, 'country_id' => null],
            [
                'layout' => 'bilingual_table',
                'header_en' => 'Power of Attorney (POA)',
                'header_ar' => 'وكالة',
                'template_content' => '',
                'description' => 'Default bilingual legalized POA (توكيل مصدق)',
                'is_active' => true,
                'is_default' => true,
                'requires_signature' => false,
                'added_by' => $adminId,
            ]
        );
        $this->syncClauses($generic, $legalizedType->id, null);
        $this->syncScope($generic);

        $profiles = app(POALegalizedCountryProfile::class)->definitions();
        foreach ($profiles as $iso => $definition) {
            $countryId = $resolver->findId($definition['match'] ?? [], $iso);
            if (! $countryId) {
                if ($this->command) {
                    $this->command->warn("POA Legalized template skipped for {$iso}: country not found (tried: ".implode(', ', $definition['match'] ?? []).')');
                }
                continue;
            }

            $name = ($definition['country_en'] ?? ($definition['match'][0] ?? $iso)) . ' Legalized POA';
            // Prefer human country name from DB
            $countryName = DB::table('countries')->where('id', $countryId)->value('country_name') ?: $iso;
            $name = $countryName . ' Legalized POA';

            $template = POATemplate::updateOrCreate(
                [
                    'template_name' => $name,
                    'type_id' => $legalizedType->id,
                    'country_id' => $countryId,
                ],
                [
                    'layout' => 'bilingual_table',
                    'header_en' => 'Power of Attorney (POA)',
                    'header_ar' => 'وكالة',
                    'template_content' => '',
                    'description' => 'Bilingual legalized POA for ' . $countryName,
                    'is_active' => true,
                    'is_default' => true,
                    'requires_signature' => false,
                    'added_by' => $adminId,
                ]
            );
            $this->syncClauses($template, $legalizedType->id, null);
            $this->syncScope($template);
        }

        // Keep legacy Saudi template name in sync if it exists
        $saudiId = $resolver->findId(['Saudi', 'Saudi Arabia', 'KSA'], 'SA');
        if ($saudiId) {
            POATemplate::where('template_name', 'Saudi Legalized POA')
                ->where('type_id', $legalizedType->id)
                ->update([
                    'header_ar' => 'وكالة',
                    'layout' => 'bilingual_table',
                    'is_active' => true,
                    'is_default' => true,
                ]);
        }
    }

    protected function syncScope(POATemplate $template): void
    {
        $template->actions()->sync(POAAction::where('is_active', true)->pluck('id'));
        $template->subjectMatters()->sync(POASubjectMatter::where('is_active', true)->pluck('id'));
    }

    protected function syncClauses(POATemplate $template, int $typeId, ?int $countryId): void
    {
        $query = POAClause::where('type_id', $typeId)->where('is_active', true);
        if ($countryId) {
            $clauses = (clone $query)->where('country_id', $countryId)->orderBy('sort_order')->get();
            if ($clauses->isEmpty()) {
                $clauses = $query->whereNull('country_id')->orderBy('sort_order')->get();
            }
        } else {
            $clauses = $query->whereNull('country_id')->orderBy('sort_order')->get();
        }

        $sync = [];
        foreach ($clauses as $clause) {
            $sync[$clause->id] = ['sort_order' => $clause->sort_order, 'is_required' => true];
        }
        $template->clauses()->sync($sync);
    }
}
