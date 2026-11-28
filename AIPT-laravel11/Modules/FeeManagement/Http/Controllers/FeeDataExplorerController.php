<?php

namespace Modules\FeeManagement\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;

class FeeDataExplorerController extends Controller
{
    /**
     * Restrict actions based on Fee Management permissions.
     */
    public function __construct()
    {
        $this->middleware('permission:feemanagement-reports-view', ['only' => ['index', 'getAvailableOptions']]);
    }

    /**
     * Display data explorer
     */
    public function index()
    {
        // Get comprehensive data availability
        $dataAvailability = $this->getDataAvailability();

        return view('feemanagement::reports.data-explorer', compact('dataAvailability'));
    }

    /**
     * Get data availability information
     */
    public function getDataAvailability()
    {
        $availability = [];

        // Official Fees Analysis
        $officialFees = OfficialFee::with(['feeType.category', 'country'])->get();
        
        $availability['official'] = [
            'total' => $officialFees->count(),
            'by_country' => $officialFees->groupBy(function($f) {
                return $f->country->name ?? 'Global';
            })->map(function($group, $countryName) {
                return [
                    'country_name' => $countryName,
                    'country_id' => $group->first()->country_id,
                    'count' => $group->count(),
                    'categories' => $group->groupBy(function($f) {
                        return $f->feeType->category->name ?? 'Unknown';
                    })->map->count(),
                    'fee_types' => $group->groupBy(function($f) {
                        return $f->feeType->name ?? 'Unknown';
                    })->map->count(),
                ];
            })->sortByDesc('count'),
            
            'by_category' => $officialFees->groupBy(function($f) {
                return $f->feeType->category->name ?? 'Unknown';
            })->map(function($group, $categoryName) {
                return [
                    'category_name' => $categoryName,
                    'category_id' => $group->first()->feeType->category_id ?? null,
                    'count' => $group->count(),
                    'countries' => $group->groupBy(function($f) {
                        return $f->country->name ?? 'Global';
                    })->map->count(),
                ];
            })->sortByDesc('count'),
            
            'by_fee_type' => $officialFees->groupBy(function($f) {
                return $f->feeType->name ?? 'Unknown';
            })->map(function($group, $typeName) {
                return [
                    'fee_type_name' => $typeName,
                    'fee_type_id' => $group->first()->fee_type_id,
                    'category' => $group->first()->feeType->category->name ?? 'Unknown',
                    'count' => $group->count(),
                ];
            })->sortByDesc('count'),

            'by_currency' => $officialFees->groupBy('currency')->map(function($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('base_amount'),
                    'avg_amount' => round($group->avg('base_amount'), 2),
                ];
            }),
        ];

        // Attorney Fees Analysis
        $attorneyFees = AttorneyFee::with(['feeType.category', 'country'])->get();
        
        $availability['attorney'] = [
            'total' => $attorneyFees->count(),
            'by_country' => $attorneyFees->groupBy(function($f) {
                return $f->country->name ?? 'Global';
            })->map(function($group, $countryName) {
                return [
                    'country_name' => $countryName,
                    'country_id' => $group->first()->country_id,
                    'count' => $group->count(),
                ];
            })->sortByDesc('count'),
            
            'by_category' => $attorneyFees->groupBy(function($f) {
                return $f->feeType->category->name ?? 'Unknown';
            })->map->count()->sortDesc(),
            
            'by_service_tier' => $attorneyFees->groupBy('service_tier')->map->count()->sortDesc(),
            
            'by_pricing_model' => $attorneyFees->groupBy('pricing_model')->map->count()->sortDesc(),
        ];

        // Combination Matrix
        $availability['combinations'] = $this->getCombinationMatrix($officialFees, $attorneyFees);

        return $availability;
    }

    /**
     * Get combination matrix showing which combinations have data
     */
    private function getCombinationMatrix($officialFees, $attorneyFees)
    {
        $matrix = [];

        // For each category, show which countries have data
        $categories = FeeCategory::where('is_active', true)->get();
        
        foreach ($categories as $category) {
            $officialCountries = $officialFees->filter(function($f) use ($category) {
                return $f->feeType->category_id == $category->id;
            })->pluck('country.name', 'country_id')->unique()->filter();

            $attorneyCountries = $attorneyFees->filter(function($f) use ($category) {
                return $f->feeType->category_id == $category->id;
            })->pluck('country.name', 'country_id')->unique()->filter();

            if ($officialCountries->count() > 0 || $attorneyCountries->count() > 0) {
                $matrix[$category->name] = [
                    'category_id' => $category->id,
                    'official_countries' => $officialCountries,
                    'attorney_countries' => $attorneyCountries,
                ];
            }
        }

        return $matrix;
    }

    /**
     * AJAX endpoint to get available options based on current filters
     */
    public function getAvailableOptions(Request $request)
    {
        $result = [];

        // If category is selected, get available countries and fee types
        if ($request->filled('category_id')) {
            $result['countries'] = OfficialFee::whereHas('feeType', function($q) use ($request) {
                $q->where('category_id', $request->category_id);
            })->with('country')
            ->get()
            ->pluck('country.name', 'country_id')
            ->unique()
            ->sort();

            // Get fee types for both official and attorney (all types)
            $result['fee_types'] = FeeType::where('category_id', $request->category_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id');
        }

        // If country is selected, get available categories
        if ($request->filled('country_id')) {
            $result['categories'] = OfficialFee::where('country_id', $request->country_id)
                ->with('feeType.category')
                ->get()
                ->pluck('feeType.category.name', 'feeType.category_id')
                ->unique()
                ->sort();
        }

        return response()->json($result);
    }
}

