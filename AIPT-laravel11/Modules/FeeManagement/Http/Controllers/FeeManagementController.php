<?php

namespace Modules\FeeManagement\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;
use Modules\FeeManagement\Entities\FeeSchedule;
use Modules\FeeManagement\Entities\FeeApplication;
use Modules\FeeManagement\Services\FeeHistoryService;
use Illuminate\Support\Facades\DB;

class FeeManagementController extends Controller
{
    /**
     * Restrict actions based on Fee Management permissions.
     */
    public function __construct()
    {
        $this->middleware('permission:feemanagement-dashboard-view', ['only' => ['index', 'search']]);
        $this->middleware('permission:feemanagement-official-approve|feemanagement-attorney-approve', ['only' => ['pendingApprovals']]);
        $this->middleware('permission:feemanagement-reports-view', ['only' => ['reports', 'searchReport', 'advancedSearch']]);
        $this->middleware('permission:feemanagement-feetype-list', ['only' => ['countryActions']]);
    }

    /**
     * Display the fee management dashboard.
     *
     * @return Response
     */
    public function index()
    {
        try {
            // Get statistics
            $stats = [
                'total_categories' => FeeCategory::count(),
                'active_categories' => FeeCategory::active()->count(),
                'total_fee_types' => FeeType::count(),
                'active_fee_types' => FeeType::active()->count(),
                'total_official_fees' => OfficialFee::count(),
                'current_official_fees' => OfficialFee::current()->count(),
                'total_attorney_fees' => AttorneyFee::count(),
                'current_attorney_fees' => AttorneyFee::current()->count(),
                'total_schedules' => FeeSchedule::count(),
                'active_schedules' => FeeSchedule::active()->count(),
                'pending_approvals' => $this->getPendingApprovalsCount(),
            ];

            // Get recent activities
            $recentHistory = FeeHistoryService::getRecentHistory(20);

            // Get fees expiring soon
            $expiringOfficialFees = OfficialFee::active()
                ->whereNotNull('effective_to')
                ->whereDate('effective_to', '>=', now())
                ->whereDate('effective_to', '<=', now()->addDays(30))
                ->with(['feeType.category', 'country'])
                ->orderBy('effective_to')
                ->limit(10)
                ->get();

            $expiringAttorneyFees = AttorneyFee::active()
                ->whereNotNull('effective_to')
                ->whereDate('effective_to', '>=', now())
                ->whereDate('effective_to', '<=', now()->addDays(30))
                ->with(['feeType.category', 'country'])
                ->orderBy('effective_to')
                ->limit(10)
                ->get();

            // Get fee categories with counts
            $categories = FeeCategory::active()
                ->withCount(['feeTypes', 'activeFeeTypes'])
                ->ordered()
                ->get();

            // Currency distribution
            $currencyDistribution = [
                'official' => OfficialFee::active()
                    ->select('currency', DB::raw('count(*) as count'))
                    ->groupBy('currency')
                    ->pluck('count', 'currency'),
                'attorney' => AttorneyFee::active()
                    ->select('currency', DB::raw('count(*) as count'))
                    ->groupBy('currency')
                    ->pluck('count', 'currency'),
            ];

            return view('feemanagement::index', compact(
                'stats',
                'recentHistory',
                'expiringOfficialFees',
                'expiringAttorneyFees',
                'categories',
                'currencyDistribution'
            ));

        } catch (\Exception $e) {
            \Log::error('Error loading fee management dashboard: ' . $e->getMessage());
            
            return view('feemanagement::index')
                ->with('error', 'Failed to load dashboard data.');
        }
    }

    /**
     * Search fees across all types.
     */
    public function search(Request $request)
    {
        $request->validate([
            'query' => 'required|string|min:2|max:255',
            'type' => 'nullable|in:official,attorney,all'
        ]);

        try {
            $query = $request->input('query');
            $type = $request->input('type', 'all');

            $results = [
                'official_fees' => collect(),
                'attorney_fees' => collect(),
            ];

            if (in_array($type, ['official', 'all'])) {
                $results['official_fees'] = OfficialFee::with(['feeType.category', 'country'])
                    ->where(function($q) use ($query) {
                        $q->where('official_body', 'like', "%{$query}%")
                          ->orWhere('reference_number', 'like', "%{$query}%")
                          ->orWhere('notes', 'like', "%{$query}%")
                          ->orWhereHas('feeType', function($subQ) use ($query) {
                              $subQ->where('name', 'like', "%{$query}%");
                          });
                    })
                    ->current()
                    ->limit(20)
                    ->get();
            }

            if (in_array($type, ['attorney', 'all'])) {
                $results['attorney_fees'] = AttorneyFee::with(['feeType.category', 'country'])
                    ->where(function($q) use ($query) {
                        $q->where('service_tier', 'like', "%{$query}%")
                          ->orWhere('description', 'like', "%{$query}%")
                          ->orWhereHas('feeType', function($subQ) use ($query) {
                              $subQ->where('name', 'like', "%{$query}%");
                          });
                    })
                    ->current()
                    ->limit(20)
                    ->get();
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'data' => $results
                ]);
            }

            return view('feemanagement::search-results', compact('results', 'query', 'type'));

        } catch (\Exception $e) {
            \Log::error('Error searching fees: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to search fees.'
                ], 500);
            }

            return back()
                ->with('error', 'An error occurred while searching fees.')
                ->withInput();
        }
    }

    /**
     * Get count of pending approvals.
     */
    private function getPendingApprovalsCount()
    {
        $officialPending = OfficialFee::where('status', 'draft')
            ->whereNull('approved_at')
            ->count();

        $attorneyPending = AttorneyFee::where('status', 'draft')
            ->whereNull('approved_at')
            ->count();

        return $officialPending + $attorneyPending;
    }

    /**
     * Get pending approvals page.
     */
    public function pendingApprovals()
    {
        $officialFees = OfficialFee::where('status', 'draft')
            ->whereNull('approved_at')
            ->with(['feeType.category', 'country', 'creator'])
            ->latest()
            ->get();

        $attorneyFees = AttorneyFee::where('status', 'draft')
            ->whereNull('approved_at')
            ->with(['feeType.category', 'country', 'creator'])
            ->latest()
            ->get();

        return view('feemanagement::pending-approvals', compact('officialFees', 'attorneyFees'));
    }

    /**
     * Show reports page.
     */
    public function reports()
    {
        return view('feemanagement::reports');
    }

// public function searchReport()
// {
//     // $countries = DB::table('countries')->pluck('country_name', 'id');
//     // $categories = DB::table('fee_categories')->pluck('category_name', 'id');
//     // $services = DB::table('fee_types')->pluck('service_name', 'id');

//     // ممكن ما نحتاجش attorney_fees أو official_fees هنا لأنهم جزء من النتائج وليس من الفلاتر
//     return view('feemanagement::reports.advanced_search');
// }

// public function advancedSearch(Request $request)
// {
//     $country_id  = $request->input('country_id');
//     $category_id = $request->input('category_id');
//     $service_id  = $request->input('service_id');
//     $fee_type    = $request->input('fee_type'); // official / attorney / both

//     // 🏛️ Official Fees Query
//     $officialFees = DB::table('official_fees as o')
//         ->leftJoin('pt_countries as c', 'c.id', '=', 'o.country_id')
//         ->leftJoin('fee_types as s', 's.id', '=', 'o.fee_type_id')
//         ->leftJoin('fee_categories as cat', 'cat.id', '=', 's.category_id')
//         ->select(
//             DB::raw("o.id as id"),
//             DB::raw("COALESCE(c.name, '— No Country —') as country"),
//             DB::raw("COALESCE(cat.name, '— No Category —') as category"),
//             DB::raw("COALESCE(s.name, '— No Service —') as service"),
//             DB::raw("o.base_amount as amount"),
//             DB::raw("o.currency as currency"),
//             DB::raw("o.status as status"),
//             DB::raw("'Official' as fee_type")
//         )
//         // No classification filter - show all fee types
//         ->when($country_id, fn($q) => $q->where('o.country_id', $country_id))
//         ->when($category_id, fn($q) => $q->where('cat.id', $category_id))
//         ->when($service_id, fn($q) => $q->where('s.id', $service_id));

//     // ⚖️ Attorney Fees Query
//     $attorneyFees = DB::table('attorney_fees as a')
//         ->leftJoin('pt_countries as c', 'c.id', '=', 'a.country_id')
//         ->leftJoin('fee_types as s', 's.id', '=', 'a.fee_type_id')
//         ->leftJoin('fee_categories as cat', 'cat.id', '=', 's.category_id')
//         ->select(
//             DB::raw("a.id as id"),
//             DB::raw("COALESCE(c.name, '— No Country —') as country"),
//             DB::raw("COALESCE(cat.name, '— No Category —') as category"),
//             DB::raw("COALESCE(s.name, '— No Service —') as service"),
//             DB::raw("a.base_amount as amount"),
//             DB::raw("a.currency as currency"),
//             DB::raw("a.status as status"),
//             DB::raw("'Attorney' as fee_type")
//         )
//         // No classification filter - show all fee types
//         ->when($country_id, fn($q) => $q->where('a.country_id', $country_id))
//         ->when($category_id, fn($q) => $q->where('cat.id', $category_id))
//         ->when($service_id, fn($q) => $q->where('s.id', $service_id));

//     // ⚙️ دمج النتائج حسب نوع الرسوم
//     if ($fee_type === 'official') {
//         $results = $officialFees->get();
//     } elseif ($fee_type === 'attorney') {
//         $results = $attorneyFees->get();
//     } else {
//         $unionQuery = $officialFees->unionAll($attorneyFees);
//         $results = DB::table(DB::raw("({$unionQuery->toSql()}) as combined"))
//             ->mergeBindings($unionQuery)
//             ->get();
//     }

//     return response()->json([
//         'status' => $results->count() > 0,
//         'data'   => $results
//     ]);
// }

public function searchReport(Request $request)
{
    return view('feemanagement::reports.advanced_search', [
        'prefill_country'  => $request->country_id,
        'prefill_category' => $request->category_id,
        'prefill_service'  => $request->service_id,
    ]);
}



public function advancedSearch(Request $request)
{
    $country_id  = $request->input('country_id');
    $category_id = $request->input('category_id');
    $service_id  = $request->input('service_id');
    $fee_type    = $request->input('fee_type');

    $officialFees = DB::table('official_fees as o')
        ->leftJoin('pt_countries as c', 'c.id', '=', 'o.country_id')
        ->leftJoin('fee_types as s', 's.id', '=', 'o.fee_type_id')
        ->leftJoin('fee_categories as cat', 'cat.id', '=', 's.category_id')
        ->select(
            DB::raw("o.id as id"),
            DB::raw("c.name as country"),
            DB::raw("cat.name as category"),
            DB::raw("s.name as service"),
            DB::raw("o.base_amount as amount"),
            DB::raw("o.currency as currency"),
            DB::raw("'Official' as fee_type")
        )
        ->when($country_id, fn($q) => $q->where('o.country_id', $country_id))
        ->when($category_id, fn($q) => $q->where('cat.id', $category_id))
        ->when($service_id, fn($q) => $q->where('s.id', $service_id));

    $attorneyFees = DB::table('attorney_fees as a')
        ->leftJoin('pt_countries as c', 'c.id', '=', 'a.country_id')
        ->leftJoin('fee_types as s', 's.id', '=', 'a.fee_type_id')
        ->leftJoin('fee_categories as cat', 'cat.id', '=', 's.category_id')
        ->select(
            DB::raw("a.id as id"),
            DB::raw("c.name as country"),
            DB::raw("cat.name as category"),
            DB::raw("s.name as service"),
            DB::raw("a.base_amount as amount"),
            DB::raw("a.currency as currency"),
            DB::raw("'Attorney' as fee_type")
        )
        ->when($country_id, fn($q) => $q->where('a.country_id', $country_id))
        ->when($category_id, fn($q) => $q->where('cat.id', $category_id))
        ->when($service_id, fn($q) => $q->where('s.id', $service_id));

    if ($fee_type === 'official') {
        $results = $officialFees->get();
    } elseif ($fee_type === 'attorney') {
        $results = $attorneyFees->get();
    } else {
        $results = $officialFees->unionAll($attorneyFees)->get();
    }

    return response()->json([
        'status' => $results->count() > 0,
        'data' => $results
    ]);
}

public function countryActions(Request $request)
{
    $query = DB::table('pt_countries as c')
        ->leftJoin('official_fees as o', 'c.id', '=', 'o.country_id')
        ->select(
            'c.id',
            'c.name',
            DB::raw('COUNT(o.id) as total_actions')
        )
        ->groupBy('c.id', 'c.name');

    // 🔎 SEARCH FIX
    if ($request->filled('search')) {
        $query->where('c.name', 'like', '%' . $request->search . '%');
    }

    $data = $query
        ->orderByDesc('total_actions')
        ->get();

    return view('feemanagement::fee-types.country_actions', compact('data'));
}




}
