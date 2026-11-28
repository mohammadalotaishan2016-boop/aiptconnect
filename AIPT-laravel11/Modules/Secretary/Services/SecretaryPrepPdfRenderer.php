<?php

namespace Modules\Secretary\Services;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * Secretary preparation PDF via mPDF (UTF-8 + Arabic shaping/RTL). DomPDF cannot render Arabic correctly.
 */
class SecretaryPrepPdfRenderer
{
    public function htmlToPdfBinary(string $html): string
    {
        if (! class_exists(\Mpdf\Mpdf::class)) {
            throw new \RuntimeException('mPDF is not installed. Run "composer install --no-dev" on the server to install vendor dependencies.');
        }

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontdata = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 12,
            'margin_bottom' => 14,
            'fontDir' => $fontDirs,
            'fontdata' => $fontdata,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'autoArabic' => true,
            'default_font' => 'dejavusans',
            'tempDir' => $tempDir,
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }
}
