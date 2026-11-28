<?php

namespace Modules\POA\Services;

use Modules\POA\Entities\POADocument;
use Modules\POA\Entities\POASignature;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * POA PDF via mPDF (UTF-8 + Arabic shaping/RTL).
 * Downloads use a compact sheet-only HTML so Legalized bilingual POAs fit on one A4 page.
 */
class POAPdfRenderer
{
    public function __construct(
        protected POADocumentDisplayService $displayService
    ) {}

    public function render(
        POADocument $document,
        ?POASignature $signature = null,
        string $languageMode = 'both',
        string $signatureMode = 'normal',
        string $textAlign = 'justify'
    ): string {
        $document->loadMissing([
            'type', 'template', 'signature', 'agents', 'actions', 'subjectMatters', 'legalPowers', 'countries', 'durationType',
        ]);

        // Sheet only — avoid wrapping with shared screen styles that force a 2nd page
        $sheet = $this->displayService->renderSheet(
            $document,
            $signature ?? $document->signature,
            $languageMode,
            $signatureMode,
            false,
            $textAlign
        );

        $notesHtml = $this->displayService->notesPageHtml(
            $document->countries->pluck('id')->all(),
            $languageMode
        );

        return $this->htmlToPdfBinary($sheet, $this->usesSingleColumn($document), $notesHtml);
    }

    /**
     * Signed and Draft are a single Times column. Legalized stays the compact bilingual sheet.
     */
    protected function usesSingleColumn(POADocument $document): bool
    {
        if ($document->isLegalized()) {
            return false;
        }

        return ($document->template->layout ?? 'single_column') !== 'bilingual_table';
    }

    public function downloadResponse(
        POADocument $document,
        ?POASignature $signature = null,
        string $languageMode = 'both',
        string $signatureMode = 'normal',
        string $textAlign = 'justify'
    ) {
        $binary = $this->render($document, $signature, $languageMode, $signatureMode, $textAlign);
        $langSuffix = match ($languageMode) {
            'en' => '_English',
            'ar' => '_Arabic',
            default => '',
        };
        $sigSuffix = $signatureMode === 'esign' ? '_Esigned' : '_Normal';
        $filename = ($signature ? 'Signed_' : '') . 'POA_' . $document->reference . $langSuffix . $sigSuffix . '.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    protected function htmlToPdfBinary(string $sheetHtml, bool $singleColumn = false, string $notesHtml = ''): string
    {
        if (! class_exists(Mpdf::class)) {
            throw new \RuntimeException('mPDF is not installed.');
        }

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        [$fontDirs, $fontdata, $defaultFont] = $this->fontConfig();

        // Signed body matches Word: Times New Roman 12pt. Shrink only if it will not fit one page.
        if ($singleColumn) {
            $attempts = [
                ['size' => 12, 'margin' => 12, 'lh' => '1.15'],
                ['size' => 11, 'margin' => 10, 'lh' => '1.08'],
                ['size' => 10, 'margin' => 8, 'lh' => '1.05'],
                ['size' => 9, 'margin' => 6, 'lh' => '1.02'],
            ];

            $mpdf = null;
            foreach ($attempts as $attempt) {
                $mpdf = $this->makeMpdf($fontDirs, $fontdata, $defaultFont, $tempDir, $attempt['size'], $attempt['margin'], false);
                $mpdf->WriteHTML($this->buildDocument($sheetHtml, $attempt['size'], $attempt['lh'], '0', true));
                if ($mpdf->page <= 1) {
                    break;
                }
            }

            $this->appendNotesPage($mpdf, $notesHtml, true);

            return $mpdf->Output('', Destination::STRING_RETURN);
        }

        $attempts = [
            ['size' => 10, 'margin' => 8, 'lh' => '1.15', 'pad' => '3px 4px'],
            ['size' => 10, 'margin' => 5, 'lh' => '1.1', 'pad' => '2px 3px'],
            ['size' => 10, 'margin' => 4, 'lh' => '1.05', 'pad' => '2px 3px'],
            ['size' => 9, 'margin' => 4, 'lh' => '1.05', 'pad' => '2px 3px'],
        ];

        $mpdf = null;
        foreach ($attempts as $attempt) {
            $mpdf = $this->makeMpdf($fontDirs, $fontdata, $defaultFont, $tempDir, $attempt['size'], $attempt['margin']);
            $mpdf->WriteHTML($this->buildDocument($sheetHtml, $attempt['size'], $attempt['lh'], $attempt['pad']));
            if ($mpdf->page <= 1) {
                break;
            }
        }

        if ($mpdf && $mpdf->page > 1) {
            $mpdf = $this->makeMpdf($fontDirs, $fontdata, $defaultFont, $tempDir, 9, 2);
            $mpdf->SetAutoPageBreak(false);
            $mpdf->WriteHTML($this->buildDocument($sheetHtml, 9, '1.0', '0 1px'));
        }

        $this->appendNotesPage($mpdf, $notesHtml, false);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * Country notes follow the deed. They are written after the one-page fit loop
     * so they do not pull the deed onto a second page or get shrunk into it.
     */
    protected function appendNotesPage(Mpdf $mpdf, string $notesHtml, bool $singleColumn): void
    {
        if (trim($notesHtml) === '') {
            return;
        }

        $family = $singleColumn ? 'font-family: timesnewroman !important;' : '';
        $mpdf->AddPage();
        $mpdf->WriteHTML('<style>
            .poa-notes-page {
                font-size: 12pt;
                line-height: 1.15;
                '.$family.'
            }
            .poa-notes-title {
                font-size: 16pt !important;
                text-align: center;
                font-weight: bold;
                margin-bottom: 12pt;
            }
            .poa-notes-country { margin-top: 10pt; }
            .poa-notes-item { margin-bottom: 8pt; }
        </style>'.$notesHtml);
    }

    protected function buildDocument(string $sheetHtml, float $fontSize, string $lineHeight, string $padding, bool $singleColumn = false): string
    {
        $styles = view('poa::pdf.partials.pdf-compact-styles', ['scope' => ''])->render();
        $family = $singleColumn
            ? 'font-family: timesnewroman !important;'
            : '';
        $singleRules = '';
        if ($singleColumn) {
            $singleRules = '
            .poa-sheet--single .poa-sheet__title,
            .poa-sheet--single .poa-sheet__title span {
                font-size: 24pt !important;
                line-height: 1.15 !important;
                text-align: center !important;
                font-weight: bold !important;
            }
            .poa-sheet--single .poa-sheet__header {
                margin-bottom: 12pt !important;
                padding-bottom: 6pt !important;
            }
            .poa-sheet--single.poa-align-justify .poa-sheet__body,
            .poa-sheet--single.poa-align-justify .poa-sheet__body p,
            .poa-sheet--single.poa-align-justify .poa-clause__text,
            .poa-sheet--single.poa-align-justify .poa-list,
            .poa-sheet--single.poa-align-justify .poa-list li {
                text-align: justify !important;
            }
            .poa-sheet--single .poa-signature-line,
            .poa-sheet--single .poa-signature-area {
                text-align: left !important;
            }
            .poa-sheet--single .poa-signature-line {
                font-weight: bold !important;
            }
            .poa-sheet--single [dir="rtl"] .poa-signature-line {
                text-align: right !important;
            }';
        }
        $overrides = '<style>
            body, .poa-sheet, .poa-sheet p, .poa-sheet li, .poa-sheet span,
            .poa-sheet strong, .poa-sheet b,
            .poa-clause__text, .poa-clause__label, .poa-signature-line {
                font-size: '.$fontSize.'pt;
                line-height: '.$lineHeight.';
                '.$family.'
            }
            .poa-bilingual-table, .poa-bilingual-table td, .poa-bilingual-table th {
                font-size: '.$fontSize.'pt;
                line-height: '.$lineHeight.';
            }
            .poa-bilingual-table td, .poa-bilingual-table th { padding: '.$padding.'; }
            .poa-align-justify .poa-bilingual-table td,
            .poa-align-justify .poa-bilingual-table p,
            .poa-align-justify .poa-bilingual-table li { text-align: justify; text-justify: inter-word; }
            .poa-align-justify .poa-bilingual-table td.poa-bilingual-title { text-align: center; }
            .poa-sheet__header { margin-bottom: 2px; padding-bottom: 2px; }
            .poa-clause { margin-bottom: 1px; }
            .poa-clause__text, .poa-clause__label, p { margin: 0; }
            .poa-list { margin-top: 0; margin-bottom: 0; }
            .poa-sheet__signed { display: none !important; }
            '.$singleRules.'
        </style>';

        return '<!DOCTYPE html><html><head><meta charset="utf-8">'.$styles.$overrides.'</head><body>'.$sheetHtml.'</body></html>';
    }

    /**
     * @return array{0: array<int, string>, 1: array<string, mixed>, 2: string}
     */
    protected function fontConfig(): array
    {
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];
        $fontdata = (new FontVariables())->getDefaults()['fontdata'];
        $defaultFont = 'dejavusans';

        $bundledFontDir = module_path('POA', 'Resources/fonts');
        if (is_dir($bundledFontDir) && is_file($bundledFontDir . '/LiberationSerif-Regular.ttf')) {
            $fontDirs[] = $bundledFontDir;
            $fontdata['timesnewroman'] = [
                'R' => 'LiberationSerif-Regular.ttf',
                'B' => 'LiberationSerif-Bold.ttf',
                'I' => 'LiberationSerif-Italic.ttf',
                'BI' => 'LiberationSerif-BoldItalic.ttf',
            ];
            $defaultFont = 'timesnewroman';
        }

        return [$fontDirs, $fontdata, $defaultFont];
    }

    /**
     * @param  array<int, string>  $fontDirs
     * @param  array<string, mixed>  $fontdata
     */
    protected function makeMpdf(
        array $fontDirs,
        array $fontdata,
        string $defaultFont,
        string $tempDir,
        float $fontSize,
        float $marginMm,
        bool $autoLangToFont = true
    ): Mpdf {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => $marginMm,
            'margin_right' => $marginMm,
            'margin_top' => $marginMm,
            'margin_bottom' => $marginMm,
            'shrink_tables_to_fit' => 1,
            'default_font_size' => $fontSize,
            'fontDir' => $fontDirs,
            'fontdata' => $fontdata,
            // Signed keeps one face. autoLangToFont swaps English runs to DejaVu Sans.
            'autoScriptToLang' => $autoLangToFont,
            'autoLangToFont' => $autoLangToFont,
            'autoArabic' => true,
            'useSubstitutions' => $autoLangToFont,
            'default_font' => $defaultFont,
            'tempDir' => $tempDir,
        ]);
        $mpdf->SetDisplayMode('fullpage');

        return $mpdf;
    }
}
