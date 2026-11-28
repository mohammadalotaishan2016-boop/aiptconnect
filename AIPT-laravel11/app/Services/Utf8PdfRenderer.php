<?php

namespace App\Services;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * UTF-8 PDF renderer with Arabic shaping/RTL via mPDF.
 * DomPDF cannot render Arabic ligatures correctly.
 */
class Utf8PdfRenderer
{
    public function htmlToPdfBinary(string $html, array $options = []): string
    {
        if (!class_exists(Mpdf::class)) {
            throw new \RuntimeException('mPDF is not installed.');
        }

        $tempDir = storage_path('app/mpdf');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontdata = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf(array_merge([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 14,
            'margin_right' => 14,
            'margin_top' => 14,
            'margin_bottom' => 16,
            'fontDir' => $fontDirs,
            'fontdata' => $fontdata,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'autoArabic' => true,
            'default_font' => 'dejavusans',
            'tempDir' => $tempDir,
        ], $options));

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }
}
