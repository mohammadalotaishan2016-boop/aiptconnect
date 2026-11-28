<?php

namespace Modules\POA\Tests\Unit;

use Modules\POA\Services\POAListFormatter;
use Tests\TestCase;

class POAListFormatterTest extends TestCase
{
    public function test_formats_english_list_with_oxford_comma(): void
    {
        $formatter = new POAListFormatter();

        $this->assertSame('Registration', $formatter->formatEn(['Registration']));
        $this->assertSame('Registration and Renewal', $formatter->formatEn(['Registration', 'Renewal']));
        $this->assertSame('Registration, Renewal and Protection', $formatter->formatEn([
            'Registration', 'Renewal', 'Protection',
        ]));
    }

    public function test_formats_arabic_list(): void
    {
        $formatter = new POAListFormatter();

        $this->assertSame('التسجيل والتجديد', $formatter->formatAr(['التسجيل', 'التجديد']));
    }

    public function test_formats_bullet_list(): void
    {
        $formatter = new POAListFormatter();

        $this->assertSame("• Registration,\n• Renewal", $formatter->formatBullets([
            'Registration', 'Renewal',
        ]));
    }

    public function test_formats_court_power_bullets_en_and_ar(): void
    {
        $formatter = new POAListFormatter();

        $en = $formatter->formatCourtPowerBullets([
            'Receive, register, amend, fill sign, any form or documents, to execute all procedures and requirements regarding this POA',
            'Defend our rights against Claims, Oppositions and legal actions',
            'File claims, Appeals, Opposition, Commercial Fraud Complaints, Complaints',
            'Representing us in any disputes or conflicts before the Commercial Court and the Administrative Court and any judicial or administrative authorities in all their degrees',
        ], 'en');

        $this->assertSame(
            "• Receive, register, amend, fill sign, any form or documents, to execute all procedures and requirements regarding this POA,\n"
            ."• Defend our rights against Claims, Oppositions and legal actions,\n"
            ."• File claims, Appeals, Opposition, Commercial Fraud Complaints, Complaints,\n"
            .'• Representing us in any disputes or conflicts before the Commercial Court and the Administrative Court and any judicial or administrative authorities in all their degrees.',
            $en
        );

        $ar = $formatter->formatCourtPowerBullets([
            'إستلام وتسجيل وتعديل وتعبئة وتوقيع أي ورقة أو نموذج أو مستند وتنفيذ جميع الإجراءات والمتطلبات المتعلقة بموضوع هذه الوكالة',
            'الدفاع عن حقوقنا ضد الدعاوى والإعتراضات والإجراءات القانونية',
            'إيداع الدعاوى والتظلمات والإعتراضات وشكاوي الغش التجاري والشكاوي',
            'تمثيلنا في أي  نزاعات أو خلافات متعلقة بموضوع هذه الوكالة أمام المحكمة التجارية والمحكمة الإدارية وجميع الجهات القضائية والإدارية بكافة درجاتها',
        ], 'ar');

        $this->assertStringContainsString('الوكالة،', $ar);
        $this->assertStringContainsString('القانونية،', $ar);
        $this->assertStringEndsWith('درجاتها.', $ar);
        $this->assertStringNotContainsString('الوكالة.', explode("\n", $ar)[0]);
    }
}
