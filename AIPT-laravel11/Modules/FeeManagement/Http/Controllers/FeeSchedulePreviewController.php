<?php

namespace Modules\FeeManagement\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Read-only fee schedule (quotation table) for one country and one category.
 * Pairs the current official and attorney fees of every procedure in the category.
 */
class FeeSchedulePreviewController extends Controller
{
    /**
     * Unit shown under the amount columns until the user changes it on the preview.
     */
    private const DEFAULT_BILLING_UNIT = 'per mark per class';

    public function __construct()
    {
        $this->middleware('permission:feemanagement-reports-view', ['only' => ['show']]);
        $this->middleware('permission:feemanagement-reports-export', ['only' => ['pdf']]);
    }

    /**
     * Show the filter form and, once country and category are chosen, the schedule.
     */
    public function show(Request $request)
    {
        $filters = $request->validate($this->filterRules('nullable'));

        $countries = DB::table('pt_countries')->orderBy('name')->get();
        $categories = FeeCategory::active()->ordered()->get();
        $feeTypes = FeeType::where('is_active', true)->orderBy('name')->get();

        $country = null;
        $category = null;
        $rows = collect();

        if (!empty($filters['country_id']) && !empty($filters['category_id'])) {
            $country = $countries->firstWhere('id', (int) $filters['country_id']);
            $category = $categories->firstWhere('id', (int) $filters['category_id']);
            $rows = $this->buildRows($country->id, $category->id, $filters['fee_type_ids'] ?? []);
        }

        return view('feemanagement::reports.fee-schedule', [
            'countries' => $countries,
            'categories' => $categories,
            'feeTypes' => $feeTypes,
            'country' => $country,
            'category' => $category,
            'rows' => $rows,
            'selectedFeeTypeIds' => array_map('intval', $filters['fee_type_ids'] ?? []),
            'billingUnit' => self::DEFAULT_BILLING_UNIT,
        ]);
    }

    /**
     * Download the sheet as edited on the preview. Nothing posted here is saved.
     */
    public function pdf(Request $request)
    {
        $filters = $request->validate($this->filterRules('required') + [
            'billing_unit' => ['nullable', 'string', 'max:100'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.fee_type_id' => ['required', 'integer', 'distinct'],
            'rows.*.official_amount' => ['present', 'nullable', 'numeric'],
            'rows.*.attorney_text' => ['nullable', 'string', 'max:255'],
            'rows.*.total_amount' => ['nullable', 'numeric'],
        ]);

        $country = DB::table('pt_countries')->where('id', $filters['country_id'])->first();
        $category = FeeCategory::findOrFail($filters['category_id']);
        $rows = $this->editedRows($filters['rows'], $country->id, $category->id);

        $pdf = Pdf::loadView('feemanagement::reports.fee-schedule-pdf', [
            'country' => $country,
            'category' => $category,
            'rows' => $rows,
            // A field the user cleared stays blank, matching the screen.
            'billingUnit' => $request->has('billing_unit') ? (string) $filters['billing_unit'] : self::DEFAULT_BILLING_UNIT,
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        $countryCode = preg_replace('/[^A-Za-z0-9-]/', '', (string) $country->code) ?: Str::slug($country->name);
        $fileName = 'fee-schedule-' . $countryCode . '-' . now()->format('Y-m-d') . '.pdf';

        return $pdf->download($fileName);
    }

    /**
     * Catalog rows carrying the posted attorney text and total. Every posted row must match a current
     * catalog row, its official amount must equal the catalog value, and a posted total must equal
     * official + attorney (422 otherwise). A blank total stays blank, as on an untouched preview row.
     */
    private function editedRows(array $postedRows, int $countryId, int $categoryId)
    {
        $posted = collect($postedRows)->keyBy('fee_type_id');
        $rows = $this->buildRows($countryId, $categoryId, $posted->keys()->all());

        if ($rows->count() !== $posted->count()) {
            abort(422, 'The schedule no longer matches the fee catalog. Reload the preview and try again.');
        }

        return $rows->map(function ($row) use ($posted) {
            $edited = $posted->get($row->feeType->id);

            if (!$this->sameAmount($edited['official_amount'], $row->officialUsd)) {
                abort(422, 'Official amounts cannot be changed. Reload the preview and try again.');
            }

            $row->attorneyText = (string) ($edited['attorney_text'] ?? '');

            $postedTotal = $edited['total_amount'] ?? null;
            if ($postedTotal !== null) {
                $attorney = $this->plainAmount($row->attorneyText);

                // Half a cent of slack: the browser rounds a three-decimal attorney amount its own way.
                if ($attorney === null || $row->officialUsd === null
                    || abs((float) $postedTotal - ($row->officialUsd + $attorney)) > 0.0051) {
                    abort(422, 'The total does not match the official and attorney amounts. Reload the preview and try again.');
                }

                $row->totalUsd = round((float) $postedTotal, 2);
            }

            return $row;
        });
    }

    /**
     * The amount in a plain decimal attorney cell: optional $ or US$, dot or comma decimals.
     * Null for anything else, including notes. "1,000" is null: it could mean one thousand.
     */
    private function plainAmount(string $text): ?float
    {
        if (!preg_match('/^(?:US\$|\$)?\s*(\d+(?:\.\d+|,\d{1,2})?)$/', trim($text), $match)) {
            return null;
        }

        return (float) str_replace(',', '.', $match[1]);
    }

    private function sameAmount($posted, ?float $catalog): bool
    {
        if ($posted === null || $catalog === null) {
            return $posted === null && $catalog === null;
        }

        return abs((float) $posted - $catalog) < 0.001;
    }

    /**
     * Country and category must exist; the category must be active.
     */
    private function filterRules(string $presence): array
    {
        return [
            'country_id' => [$presence, 'integer', 'exists:pt_countries,id'],
            'category_id' => [
                $presence,
                'integer',
                Rule::exists('fee_categories', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'fee_type_ids' => ['nullable', 'array'],
            'fee_type_ids.*' => ['integer'],
        ];
    }

    /**
     * SAR per USD, the same fixed rate as OfficialFee::amount_in_usd and AttorneyFee::amount_of_usd.
     */
    private const SAR_PER_USD = 3.75;

    /**
     * One row per active procedure in the category that has a current official fee,
     * a current attorney fee, or both for the country. Each side holds at most one fee:
     * the current row with the latest effective_from.
     */
    private function buildRows(int $countryId, int $categoryId, array $feeTypeIds)
    {
        $feeTypesQuery = FeeType::where('is_active', true)
            ->where('category_id', $categoryId)
            ->orderBy('name');

        if (!empty($feeTypeIds)) {
            $feeTypesQuery->whereIn('id', $feeTypeIds);
        }

        $feeTypes = $feeTypesQuery->get();

        $officialFees = $this->latestCurrentByFeeType(OfficialFee::current(), $countryId, $feeTypes->pluck('id'));
        $attorneyFees = $this->latestCurrentByFeeType(AttorneyFee::current(), $countryId, $feeTypes->pluck('id'));

        return $feeTypes
            ->filter(function ($feeType) use ($officialFees, $attorneyFees) {
                return $officialFees->has($feeType->id) || $attorneyFees->has($feeType->id);
            })
            ->map(function ($feeType) use ($officialFees, $attorneyFees) {
                $officialFee = $officialFees->get($feeType->id);
                $attorneyFee = $attorneyFees->get($feeType->id);

                return (object) [
                    'feeType' => $feeType,
                    // Raw catalog rows, so the PDF endpoint can check submitted amounts against them.
                    'officialFee' => $officialFee,
                    'attorneyFee' => $attorneyFee,
                    'officialUsd' => $officialFee ? $this->toUsd($officialFee) : null,
                    // Initial value only; the preview may replace it.
                    'attorneyUsd' => $attorneyFee ? $this->toUsd($attorneyFee) : null,
                    // Filled on the preview when the attorney cell is a plain number.
                    'totalUsd' => null,
                ];
            })
            ->values();
    }

    /**
     * Current fees for the country keyed by fee_type_id, keeping the latest effective_from per fee type.
     */
    private function latestCurrentByFeeType($query, int $countryId, $feeTypeIds)
    {
        return $query
            ->where('country_id', $countryId)
            ->whereIn('fee_type_id', $feeTypeIds)
            ->orderBy('effective_from', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->unique('fee_type_id')
            ->keyBy('fee_type_id');
    }

    private function toUsd($fee): float
    {
        return round(($fee->base_amount * $fee->exchange_rate) / self::SAR_PER_USD, 2);
    }
}
