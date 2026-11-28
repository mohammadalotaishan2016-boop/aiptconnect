<?php

namespace Modules\TradeMarks\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\FeeManagement\Entities\AttorneyFee;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\OfficialFee;

/**
 * Builds the quotation table on a trademark requirement from the Fee Management catalog.
 * The pasted Word table (or a fee image) is display-only and is replaced on the way out;
 * the stored requirement HTML is left unchanged.
 */
class RequirementFeeScheduleService
{
    /**
     * SAR per USD, the same fixed rate as the fee schedule preview.
     */
    private const SAR_PER_USD = 3.75;

    private const DEFAULT_BILLING_UNIT = 'Per mark per class';

    private const TABLE_MARKER = '<!--REQUIREMENT_FEE_TABLE-->';

    /**
     * Live fee table for this requirement, or null when the country or the named
     * procedure cannot be matched to the trademark fee catalog.
     */
    public function forRequirement(object $requirement): ?array
    {
        if (!$this->wantsFeeTable($requirement) || !$this->catalogIsAvailable() || trim((string) ($requirement->Requirements ?? '')) === '') {
            return null;
        }

        $tmCountry = DB::table('countries')->where('id', $requirement->country_id)->first();
        if (!$tmCountry) {
            return null;
        }

        $ptCountry = DB::table('pt_countries')->where('name', $tmCountry->country_name)->first();
        if (!$ptCountry) {
            return null;
        }

        $types = $this->trademarkFeeTypes();
        $matched = $this->matchFeeTypes(
            (string) $requirement->Requirements,
            $types,
            $requirement->procedure_name ?? null
        );
        if ($matched->isEmpty()) {
            return null;
        }

        $feeTypeIds = $matched->pluck('id');
        $officials = $this->latestFees(OfficialFee::query(), (int) $ptCountry->id, $feeTypeIds);
        $attorneys = $this->latestFees(AttorneyFee::query(), (int) $ptCountry->id, $feeTypeIds);
        $place = $this->countryLabel($ptCountry);

        $includeVat = $this->wantsVat($requirement);
        $rows = $matched->map(function ($type) use ($officials, $attorneys, $place, $includeVat) {
            $official = $officials->get($type->id);
            $attorney = $attorneys->get($type->id);
            $officialUsd = $official ? $this->toUsd($official) : null;
            $attorneyUsd = $attorney ? $this->toUsd($attorney) : null;
            $taxPercent = ($includeVat && $type->is_taxable && (float) $type->tax_percentage > 0)
                ? (float) $type->tax_percentage
                : 0.0;
            $vatUsd = ($attorneyUsd !== null && $taxPercent > 0)
                ? round($attorneyUsd * $taxPercent / 100, 2)
                : null;
            $totalUsd = ($officialUsd !== null && $attorneyUsd !== null)
                ? round($officialUsd + $attorneyUsd + ($vatUsd ?? 0), 2)
                : null;

            return [
                'label' => trim($type->name) . ' in ' . $place,
                'official' => $this->money($officialUsd),
                'attorney' => $this->money($attorneyUsd),
                'vat' => $this->money($vatUsd),
                'total' => $this->money($totalUsd),
                'taxPercent' => $taxPercent,
                'officialCatalog' => $official ? $this->catalogAmount($official) : null,
                'attorneyCatalog' => $attorney ? $this->catalogAmount($attorney) : null,
                'officialFeeId' => $official->id ?? null,
                'attorneyFeeId' => $attorney->id ?? null,
                'attorneyStatus' => $attorney->status ?? null,
                'hasAttorney' => $attorneyUsd !== null,
            ];
        })->values()->all();

        $split = $this->splitFeeTable((string) $requirement->Requirements);
        $rates = collect($rows)->pluck('taxPercent')->filter(fn ($rate) => $rate > 0)->unique();

        return [
            'before' => $split['before'],
            'after' => $split['after'],
            'replaced' => $split['replaced'],
            'billingUnit' => $split['billingUnit'],
            'includeVat' => $includeVat,
            'vatHeading' => $rates->count() === 1
                ? $this->percentLabel($rates->first()) . '%' . ' VAT'
                : 'VAT',
            'rows' => $rows,
            'asOf' => now()->format('d M Y'),
        ];
    }

    /**
     * Fee types named in the requirement text. A longer name wins over a name it contains.
     * When the text names none, the requirement procedure is used if it is itself a fee type.
     *
     * @param  iterable<int, object>  $types
     */
    public function matchFeeTypes(string $html, iterable $types, ?string $procedureName = null): Collection
    {
        $text = $this->normalize($html);
        $candidates = collect($types)
            ->filter(function ($type) use ($text) {
                $name = $this->normalize((string) $type->name);

                return strlen($name) >= 8 && $name !== '' && str_contains($text, $name);
            })
            ->sortByDesc(fn ($type) => strlen($this->normalize((string) $type->name)))
            ->values();

        $matched = $candidates->filter(function ($type) use ($candidates) {
            $name = $this->normalize((string) $type->name);

            return !$candidates->contains(function ($other) use ($type, $name) {
                if ($other->id === $type->id) {
                    return false;
                }

                return str_contains($this->normalize((string) $other->name), $name);
            });
        })->values();

        if ($matched->isNotEmpty() || $procedureName === null || trim($procedureName) === '') {
            return $matched;
        }

        $procedure = $this->normalize($procedureName);
        $exact = collect($types)->first(
            fn ($type) => $this->normalize((string) $type->name) === $procedure
        );
        if ($exact) {
            return collect([$exact]);
        }

        $procedureWords = $this->distinctiveWords($procedureName);
        if ($procedureWords === []) {
            return collect();
        }

        return collect($types)
            ->filter(function ($type) use ($procedureWords) {
                return array_intersect($procedureWords, $this->distinctiveWords((string) $type->name)) !== [];
            })
            ->sortByDesc(function ($type) use ($procedureWords) {
                return count(array_intersect($procedureWords, $this->distinctiveWords((string) $type->name)));
            })
            ->values();
    }

    /**
     * Words that can tie a filing procedure to a fee type. "Filing (For Foreign
     * Individual or Company)" keeps "filing", which matches "Trademark Filing Service".
     *
     * @return array<int, string>
     */
    private function distinctiveWords(string $value): array
    {
        $ignored = [
            'for', 'the', 'and', 'or', 'of', 'a', 'an', 'foreign', 'individual', 'company',
            'with', 'from', 'per', 'class', 'mark', 'service', 'trademark', 'fee', 'fees',
        ];

        return array_values(array_filter(
            explode(' ', $this->normalize($value)),
            fn ($word) => strlen($word) >= 4 && !in_array($word, $ignored, true)
        ));
    }

    /**
     * Split the stored HTML around the pasted fee table or a fee image that follows a fees heading.
     *
     * @return array{before: string, after: string, replaced: bool, billingUnit: string}
     */
    public function splitFeeTable(string $html): array
    {
        $billingUnit = self::DEFAULT_BILLING_UNIT;
        $replaced = false;

        $html = preg_replace_callback('/<table\b[^>]*>.*?<\/table>/is', function (array $match) use (&$replaced, &$billingUnit) {
            if ($replaced) {
                return $match[0];
            }

            $plain = strtolower(html_entity_decode(strip_tags($match[0]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (!str_contains($plain, 'official fee') || !str_contains($plain, 'attorney fee')) {
                return $match[0];
            }

            $replaced = true;
            if (str_contains($plain, 'per application')) {
                $billingUnit = 'Per application';
            } elseif (str_contains($plain, 'per mark per class')) {
                $billingUnit = 'Per mark per class';
            }

            return self::TABLE_MARKER;
        }, $html);

        if (!$replaced) {
            $updated = preg_replace(
                '/(<p\b[^>]*>.*?fees\s+in.*?<\/p>)\s*(?:<img\b[^>]*>\s*)+/is',
                '$1' . self::TABLE_MARKER,
                $html,
                1,
                $count
            );
            if ($count > 0) {
                $html = $updated;
                $replaced = true;
            }
        }

        if (!$replaced || !str_contains($html, self::TABLE_MARKER)) {
            return [
                'before' => $html,
                'after' => '',
                'replaced' => false,
                'billingUnit' => $billingUnit,
            ];
        }

        [$before, $after] = explode(self::TABLE_MARKER, $html, 2);

        return [
            'before' => $before,
            'after' => $after,
            'replaced' => true,
            'billingUnit' => $billingUnit,
        ];
    }

    /**
     * Word markup from the requirement editor breaks PDF layout. Keep the text
     * and drop the styles, namespaced tags, and images the renderer cannot fetch.
     */
    public function pdfHtml(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $html = preg_replace('/<!--\[if[\s\S]*?<!\[endif\]-->/i', '', $html) ?? $html;
        $html = preg_replace('/<!--.*?-->/s', '', $html) ?? $html;
        $html = preg_replace('/<\/?(?:o|w|m|v|st1):[^>]*>/i', '', $html) ?? $html;
        $html = preg_replace('/\s(?:style|class|lang|xmlns(?::\w+)?)="[^"]*"/i', '', $html) ?? $html;
        $html = preg_replace("/\s(?:style|class)='[^']*'/i", '', $html) ?? $html;

        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><html><body><div id="pdf-root">' . $html . '</div></body></html>',
            LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = (new \DOMXPath($document))->query('//*[@id="pdf-root"]')->item(0);
        if (!$root instanceof \DOMElement) {
            return '';
        }

        $images = [];
        foreach ($root->getElementsByTagName('img') as $image) {
            $images[] = $image;
        }
        foreach ($images as $image) {
            $src = (string) $image->getAttribute('src');
            $local = $this->localImagePath($src);
            if ($local === null) {
                $image->parentNode?->removeChild($image);
                continue;
            }
            $image->setAttribute('src', $local);
            $image->setAttribute('style', 'max-width:100%;height:auto;');
        }

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    /**
     * Existing rows default to showing the table. A requirement saved with the
     * create/edit switch off does not.
     */
    private function wantsFeeTable(object $requirement): bool
    {
        if (!isset($requirement->include_fee_table)) {
            return true;
        }

        return filter_var($requirement->include_fee_table, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * VAT is on unless the requirement was saved with the switch off.
     */
    private function wantsVat(object $requirement): bool
    {
        if (!isset($requirement->include_vat)) {
            return true;
        }

        return filter_var($requirement->include_vat, FILTER_VALIDATE_BOOLEAN);
    }

    private function catalogIsAvailable(): bool
    {
        return Schema::hasTable('fee_types')
            && Schema::hasTable('pt_countries')
            && Schema::hasTable('official_fees')
            && Schema::hasTable('attorney_fees');
    }

    private function trademarkFeeTypes(): Collection
    {
        $categoryId = null;
        if (Schema::hasTable('fee_categories')) {
            $categoryId = DB::table('fee_categories')
                ->where('code', 'TM')
                ->where('name', 'Trademark Services')
                ->whereNull('deleted_at')
                ->value('id');
        }

        $query = FeeType::query()->where('is_active', true);
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        return $query->get(['id', 'name', 'is_taxable', 'tax_percentage']);
    }

    /**
     * In-force fees for the country, one per fee type. Active wins over draft.
     * A newly saved attorney fee stays draft until someone marks it active, and
     * that draft is what the requirement table should show.
     */
    private function latestFees($query, int $countryId, $feeTypeIds): Collection
    {
        return $query
            ->whereIn('status', ['active', 'draft'])
            ->whereDate('effective_from', '<=', now())
            ->where(function ($query) {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', now());
            })
            ->where('country_id', $countryId)
            ->whereIn('fee_type_id', $feeTypeIds)
            ->orderByRaw("case when status = 'active' then 0 else 1 end")
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get()
            ->unique('fee_type_id')
            ->keyBy('fee_type_id');
    }

    private function toUsd(object $fee): float
    {
        return round(((float) $fee->base_amount * (float) $fee->exchange_rate) / self::SAR_PER_USD, 2);
    }

    private function money(?float $amount): string
    {
        if ($amount === null) {
            return '';
        }

        $formatted = number_format($amount, 2, '.', '');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return 'US$ ' . $formatted;
    }

    private function catalogAmount(object $fee): string
    {
        return trim((string) $fee->currency) . ' ' . number_format((float) $fee->base_amount, 2);
    }

    private function percentLabel(float $percent): string
    {
        $formatted = number_format($percent, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }

    private function countryLabel(object $ptCountry): string
    {
        $code = strtoupper(trim((string) ($ptCountry->code ?? '')));
        if (strlen($code) === 3) {
            return $code;
        }

        return (string) $ptCountry->name;
    }

    /**
     * A public-disk or site-relative image DomPDF can read. Remote URLs are skipped.
     */
    private function localImagePath(string $src): ?string
    {
        $src = trim(html_entity_decode($src, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($src === '' || str_starts_with($src, 'data:') || preg_match('#^https?://#i', $src)) {
            return null;
        }

        $path = parse_url($src, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = $src;
        }

        $candidates = [
            public_path(ltrim($path, '/')),
            public_path('storage/' . ltrim($path, '/')),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function normalize(string $value): string
    {
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);

        return trim(preg_replace('/\s+/', ' ', $value));
    }
}
