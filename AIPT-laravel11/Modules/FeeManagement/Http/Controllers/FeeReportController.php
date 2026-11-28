<?php

namespace Modules\FeeManagement\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;
use Maatwebsite\Excel\Facades\Excel;
use Modules\FeeManagement\Exports\FeeReportExport;
use Barryvdh\DomPDF\Facade\Pdf;

class FeeReportController extends Controller
{
    /**
     * Restrict actions based on Fee Management permissions.
     */
    public function __construct()
    {
        $this->middleware('permission:feemanagement-reports-view', ['only' => ['index', 'officialFeesReport', 'attorneyFeesReport', 'combinedReport', 'getDataAvailability']]);
        $this->middleware('permission:feemanagement-reports-export', ['only' => ['exportOfficialFees', 'exportAttorneyFees', 'exportCombined']]);
    }

    /**
     * Display fee reports index
     */
    public function index()
    {
        // Get filter data - show all fee types on main reports page
        $categories = FeeCategory::where('is_active', true)->orderBy('name')->get();
        $feeTypes = FeeType::where('is_active', true)->orderBy('name')->get();
        $countries = DB::table('pt_countries')->orderBy('name')->get();
        
        return view('feemanagement::reports.index', compact('categories', 'feeTypes', 'countries'));
    }

    /**
     * Generate official fees report
     */
    public function officialFeesReport(Request $request)
    {
        $query = OfficialFee::with(['feeType.category', 'country']);

        // Apply filters (all selection criteria support multiple values)
        if ($request->filled('category_id')) {
            $categoryIds = (array) $request->category_id;
            $query->whereHas('feeType', function($q) use ($categoryIds) {
                $q->whereIn('category_id', $categoryIds);
            });
        }

        if ($request->filled('fee_type_id')) {
            $query->whereIn('fee_type_id', (array) $request->fee_type_id);
        }

        if ($request->filled('country_id')) {
            $query->whereIn('country_id', (array) $request->country_id);
        }

        if ($request->filled('status')) {
            $query->whereIn('status', (array) $request->status);
        }

        if ($request->filled('currency')) {
            $query->whereIn('currency', (array) $request->currency);
        }

        if ($request->filled('date_from')) {
            $query->where('effective_from', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where(function($q) use ($request) {
                $q->whereNull('effective_to')
                  ->orWhere('effective_to', '<=', $request->date_to);
            });
        }

        // Order by
        $orderBy = $request->get('order_by', 'country_id');
        $orderDir = $request->get('order_dir', 'asc');
        
        if ($orderBy === 'country_name') {
            $query->join('pt_countries', 'official_fees.country_id', '=', 'pt_countries.id')
                  ->orderBy('pt_countries.name', $orderDir)
                  ->select('official_fees.*');
        } elseif ($orderBy === 'fee_type_name') {
            $query->join('fee_types', 'official_fees.fee_type_id', '=', 'fee_types.id')
                  ->orderBy('fee_types.name', $orderDir)
                  ->select('official_fees.*');
        } else {
            $query->orderBy($orderBy, $orderDir);
        }

        $fees = $query->paginate($request->get('per_page', 50));

        // Calculate statistics
        $statistics = $this->calculateOfficialFeeStatistics($query);

        // Get filter data for view
        $categories = FeeCategory::where('is_active', true)->orderBy('name')->get();
        $feeTypes = FeeType::where('is_active', true)->orderBy('name')->get();
        $countries = DB::table('pt_countries')->orderBy('name')->get();

        return view('feemanagement::reports.official-fees', compact(
            'fees', 
            'statistics', 
            'categories', 
            'feeTypes', 
            'countries'
        ));
    }

    /**
     * Generate attorney fees report
     */
    public function attorneyFeesReport(Request $request)
    {
        $query = AttorneyFee::with(['feeType.category', 'country']);

        // Apply filters
        if ($request->filled('category_id')) {
            $query->whereHas('feeType', function($q) use ($request) {
                $q->where('category_id', $request->category_id);
            });
        }

        if ($request->filled('fee_type_id')) {
            $query->where('fee_type_id', $request->fee_type_id);
        }

        if ($request->filled('country_id')) {
            $query->where('country_id', $request->country_id);
        }

        if ($request->filled('service_tier')) {
            $query->where('service_tier', $request->service_tier);
        }

        if ($request->filled('pricing_model')) {
            $query->where('pricing_model', $request->pricing_model);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('currency')) {
            $query->where('currency', $request->currency);
        }

        if ($request->filled('date_from')) {
            $query->where('effective_from', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where(function($q) use ($request) {
                $q->whereNull('effective_to')
                  ->orWhere('effective_to', '<=', $request->date_to);
            });
        }

        // Order by
        $orderBy = $request->get('order_by', 'service_tier');
        $orderDir = $request->get('order_dir', 'asc');
        
        if ($orderBy === 'country_name') {
            $query->join('pt_countries', 'attorney_fees.country_id', '=', 'pt_countries.id')
                  ->orderBy('pt_countries.name', $orderDir)
                  ->select('attorney_fees.*');
        } elseif ($orderBy === 'fee_type_name') {
            $query->join('fee_types', 'attorney_fees.fee_type_id', '=', 'fee_types.id')
                  ->orderBy('fee_types.name', $orderDir)
                  ->select('attorney_fees.*');
        } else {
            $query->orderBy($orderBy, $orderDir);
        }

        $fees = $query->paginate($request->get('per_page', 50));

        // Calculate statistics
        $statistics = $this->calculateAttorneyFeeStatistics($query);

        // Get filter data for view
        $categories = FeeCategory::where('is_active', true)->orderBy('name')->get();
        $feeTypes = FeeType::where('is_active', true)->orderBy('name')->get();
        $countries = DB::table('pt_countries')->orderBy('name')->get();

        return view('feemanagement::reports.attorney-fees', compact(
            'fees', 
            'statistics', 
            'categories', 
            'feeTypes', 
            'countries'
        ));
    }

    /**
     * Generate combined fees report
     */
    public function combinedReport(Request $request)
    {
        // Build official fees query
        $officialQuery = OfficialFee::with(['feeType.category', 'country']);
        $this->applyCommonFilters($officialQuery, $request);
        
        // Clone query for statistics before executing
        $officialStatsQuery = clone $officialQuery;
        $officialFees = $officialQuery->get();

        // Build attorney fees query
        $attorneyQuery = AttorneyFee::with(['feeType.category', 'country']);
        $this->applyCommonFilters($attorneyQuery, $request);
        
        // Clone query for statistics before executing
        $attorneyStatsQuery = clone $attorneyQuery;
        $attorneyFees = $attorneyQuery->get();

        // Calculate combined statistics using cloned queries
        $statistics = [
            'official' => $this->calculateOfficialFeeStatistics($officialStatsQuery),
            'attorney' => $this->calculateAttorneyFeeStatistics($attorneyStatsQuery),
        ];

        // Group by country and category
        $byCountry = $this->groupFeesByCountry($officialFees, $attorneyFees);
        $byCategory = $this->groupFeesByCategory($officialFees, $attorneyFees);

        // Get filter data
        $categories = FeeCategory::where('is_active', true)->orderBy('name')->get();
        $feeTypes = FeeType::where('is_active', true)->orderBy('name')->get();
        $countries = DB::table('pt_countries')->orderBy('name')->get();

        return view('feemanagement::reports.combined', compact(
            'officialFees',
            'attorneyFees',
            'statistics',
            'byCountry',
            'byCategory',
            'categories',
            'feeTypes',
            'countries'
        ));
    }

    /**
     * Export official fees report
     */
    public function exportOfficialFees(Request $request)
    {
        $format = $request->get('format', 'excel');
        
        $query = OfficialFee::with(['feeType.category', 'country']);
        $this->applyCommonFilters($query, $request);
        
        $fees = $query->get();

        if ($format === 'pdf') {
            return $this->exportOfficialFeesPDF($fees, $request);
        }

        // Excel export
        $fileName = 'official_fees_report_' . now()->format('Y-m-d_His') . '.xlsx';
        return Excel::download(
            new FeeReportExport($fees, 'official'), 
            $fileName
        );
    }

    /**
     * Export attorney fees report
     */
    public function exportAttorneyFees(Request $request)
    {
        $format = $request->get('format', 'excel');
        
        $query = AttorneyFee::with(['feeType.category', 'country']);
        $this->applyCommonFilters($query, $request);
        
        $fees = $query->get();

        if ($format === 'pdf') {
            return $this->exportAttorneyFeesPDF($fees, $request);
        }

        // Excel export
        $fileName = 'attorney_fees_report_' . now()->format('Y-m-d_His') . '.xlsx';
        return Excel::download(
            new FeeReportExport($fees, 'attorney'), 
            $fileName
        );
    }

    /**
     * Export combined report
     */
    public function exportCombined(Request $request)
    {
        $format = $request->get('format', 'excel');
        
        $officialQuery = OfficialFee::with(['feeType.category', 'country']);
        $this->applyCommonFilters($officialQuery, $request);
        $officialFees = $officialQuery->get();

        $attorneyQuery = AttorneyFee::with(['feeType.category', 'country']);
        $this->applyCommonFilters($attorneyQuery, $request);
        $attorneyFees = $attorneyQuery->get();

        if ($format === 'pdf') {
            return $this->exportCombinedPDF($officialFees, $attorneyFees, $request);
        }

        // Excel export
        $fileName = 'combined_fees_report_' . now()->format('Y-m-d_His') . '.xlsx';
        return Excel::download(
            new FeeReportExport(['official' => $officialFees, 'attorney' => $attorneyFees], 'combined'), 
            $fileName
        );
    }

    /**
     * Apply common filters to query
     */
    private function applyCommonFilters($query, Request $request)
    {
        // All selection criteria accept single or multiple values
        if ($request->filled('category_id')) {
            $categoryIds = (array) $request->category_id;
            $query->whereHas('feeType', function($q) use ($categoryIds) {
                $q->whereIn('category_id', $categoryIds);
            });
        }

        if ($request->filled('fee_type_id')) {
            $query->whereIn('fee_type_id', (array) $request->fee_type_id);
        }

        if ($request->filled('country_id')) {
            $query->whereIn('country_id', (array) $request->country_id);
        }

        if ($request->filled('status')) {
            $query->whereIn('status', (array) $request->status);
        }

        if ($request->filled('currency')) {
            $query->whereIn('currency', (array) $request->currency);
        }
    }

    /**
     * Get data availability information (AJAX endpoint)
     */
    public function getDataAvailability(Request $request)
    {
        $result = [
            'official_fees' => [],
            'attorney_fees' => [],
        ];

        // Get available countries for each category
        if ($request->filled('category_id')) {
            $result['official_fees']['countries'] = OfficialFee::whereHas('feeType', function($q) use ($request) {
                $q->where('category_id', $request->category_id);
            })->with('country')->get()->pluck('country.name', 'country_id')->unique();

            $result['attorney_fees']['countries'] = AttorneyFee::whereHas('feeType', function($q) use ($request) {
                $q->where('category_id', $request->category_id);
            })->with('country')->get()->pluck('country.name', 'country_id')->unique();
        }

        // Get available fee types for each category
        if ($request->filled('category_id')) {
            $result['official_fees']['fee_types'] = OfficialFee::whereHas('feeType', function($q) use ($request) {
                $q->where('category_id', $request->category_id);
            })->with('feeType')->get()->pluck('feeType.name', 'fee_type_id')->unique();

            $result['attorney_fees']['fee_types'] = AttorneyFee::whereHas('feeType', function($q) use ($request) {
                $q->where('category_id', $request->category_id);
            })->with('feeType')->get()->pluck('feeType.name', 'fee_type_id')->unique();
        }

        return response()->json($result);
    }

    /**
     * Calculate official fee statistics
     */
    private function calculateOfficialFeeStatistics($query)
    {
        $clone = clone $query;
        $fees = $clone->get();

        return [
            'total_fees' => $fees->count(),
            'total_countries' => $fees->pluck('country_id')->unique()->count(),
            'total_fee_types' => $fees->pluck('fee_type_id')->unique()->count(),
            'by_currency' => $fees->groupBy('currency')->map(function($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('base_amount'),
                    'avg_amount' => $group->avg('base_amount'),
                    'min_amount' => $group->min('base_amount'),
                    'max_amount' => $group->max('base_amount'),
                ];
            }),
            'by_status' => $fees->groupBy('status')->map->count(),
            'by_country' => $fees->groupBy('country.name')->map->count(),
        ];
    }

    /**
     * Calculate attorney fee statistics
     */
    private function calculateAttorneyFeeStatistics($query)
    {
        $clone = clone $query;
        $fees = $clone->get();

        return [
            'total_fees' => $fees->count(),
            'total_countries' => $fees->whereNotNull('country_id')->pluck('country_id')->unique()->count(),
            'total_fee_types' => $fees->pluck('fee_type_id')->unique()->count(),
            'by_currency' => $fees->groupBy('currency')->map(function($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('base_amount'),
                    'avg_amount' => $group->avg('base_amount'),
                    'min_amount' => $group->min('base_amount'),
                    'max_amount' => $group->max('base_amount'),
                ];
            }),
            'by_status' => $fees->groupBy('status')->map->count(),
            'by_service_tier' => $fees->groupBy('service_tier')->map->count(),
            'by_pricing_model' => $fees->groupBy('pricing_model')->map->count(),
        ];
    }

    /**
     * Group fees by country
     */
    private function groupFeesByCountry($officialFees, $attorneyFees)
    {
        $grouped = [];

        foreach ($officialFees as $fee) {
            $countryName = $fee->country->name ?? 'Global';
            if (!isset($grouped[$countryName])) {
                $grouped[$countryName] = ['official' => [], 'attorney' => []];
            }
            $grouped[$countryName]['official'][] = $fee;
        }

        foreach ($attorneyFees as $fee) {
            $countryName = $fee->country->name ?? 'Global';
            if (!isset($grouped[$countryName])) {
                $grouped[$countryName] = ['official' => [], 'attorney' => []];
            }
            $grouped[$countryName]['attorney'][] = $fee;
        }

        ksort($grouped);
        return $grouped;
    }

    /**
     * Group fees by category
     */
    private function groupFeesByCategory($officialFees, $attorneyFees)
    {
        $grouped = [];

        foreach ($officialFees as $fee) {
            $categoryName = $fee->feeType->category->name ?? 'Uncategorized';
            if (!isset($grouped[$categoryName])) {
                $grouped[$categoryName] = ['official' => [], 'attorney' => []];
            }
            $grouped[$categoryName]['official'][] = $fee;
        }

        foreach ($attorneyFees as $fee) {
            $categoryName = $fee->feeType->category->name ?? 'Uncategorized';
            if (!isset($grouped[$categoryName])) {
                $grouped[$categoryName] = ['official' => [], 'attorney' => []];
            }
            $grouped[$categoryName]['attorney'][] = $fee;
        }

        ksort($grouped);
        return $grouped;
    }

    /**
     * Export official fees to PDF
     */
    private function exportOfficialFeesPDF($fees, Request $request)
    {
        $statistics = [
            'total_fees' => $fees->count(),
            'total_countries' => $fees->pluck('country_id')->unique()->count(),
            'by_currency' => $fees->groupBy('currency')->map->count(),
        ];

        $pdf = PDF::loadView('feemanagement::reports.pdf.official-fees', [
            'fees' => $fees,
            'statistics' => $statistics,
            'filters' => $request->all(),
            'generatedAt' => now(),
        ]);

        $fileName = 'official_fees_report_' . now()->format('Y-m-d_His') . '.pdf';
        return $pdf->download($fileName);
    }

    /**
     * Export attorney fees to PDF
     */
    private function exportAttorneyFeesPDF($fees, Request $request)
    {
        $statistics = [
            'total_fees' => $fees->count(),
            'by_currency' => $fees->groupBy('currency')->map->count(),
            'by_service_tier' => $fees->groupBy('service_tier')->map->count(),
        ];

        $pdf = PDF::loadView('feemanagement::reports.pdf.attorney-fees', [
            'fees' => $fees,
            'statistics' => $statistics,
            'filters' => $request->all(),
            'generatedAt' => now(),
        ]);

        $fileName = 'attorney_fees_report_' . now()->format('Y-m-d_His') . '.pdf';
        return $pdf->download($fileName);
    }

    /**
     * Export combined report to PDF
     */
    private function exportCombinedPDF($officialFees, $attorneyFees, Request $request)
    {
        $pdf = PDF::loadView('feemanagement::reports.pdf.combined', [
            'officialFees' => $officialFees,
            'attorneyFees' => $attorneyFees,
            'filters' => $request->all(),
            'generatedAt' => now(),
        ]);

        $fileName = 'combined_fees_report_' . now()->format('Y-m-d_His') . '.pdf';
        return $pdf->download($fileName);
    }
}

