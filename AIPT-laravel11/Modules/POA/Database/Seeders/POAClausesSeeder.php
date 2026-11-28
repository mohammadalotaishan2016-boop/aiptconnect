<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POAClause;
use Modules\POA\Entities\POAType;

class POAClausesSeeder extends Seeder
{
    public function run(): void
    {
        $signedType = POAType::where('code', 'signed')->first();
        $legalizedType = POAType::where('code', 'legalized')->first();
        $draftType = POAType::where('code', 'draft')->first();

        $signedClauses = $this->signedClauses();
        foreach ($signedClauses as $i => $clause) {
            POAClause::updateOrCreate(
                ['clause_key' => $clause['clause_key'], 'type_id' => $signedType?->id, 'country_id' => null],
                $clause + ['type_id' => $signedType?->id, 'country_id' => null, 'sort_order' => $i + 1, 'is_active' => true]
            );
        }

        if ($draftType) {
            foreach ($signedClauses as $i => $clause) {
                POAClause::updateOrCreate(
                    ['clause_key' => $clause['clause_key'], 'type_id' => $draftType->id, 'country_id' => null],
                    $clause + ['type_id' => $draftType->id, 'country_id' => null, 'sort_order' => $i + 1, 'is_active' => true]
                );
            }
        }

        $legalizedClauses = $this->legalizedClauses();

        // Shared legalized clauses (used for all GCC / Egypt countries)
        foreach ($legalizedClauses as $i => $clause) {
            POAClause::updateOrCreate(
                [
                    'clause_key' => $clause['clause_key'],
                    'type_id' => $legalizedType?->id,
                    'country_id' => null,
                ],
                $clause + [
                    'type_id' => $legalizedType?->id,
                    'country_id' => null,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ]
            );
        }

        // Keep Saudi-country rows in sync for older Saudi templates that still point at them
        $saudiId = DB::table('countries')->where('country_name', 'like', '%Saudi%')->value('id');
        if ($saudiId && $legalizedType) {
            foreach ($legalizedClauses as $i => $clause) {
                POAClause::updateOrCreate(
                    [
                        'clause_key' => $clause['clause_key'],
                        'type_id' => $legalizedType->id,
                        'country_id' => $saudiId,
                    ],
                    $clause + [
                        'type_id' => $legalizedType->id,
                        'country_id' => $saudiId,
                        'sort_order' => $i + 1,
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    protected function signedClauses(): array
    {
        return [
            [
                'clause_key' => 'title',
                'content_en' => 'Power of Attorney (POA)',
                'content_ar' => 'توكيل (POA)',
            ],
            [
                'clause_key' => 'applicant',
                'content_en' => "I/We:\n{applicant_name}\n\nOf:\n{applicant_address}",
                'content_ar' => "أنا/نحن:\n{applicant_name}\n\nمن:\n{applicant_address}",
            ],
            [
                'clause_key' => 'agents',
                'content_en' => "Have appointed:\n\n{agents_block}",
                'content_ar' => "قد عيننا:\n\n{agents_block}",
            ],
            [
                'clause_key' => 'scope',
                'content_en' => '{jointly_or_separately}To act as our agents in-fact for the {actions_list} of our: {subject_matters_list} all belonging to us in {countries_list}.',
                'content_ar' => '{jointly_or_separately}للعمل كوكلاء بالنيابة عنا في {actions_list} الخاصة بـ: {subject_matters_list} المملوكة لنا في {countries_list}.',
            ],
            [
                'clause_key' => 'notices',
                'content_en' => 'And I request that all notices, requisitions, communications and the certificates relating thereto to be sent to the said Attorney In-Fact at his address as mentioned above.',
                'content_ar' => 'وأطلب أن ترسل جميع الإشعارات والمتطلبات والمراسلات والشهادات المتعلقة بذلك إلى الوكيل بالنيابة المذكور على عنوانه أعلاه.',
            ],
            [
                'clause_key' => 'legal_powers',
                'content_en' => "For the Purpose of this POA, the above Attorneys In-Fact shall be authorized and have the legal right and powers to act in our name and represent us before any competent authority in {countries_list_repeat} for the purpose of this POA. This shall include the power to:\n{legal_powers_list}",
                'content_ar' => "لغرض هذا التوكيل، يُفوض الوكلاء بالنيابة المذكورون أعلاه ويكون لهم الحق القانوني والسلطة للتصرف باسمنا وتمثيلنا أمام أي جهة مختصة في {countries_list_repeat} لغرض هذا التوكيل. ويشمل ذلك السلطة في:\n{legal_powers_list}",
            ],
            [
                'clause_key' => 'delegation',
                'content_en' => 'This is a special POA for the aforesaid purpose, nevertheless, the above-mentioned attorney in-fact may delegate any of the vested powers pursuant to this POA to any third party that deem appropriate to fulfill the objective of this deed.',
                'content_ar' => 'هذا توكيل خاص للغرض المذكور أعلاه، ومع ذلك يجوز للوكيل بالنيابة المذكور أعلاه تفويض أي من الصلاحيات الممنوحة بموجب هذا التوكيل لأي طرف ثالث يراه مناسباً لتحقيق هدف هذا التوكيل.',
            ],
            [
                'clause_key' => 'ratification',
                'content_en' => 'I, hereby undertake to ratify and confirm whatsoever the Attorney In-Fact or his substitute(s) shall lawfully do by virtue of this POA.',
                'content_ar' => 'أتعهد بموجب هذا بإقرار وتأكيد كل ما يقوم به الوكيل بالنيابة أو من ينوب عنه بشكل قانوني بموجب هذا التوكيل.',
            ],
            [
                'clause_key' => 'duration',
                'content_en' => '{duration_text}',
                'content_ar' => '{duration_text}',
            ],
            [
                'clause_key' => 'signature',
                'content_en' => '{signature_block}',
                'content_ar' => '{signature_block}',
            ],
        ];
    }

    /**
     * Legalized / توكيل مصدق — bilingual GCC wording.
     * Country name and agents block are dynamic placeholders.
     */
    protected function legalizedClauses(): array
    {
        return [
            [
                'clause_key' => 'title',
                'content_en' => 'Power of Attorney (POA)',
                'content_ar' => 'وكالة',
            ],
            [
                'clause_key' => 'applicant',
                'content_en' => "I/We:\n{applicant_name}\n\nOf:\n{applicant_address}",
                'content_ar' => "أنا/نحن:\n{applicant_name}\n\nمن:\n{applicant_address}",
            ],
            [
                'clause_key' => 'agents',
                'content_en' => "Have appointed:\n{agents_block}",
                'content_ar' => "قد عينا:\n{agents_block}",
            ],
            [
                'clause_key' => 'scope',
                // Same inline action/subject style as Signed POA (Oxford comma prose, not bullets)
                'content_en' => '{jointly_or_separately}to act as our agents in-fact for the {actions_list} of our: {subject_matters_list} all belonging to us in ({countries_list}).',
                'content_ar' => '{jointly_or_separately}وكلاء ينوبون عنا فيما يتعلق بـ {actions_list} الخاصة بـ: {subject_matters_list} الخاصة بنا في ({countries_list}).',
            ],
            [
                'clause_key' => 'notices',
                'content_en' => 'and I request that all notices, requisitions, communications and the certificates relating thereto to be sent to the said Attorney In-Fact at his address as mentioned above:',
                'content_ar' => 'واطلب بأن توجه جميع الإشعارات والطلبات والاتصالات والوثائق والشهادات المتعلقة بموضوع الوكالة إلى الوكيل المذكور على العنوان المشار اليه بعاليه :',
            ],
            [
                // Court / GCC Legalized wording — do not paraphrase (notices → powers).
                'clause_key' => 'legal_powers',
                'content_en' => "For the Purpose of this POA, the above Attorneys In-Fact shall be authorized and have the legal right and powers to act in our name and represent us before any governmental or administrative authority in ({countries_list_repeat}), for the purpose of this POA. This shall include the power to:\n{legal_powers_list}",
                'content_ar' => "وتحقيقا لأغراض هذه الوكالة الشرعية، فإن الوكلاء المشار إليهم بعالية قد أصبحوا مخولين ومتمتعين بجميع الصلاحيات والحقوق الشرعية والقانونية للتصرف باسمنا وتمثيلنا أمام أي جهة حكومية أو إدارية في ({countries_list_repeat}) وذلك في حدود غرض هذه الوكالة المشار اليها بعالية.   ويشمل ذلك صلاحية:\n{legal_powers_list}",
            ],
            [
                'clause_key' => 'delegation',
                'content_en' => 'This is a special POA for the aforesaid purpose, nevertheless, the above-mentioned Attorneys in fact may delegate any of the vested powers pursuant to this POA to any third party that deem appropriate to fulfill the objective of this deed.',
                'content_ar' => 'هذه الوكالة الشرعية هي وكالة خاصة تتعلق بالغرض المشار إليه أنفا، ومع ذلك فإنه يجوز للوكلاء المذكورين أعلاه أن يوكلوا أويفوضوا أي من الصلاحيات المخولة لهم بموجب هذه الوكالة إلى أي طرف آخر يرونه مناسبا لتحقيق الهدف من هذه الوكالة.',
            ],
            [
                'clause_key' => 'ratification',
                'content_en' => 'I, hereby undertake to ratify and confirm whatsoever the Attorneys In-Fact or their substitute(s) shall lawfully do by virtue of this POA.',
                'content_ar' => 'وأقر بموجب هذه الوكالة كل عمل قانوني يقوم به الوكلاء المعينين أو من ينوب عنهم في حدود هذه الوكالة .',
            ],
            [
                'clause_key' => 'duration',
                'content_en' => '{duration_text}',
                'content_ar' => '{duration_text}',
            ],
            [
                'clause_key' => 'signature',
                'content_en' => '{signature_block}',
                'content_ar' => '{signature_block}',
            ],
        ];
    }
}
