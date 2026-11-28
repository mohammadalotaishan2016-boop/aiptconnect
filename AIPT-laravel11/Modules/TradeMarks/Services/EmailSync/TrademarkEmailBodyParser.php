<?php

namespace Modules\TradeMarks\Services\EmailSync;

use DOMDocument;
use DOMXPath;

/**
 * Extracts structured trademark rows (filing no, class, country) from email HTML tables and plain text grids.
 */
class TrademarkEmailBodyParser
{
    /**
     * @return array<int, array{filing_no: string|null, class: string|null, country: string|null, trademark_name: string|null, source: string}>
     */
    public function extractRows(?string $html, string $plainText): array
    {
        $rows = [];

        if ($html && trim($html) !== '') {
            $rows = array_merge($rows, $this->parseHtmlTables($html));
        }

        $rows = array_merge($rows, $this->parsePlainTextGrid($plainText));
        $rows = array_merge($rows, $this->parsePlainTextGrid($this->htmlToPlainMultiline($html ?? '')));

        return $this->uniqueRows($rows);
    }

    /**
     * @return array<int, string>
     */
    public function filingNumbersFromRows(array $rows): array
    {
        $numbers = [];
        foreach ($rows as $row) {
            $no = trim((string) ($row['filing_no'] ?? ''));
            if ($no !== '' && $this->looksLikeFilingNumber($no)) {
                $numbers[] = $no;
            }
        }

        return array_values(array_unique($numbers));
    }

    public function looksLikeFilingNumber(string $value): bool
    {
        $value = trim($value);
        if ($value === '') {
            return false;
        }

        $upper = mb_strtoupper($value);
        if (in_array($upper, $this->filingBlacklist(), true)) {
            return false;
        }

        // Pure numeric filing numbers (UAE style: 476903)
        if (preg_match('/^\d{4,15}$/', $value)) {
            return true;
        }

        // Alphanumeric application numbers must contain at least one digit and not be a common word
        if (preg_match('/^[A-Z0-9][A-Z0-9\-\/\.]{2,30}$/i', $value) && preg_match('/\d/', $value)) {
            return !preg_match('/^[A-Z]+$/i', $value);
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public function filingBlacklist(): array
    {
        return [
            'PROCEDURE', 'PROCEDURES', 'FILING', 'FILED', 'APPLICATION', 'APPLICANT',
            'NUMBER', 'DATE', 'STATUS', 'CLASS', 'COUNTRY', 'TRADEMARK', 'MARK',
            'PROOF', 'PROOFS', 'PAYMENT', 'INVOICE', 'REFERENCE', 'DOCUMENT',
            'ATTACHED', 'ATTACHMENT', 'EMAIL', 'CLIENT', 'DEAR', 'KINDLY',
            'ABOVE', 'BELOW', 'UAE', 'USA', 'UK', 'EGYPT', 'SAUDI',
        ];
    }

    /**
     * @return array<int, array{filing_no: string|null, class: string|null, country: string|null, trademark_name: string|null, source: string}>
     */
    protected function parseHtmlTables(string $html): array
    {
        $rows = [];
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $tables = $xpath->query('//table');

        if (!$tables) {
            return $rows;
        }

        foreach ($tables as $table) {
            $headerMap = [];
            $headerRowIndex = null;

            $trNodes = $xpath->query('.//tr', $table);
            if (!$trNodes) {
                continue;
            }

            foreach ($trNodes as $index => $tr) {
                $cells = $this->extractCellTexts($tr);
                if (empty($cells)) {
                    continue;
                }

                if ($headerRowIndex === null && $this->rowLooksLikeHeader($cells)) {
                    $headerMap = $this->mapHeaders($cells);
                    $headerRowIndex = $index;
                    continue;
                }

                if (empty($headerMap)) {
                    continue;
                }

                $row = $this->mapRowCells($cells, $headerMap);
                if ($row) {
                    $row['source'] = 'html_table';
                    $rows[] = $row;
                }
            }
        }

        return $rows;
    }

    /**
     * @param array<int, string> $cells
     */
    protected function rowLooksLikeHeader(array $cells): bool
    {
        $joined = mb_strtolower(implode(' ', $cells));
        return str_contains($joined, 'filing')
            || str_contains($joined, 'class')
            || str_contains($joined, 'country')
            || str_contains($joined, 'trademark');
    }

    /**
     * @param array<int, string> $cells
     * @return array<string, int>
     */
    protected function mapHeaders(array $cells): array
    {
        $map = [];
        foreach ($cells as $i => $cell) {
            $type = $this->headerType($cell);
            if ($type) {
                $map[$type] = $i;
            }
        }

        return $map;
    }

    protected function headerType(string $header): ?string
    {
        $h = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $header) ?? $header));

        if (preg_match('/filing\s*(no|number|#|ref)|application\s*(no|number|#)|app\s*(no|number|#)|file\s*no/', $h)) {
            return 'filing_no';
        }
        if (preg_match('/^class$|^cl\.?$|^nice\s*class$/', $h)) {
            return 'class';
        }
        if (preg_match('/country|jurisdiction|territory/', $h)) {
            return 'country';
        }
        if (preg_match('/trademark|trade\s*mark|mark\s*name|^mark$/', $h)) {
            return 'trademark_name';
        }

        return null;
    }

    /**
     * @param array<int, string> $cells
     * @param array<string, int> $headerMap
     * @return array{filing_no: string|null, class: string|null, country: string|null, trademark_name: string|null}|null
     */
    protected function mapRowCells(array $cells, array $headerMap): ?array
    {
        $get = function (string $key) use ($cells, $headerMap): ?string {
            if (!isset($headerMap[$key])) {
                return null;
            }
            $val = trim((string) ($cells[$headerMap[$key]] ?? ''));
            return $val !== '' ? $val : null;
        };

        $filingNo = $get('filing_no');
        if (!$filingNo || !$this->looksLikeFilingNumber($filingNo)) {
            return null;
        }

        return [
            'filing_no' => $filingNo,
            'class' => $get('class'),
            'country' => $get('country'),
            'trademark_name' => $get('trademark_name'),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function extractCellTexts(\DOMNode $tr): array
    {
        $cells = [];
        foreach ($tr->childNodes as $child) {
            if (!in_array(strtolower($child->nodeName), ['td', 'th'], true)) {
                continue;
            }
            $cells[] = trim(preg_replace('/\s+/u', ' ', $child->textContent ?? '') ?? '');
        }

        return $cells;
    }

    /**
     * Plain-text grid: "UAE  29  476903  16/03/2016" (common after HTML table strip)
     *
     * @return array<int, array{filing_no: string|null, class: string|null, country: string|null, trademark_name: string|null, source: string}>
     */
    protected function parsePlainTextGrid(string $text): array
    {
        $rows = [];
        if (trim($text) === '') {
            return $rows;
        }

        $lines = preg_split('/\R+/u', $text) ?: [];

        foreach ($lines as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', $line) ?? $line);
            if ($line === '') {
                continue;
            }

            // Country + Class + FilingNo + Date
            if (preg_match(
                '/^(?<country>[A-Za-z][A-Za-z\s]{1,20}?)\s+(?<class>\d{1,2})\s+(?<filing>\d{4,15})\s+(?<date>\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4})\b/u',
                $line,
                $m
            )) {
                $filing = $m['filing'];
                if ($this->looksLikeFilingNumber($filing)) {
                    $rows[] = [
                        'filing_no' => $filing,
                        'class' => $m['class'],
                        'country' => trim($m['country']),
                        'trademark_name' => null,
                        'source' => 'text_grid',
                    ];
                }
                continue;
            }

            // Class + FilingNo + Date (no country column)
            if (preg_match(
                '/^(?<class>\d{1,2})\s+(?<filing>\d{4,15})\s+(?<date>\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4})\b/u',
                $line,
                $m
            )) {
                $filing = $m['filing'];
                if ($this->looksLikeFilingNumber($filing)) {
                    $rows[] = [
                        'filing_no' => $filing,
                        'class' => $m['class'],
                        'country' => null,
                        'trademark_name' => null,
                        'source' => 'text_grid',
                    ];
                }
            }
        }

        // Collapsed single-line body: repeat pattern globally
        $flat = preg_replace('/\s+/u', ' ', $text) ?? $text;
        if (preg_match_all(
            '/\b(?:[A-Za-z]{2,15}\s+)?(?<class>\d{1,2})\s+(?<filing>\d{4,15})\s+\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}\b/u',
            $flat,
            $all,
            PREG_SET_ORDER
        )) {
            foreach ($all as $m) {
                $filing = $m['filing'];
                if ($this->looksLikeFilingNumber($filing)) {
                    $rows[] = [
                        'filing_no' => $filing,
                        'class' => $m['class'],
                        'country' => null,
                        'trademark_name' => null,
                        'source' => 'text_inline',
                    ];
                }
            }
        }

        return $rows;
    }

    protected function htmlToPlainMultiline(string $html): string
    {
        $html = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
        $html = preg_replace('/<\/tr>/i', "\n", $html) ?? $html;
        $html = preg_replace('/<\/t[dh]>/i', ' ', $html) ?? $html;

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    protected function uniqueRows(array $rows): array
    {
        $seen = [];
        $unique = [];

        foreach ($rows as $row) {
            $key = mb_strtolower(trim((string) ($row['filing_no'] ?? '')))
                . '|' . trim((string) ($row['class'] ?? ''));
            if ($key === '|' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $row;
        }

        return $unique;
    }
}
