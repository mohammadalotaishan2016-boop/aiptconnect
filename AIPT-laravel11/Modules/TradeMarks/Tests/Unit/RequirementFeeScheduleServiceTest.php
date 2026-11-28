<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\RequirementFeeScheduleService;
use Tests\TestCase;

class RequirementFeeScheduleServiceTest extends TestCase
{
    public function test_it_uses_the_fee_type_named_in_the_document(): void
    {
        $types = [
            (object) ['id' => 2, 'name' => 'TM - Renewal'],
            (object) ['id' => 48, 'name' => 'Certification Mark Renewal'],
            (object) ['id' => 52, 'name' => 'copy of certificate'],
        ];

        $html = '<p><b>Certification Mark Renewal Fees in UAE:</b></p>';

        $matched = app(RequirementFeeScheduleService::class)->matchFeeTypes($html, $types, 'TM - Renewal');

        $this->assertSame([48], $matched->pluck('id')->all());
    }

    public function test_it_matches_a_filing_procedure_to_the_filing_fee_type(): void
    {
        $types = [
            (object) ['id' => 1, 'name' => 'Trademark Application'],
            (object) ['id' => 7, 'name' => 'Trademark Filing Service'],
            (object) ['id' => 2, 'name' => 'TM - Renewal'],
        ];

        $matched = app(RequirementFeeScheduleService::class)->matchFeeTypes(
            '<p>tretretrertretre</p>',
            $types,
            'Filing (For Foreign Individual or Company)'
        );

        $this->assertSame([7], $matched->pluck('id')->all());
    }

    public function test_it_falls_back_to_the_requirement_procedure_when_the_text_names_no_fee(): void
    {
        $types = [
            (object) ['id' => 2, 'name' => 'TM -  Renewal'],
        ];

        $matched = app(RequirementFeeScheduleService::class)->matchFeeTypes(
            '<p>Send the registration certificate.</p>',
            $types,
            'TM - Renewal'
        );

        $this->assertSame([2], $matched->pluck('id')->all());
    }

    public function test_it_replaces_the_pasted_fee_table_and_keeps_the_heading(): void
    {
        $html = '<p><b>Certification Mark Renewal Fees in UAE:</b></p>'
            . '<table><tr><td>Procedure</td><td>Official Fees</td><td>Attorney Fees</td>'
            . '<td>15% VAT</td><td>TOTAL (US$)</td></tr>'
            . '<tr><td></td><td>“Per mark per class”</td><td>“Per mark per class”</td></tr>'
            . '<tr><td>Certification Mark Renewal in UAE</td><td></td></tr></table>'
            . '<p>Courier Address:</p>';

        $split = app(RequirementFeeScheduleService::class)->splitFeeTable($html);

        $this->assertTrue($split['replaced']);
        $this->assertSame('Per mark per class', $split['billingUnit']);
        $this->assertStringContainsString('Certification Mark Renewal Fees in UAE', $split['before']);
        $this->assertStringNotContainsString('<table', $split['before']);
        $this->assertStringContainsString('Courier Address', $split['after']);
    }

    public function test_it_replaces_a_fee_image_under_the_fees_heading(): void
    {
        $html = '<p>Certification Mark Renewal Fees in UAE:</p><img src="/fees.png" alt="fee table"><p>Courier Address</p>';

        $split = app(RequirementFeeScheduleService::class)->splitFeeTable($html);

        $this->assertTrue($split['replaced']);
        $this->assertStringNotContainsString('<img', $split['before'] . $split['after']);
        $this->assertStringContainsString('Courier Address', $split['after']);
    }

    public function test_it_strips_word_markup_that_breaks_pdf_layout(): void
    {
        $html = '<p class="MsoNormal" style="margin-bottom:0in"><b>Certification Mark Renewal</b>'
            . '<o:p></o:p></p><!--[if !supportLists]-->Ø<!--[endif]-->'
            . '<p>Courier Address:</p>';

        $clean = app(RequirementFeeScheduleService::class)->pdfHtml($html);

        $this->assertStringContainsString('Certification Mark Renewal', $clean);
        $this->assertStringContainsString('Courier Address', $clean);
        $this->assertStringNotContainsString('MsoNormal', $clean);
        $this->assertStringNotContainsString('<o:p>', $clean);
        $this->assertStringNotContainsString('style=', $clean);
    }

    public function test_it_leaves_a_document_without_a_fee_table_intact(): void
    {
        $html = '<p>Copy of the registration certificate.</p>';

        $split = app(RequirementFeeScheduleService::class)->splitFeeTable($html);

        $this->assertFalse($split['replaced']);
        $this->assertSame($html, $split['before']);
    }
}
