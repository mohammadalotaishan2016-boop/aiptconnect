<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\EmailSync\TrademarkEmailBodyParser;
use Tests\TestCase;

class TrademarkEmailBodyParserTest extends TestCase
{
    public function test_it_accepts_filing_numbers_and_rejects_headers_and_non_numbers(): void
    {
        $parser = new TrademarkEmailBodyParser();

        $this->assertTrue($parser->looksLikeFilingNumber('476903'));
        $this->assertTrue($parser->looksLikeFilingNumber('UAE-2024/123'));
        $this->assertFalse($parser->looksLikeFilingNumber('FILING'));
        $this->assertFalse($parser->looksLikeFilingNumber('ABC'));
        $this->assertFalse($parser->looksLikeFilingNumber(''));
    }

    public function test_it_extracts_structured_rows_from_html_tables(): void
    {
        $parser = new TrademarkEmailBodyParser();
        $html = <<<'HTML'
<table>
    <tr><th>Filing No</th><th>Trademark</th><th>Class</th><th>Country</th></tr>
    <tr><td>476903</td><td>BRAND X</td><td>25</td><td>UAE</td></tr>
</table>
HTML;

        $rows = $parser->extractRows($html, '');

        $this->assertSame([
            [
                'filing_no' => '476903',
                'class' => '25',
                'country' => 'UAE',
                'trademark_name' => 'BRAND X',
                'source' => 'html_table',
            ],
        ], $rows);
    }

    public function test_it_extracts_plain_text_rows_and_returns_unique_filing_numbers(): void
    {
        $parser = new TrademarkEmailBodyParser();
        $text = "UAE 25 476903 01/02/2025\nUAE 25 476903 01/02/2025";

        $rows = $parser->extractRows(null, $text);

        $this->assertCount(1, $rows);
        $this->assertSame('476903', $rows[0]['filing_no']);
        $this->assertSame('25', $rows[0]['class']);
        $this->assertSame('UAE', $rows[0]['country']);
        $this->assertSame(['476903'], $parser->filingNumbersFromRows($rows));
    }
}
