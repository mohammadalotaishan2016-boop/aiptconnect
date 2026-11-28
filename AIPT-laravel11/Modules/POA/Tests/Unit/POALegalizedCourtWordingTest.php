<?php

namespace Modules\POA\Tests\Unit;

use Modules\POA\Database\Seeders\POAClausesSeeder;
use Modules\POA\Services\POADocumentDisplayService;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Court-facing Legalized POA wording must stay exact — never paraphrase.
 */
class POALegalizedCourtWordingTest extends TestCase
{
    public function test_legalized_clause_seed_matches_court_notices_and_powers(): void
    {
        $seeder = new POAClausesSeeder();
        $method = new ReflectionMethod(POAClausesSeeder::class, 'legalizedClauses');
        $method->setAccessible(true);
        /** @var array<int, array{clause_key: string, content_en: string, content_ar: string}> $clauses */
        $clauses = $method->invoke($seeder);
        $byKey = collect($clauses)->keyBy('clause_key');

        $this->assertSame(
            'واطلب بأن توجه جميع الإشعارات والطلبات والاتصالات والوثائق والشهادات المتعلقة بموضوع الوكالة إلى الوكيل المذكور على العنوان المشار اليه بعاليه :',
            $byKey['notices']['content_ar']
        );
        $this->assertSame(
            'and I request that all notices, requisitions, communications and the certificates relating thereto to be sent to the said Attorney In-Fact at his address as mentioned above:',
            $byKey['notices']['content_en']
        );

        $this->assertStringContainsString(
            'وتحقيقا لأغراض هذه الوكالة الشرعية، فإن الوكلاء المشار إليهم بعالية قد أصبحوا مخولين ومتمتعين بجميع الصلاحيات والحقوق الشرعية والقانونية للتصرف باسمنا وتمثيلنا أمام أي جهة حكومية أو إدارية في ({countries_list_repeat}) وذلك في حدود غرض هذه الوكالة المشار اليها بعالية.   ويشمل ذلك صلاحية:',
            $byKey['legal_powers']['content_ar']
        );
        $this->assertStringContainsString(
            'before any governmental or administrative authority in ({countries_list_repeat}), for the purpose of this POA. This shall include the power to:',
            $byKey['legal_powers']['content_en']
        );

        $this->assertSame(
            'هذه الوكالة الشرعية هي وكالة خاصة تتعلق بالغرض المشار إليه أنفا، ومع ذلك فإنه يجوز للوكلاء المذكورين أعلاه أن يوكلوا أويفوضوا أي من الصلاحيات المخولة لهم بموجب هذه الوكالة إلى أي طرف آخر يرونه مناسبا لتحقيق الهدف من هذه الوكالة.',
            $byKey['delegation']['content_ar']
        );
        $this->assertSame(
            'This is a special POA for the aforesaid purpose, nevertheless, the above-mentioned Attorneys in fact may delegate any of the vested powers pursuant to this POA to any third party that deem appropriate to fulfill the objective of this deed.',
            $byKey['delegation']['content_en']
        );

        $this->assertSame(
            'وأقر بموجب هذه الوكالة كل عمل قانوني يقوم به الوكلاء المعينين أو من ينوب عنهم في حدود هذه الوكالة .',
            $byKey['ratification']['content_ar']
        );
        $this->assertSame(
            'I, hereby undertake to ratify and confirm whatsoever the Attorneys In-Fact or their substitute(s) shall lawfully do by virtue of this POA.',
            $byKey['ratification']['content_en']
        );
    }

    public function test_display_preserves_court_bullet_punctuation(): void
    {
        $display = app(POADocumentDisplayService::class);

        $arSection = "وتحقيقا لأغراض هذه الوكالة الشرعية، فإن الوكلاء المشار إليهم بعالية قد أصبحوا مخولين ومتمتعين بجميع الصلاحيات والحقوق الشرعية والقانونية للتصرف باسمنا وتمثيلنا أمام أي جهة حكومية أو إدارية في (المملكة العربية السعودية) وذلك في حدود غرض هذه الوكالة المشار اليها بعالية.   ويشمل ذلك صلاحية:\n"
            ."• إستلام وتسجيل وتعديل وتعبئة وتوقيع أي ورقة أو نموذج أو مستند وتنفيذ جميع الإجراءات والمتطلبات المتعلقة بموضوع هذه الوكالة،\n"
            ."• الدفاع عن حقوقنا ضد الدعاوى والإعتراضات والإجراءات القانونية،\n"
            ."• إيداع الدعاوى والتظلمات والإعتراضات وشكاوي الغش التجاري والشكاوي،\n"
            .'• تمثيلنا في أي  نزاعات أو خلافات متعلقة بموضوع هذه الوكالة أمام المحكمة التجارية والمحكمة الإدارية وجميع الجهات القضائية والإدارية بكافة درجاتها.';

        $html = $display->formatSection($arSection, 'ar');

        $this->assertStringContainsString('وتحقيقا لأغراض هذه الوكالة الشرعية', $html);
        $this->assertStringContainsString('الوكالة،', $html);
        $this->assertStringContainsString('درجاتها.', $html);
        // Must not rewrite court commas into periods on non-final bullets
        $this->assertStringNotContainsString('الوكالة.</li>', $html);

        $enSection = "For the Purpose of this POA, the above Attorneys In-Fact shall be authorized and have the legal right and powers to act in our name and represent us before any governmental or administrative authority in (Saudi Arabia), for the purpose of this POA. This shall include the power to:\n"
            ."• Receive, register, amend, fill sign, any form or documents, to execute all procedures and requirements regarding this POA,\n"
            ."• Defend our rights against Claims, Oppositions and legal actions,\n"
            ."• File claims, Appeals, Opposition, Commercial Fraud Complaints, Complaints,\n"
            .'• Representing us in any disputes or conflicts before the Commercial Court and the Administrative Court and any judicial or administrative authorities in all their degrees.';

        $enHtml = $display->formatSection($enSection, 'en');
        $this->assertStringContainsString('governmental or administrative authority', $enHtml);
        $this->assertStringContainsString('regarding this POA,', $enHtml);
        $this->assertStringContainsString('degrees.</li>', $enHtml);
    }
}
