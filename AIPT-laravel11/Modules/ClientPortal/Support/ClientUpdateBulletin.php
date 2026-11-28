<?php

namespace Modules\ClientPortal\Support;

use Carbon\CarbonInterface;
use Modules\ClientPortal\Entities\PortalClientUpdate;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

class ClientUpdateBulletin
{
    public static function download(PortalClientUpdate $update, bool $includeDetails = true): Response
    {
        $filename = 'Client_Update_'.$update->id.($includeDetails ? '' : '_Summary').'.pdf';

        return self::downloadMany([$update], $includeDetails, $filename);
    }

    /**
     * @param  iterable<PortalClientUpdate>  $updates
     */
    public static function downloadMany(iterable $updates, bool $includeDetails = false, ?string $filename = null): Response
    {
        $updates = collect($updates)->values();
        $binary = self::renderMany($updates, $includeDetails);

        if ($filename === null) {
            $filename = $updates->count() === 1
                ? 'Client_Update_'.$updates->first()->id.($includeDetails ? '' : '_Summary').'.pdf'
                : 'Client_Updates_Summary.pdf';
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public static function render(PortalClientUpdate $update, bool $includeDetails = true): string
    {
        return self::renderMany([$update], $includeDetails);
    }

    /**
     * @param  iterable<PortalClientUpdate>  $updates
     */
    public static function renderMany(iterable $updates, bool $includeDetails = false): string
    {
        $items = collect($updates)->map(fn (PortalClientUpdate $update) => self::item($update))->all();

        $html = view('clientportal::admin.updates.pdf', [
            'logoPath' => module_path('ClientPortal', 'Resources/images/aipt-logo.jpg'),
            'items' => $items,
            'includeDetails' => $includeDetails,
        ])->render();

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        [$fontDirs, $fontData, $defaultFont] = self::fontConfig();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 14,
            'margin_right' => 14,
            'margin_top' => 14,
            'margin_bottom' => 14,
            'default_font_size' => 13,
            'fontDir' => $fontDirs,
            'fontdata' => $fontData,
            'default_font' => $defaultFont,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'autoArabic' => true,
            'useSubstitutions' => true,
            'backupSubsFont' => ['dejavusans'],
            'tempDir' => $tempDir,
        ]);
        // Lines that end in a break are otherwise left ragged.
        $mpdf->justifyB4br = true;
        $mpdf->SetDirectionality('ltr');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(PortalClientUpdate $update): array
    {
        $update->loadMissing('country');
        $date = $update->published_at ?? $update->created_at ?? now();
        $countryName = trim((string) ($update->country->country_name ?? ''));

        return [
            'dateStamp' => $date->format('Y/m/d'),
            'countryName' => $countryName,
            'flagPath' => self::flagPath($update->country->code ?? null),
            'updateTitle' => $update->title,
            'titleDir' => self::textDirection((string) $update->title),
            'summaryHtml' => self::bodyHtml((string) $update->summary),
            'summaryDir' => self::textDirection((string) $update->summary),
            'bodyHtml' => self::bodyHtml((string) $update->body),
            'bodyDir' => self::textDirection((string) $update->body),
        ];
    }

    public static function headline(CarbonInterface $date): string
    {
        $weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $months = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];

        return 'Updates published today '.$weekdays[$date->dayOfWeek]
            .' '.$date->day.' '.$months[(int) $date->month].' '.$date->year;
    }

    public static function englishSection(?string $label): string
    {
        $label = trim((string) $label);
        $map = [
            'العلامات التجارية' => 'Trademarks',
            'براءات الاختراع' => 'Patents',
            'براءات' => 'Patents',
            'القضايا' => 'Litigation',
            'التقاضي' => 'Litigation',
        ];

        if ($label === '') {
            return 'Trademarks';
        }

        return $map[$label] ?? $label;
    }

    public static function textDirection(string $text): string
    {
        $arabic = preg_match_all('/\p{Arabic}/u', $text);
        $latin = preg_match_all('/[A-Za-z]/', $text);

        return $arabic > $latin ? 'rtl' : 'ltr';
    }

    public static function bodyHtml(string $body): string
    {
        $lines = preg_split("/\r\n|\n|\r/", $body) ?: [];
        $html = [];
        $paragraph = [];

        $flush = function () use (&$paragraph, &$html) {
            if ($paragraph === []) {
                return;
            }
            $html[] = '<p style="text-align: justify; page-break-inside: avoid">'.implode(' ', $paragraph).'</p>';
            $paragraph = [];
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                $flush();
                continue;
            }

            // Labels and list items stay on their own line. Prose lines join so they wrap and justify.
            if (self::isStandaloneLine($trimmed)) {
                $flush();
                $html[] = '<p style="text-align: justify; page-break-inside: avoid">'.self::formatLine($line).'</p>';
                continue;
            }

            $paragraph[] = e($trimmed);
        }

        $flush();

        return implode('', $html);
    }

    private static function isStandaloneLine(string $line): bool
    {
        if (preg_match('/^([\-*•·]|\d+[.)])\s+\S/u', $line)) {
            return true;
        }

        return (bool) preg_match('/^([^:\n]{1,40}):\s*\S/u', $line)
            && ! str_contains(mb_substr($line, 0, 40), '  ');
    }

    private static function formatLine(string $line): string
    {
        if (preg_match('/^(\s*)([^:\n]{1,40})(:\s*)(.*)$/u', $line, $match) && ! str_contains($match[2], '  ')) {
            return e($match[1])
                .'<strong>'.e(trim($match[2])).':</strong> '
                .e(ltrim($match[4]));
        }

        return e(trim($line));
    }

    /**
     * @return array{0: array<int, string>, 1: array<string, mixed>, 2: string}
     */
    private static function fontConfig(): array
    {
        $fontDirs = (new ConfigVariables())->getDefaults()['fontDir'];
        $fontData = (new FontVariables())->getDefaults()['fontdata'];
        $defaultFont = 'dejavusans';

        $bundledFontDir = module_path('POA', 'Resources/fonts');
        if (is_dir($bundledFontDir) && is_file($bundledFontDir.'/LiberationSerif-Regular.ttf')) {
            $fontDirs[] = $bundledFontDir;
            $fontData['timesnewroman'] = [
                'R' => 'LiberationSerif-Regular.ttf',
                'B' => 'LiberationSerif-Bold.ttf',
                'I' => 'LiberationSerif-Italic.ttf',
                'BI' => 'LiberationSerif-BoldItalic.ttf',
            ];
            $defaultFont = 'timesnewroman';
        }

        return [$fontDirs, $fontData, $defaultFont];
    }

    private static function flagPath(?string $code): ?string
    {
        $code = strtolower(trim((string) $code));
        $code = str_replace([' ', '_'], '', $code);

        if (preg_match('/^([a-z]{2})\(.*\)$/', $code, $match)) {
            $code = $match[1];
        }

        if (! preg_match('/^[a-z]{2}$/', $code)) {
            return null;
        }

        $path = public_path('plugins/flag-icon-css/flags/4x3/'.$code.'.svg');

        return is_file($path) ? $path : null;
    }
}
