<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;


/*
|--------------------------------------------------------------------------
| API Routes for Litigation Module
|--------------------------------------------------------------------------
|
| These routes are for external access, specifically TeamWatch read-only access
| to trademarks created from litigation cases.
|
*/

Route::middleware(['auth:sanctum'])->prefix('litigation')->group(function () {
    
    /**
     * TeamWatch Read-Only API Routes
     * Access restricted to TeamWatch department (department_id = 7) or System Admin
     */
    Route::prefix('teamwatch')->middleware(['teamwatch.access'])->group(function () {
        
        /**
         * Search trademarks created from litigation cases
         * GET /api/litigation/teamwatch/trademarks/search
         * Query params: q (search term), page, per_page
         */
        Route::get('/trademarks/search', function (Request $request) {
            try {
                $query = DB::table('trade_mark_tickets as tm')
                    ->leftJoin('li_cases_ids as lci', 'tm.id', '=', 'lci.id_tkt')
                    ->leftJoin('li_cases as lc', 'lci.case_id', '=', 'lc.id')
                    ->leftJoin('clients as c', 'tm.client_id', '=', 'c.id')
                    ->leftJoin('countries as co', 'tm.country_id', '=', 'co.id')
                    ->whereNull('tm.deleted_at')
                    ->whereNull('lc.deleted_at')
                    ->whereNotNull('lci.id_tkt') // Only trademarks linked to cases
                    ->where('lci.type', '=', 2) // Type 2 = Trademark
                    ->select(
                        'tm.id',
                        'tm.aiptref',
                        'tm.trademark_name',
                        'tm.filing_no',
                        'tm.filing_date',
                        'tm.class',
                        'tm.img_paths',
                        'c.client_name',
                        'co.country_name',
                        'lc.id as case_id',
                        'lc.title as case_title',
                        'lc.aiptref as case_aiptref'
                    );
                
                // Search functionality
                if ($request->has('q') && !empty($request->q)) {
                    $searchTerm = $request->q;
                    $query->where(function($q) use ($searchTerm) {
                        $q->where('tm.trademark_name', 'like', "%{$searchTerm}%")
                          ->orWhere('tm.aiptref', 'like', "%{$searchTerm}%")
                          ->orWhere('tm.filing_no', 'like', "%{$searchTerm}%")
                          ->orWhere('c.client_name', 'like', "%{$searchTerm}%");
                    });
                }
                
                // Filter by case AIPTREF
                if ($request->has('case_aiptref')) {
                    $query->where('lc.aiptref', $request->case_aiptref);
                }
                
                // Filter by country
                if ($request->has('country_id')) {
                    $query->where('tm.country_id', $request->country_id);
                }
                
                // Filter by client
                if ($request->has('client_id')) {
                    $query->where('tm.client_id', $request->client_id);
                }
                
                // Order by
                $sortable = ['tm.created_at', 'tm.aiptref', 'tm.trademark_name', 'tm.filing_no', 'tm.filing_date', 'tm.class',
                    'c.client_name', 'co.country_name', 'lc.aiptref', 'lc.title'];
                $orderBy = in_array($request->get('order_by'), $sortable, true) ? $request->get('order_by', 'tm.created_at') : 'tm.created_at';
                $orderDir = in_array($request->get('order_dir'), ['asc', 'desc'], true) ? $request->get('order_dir', 'desc') : 'desc';
                $query->orderBy($orderBy, $orderDir);
                
                // Pagination
                $perPage = $request->get('per_page', 15);
                $trademarks = $query->paginate($perPage);
                
                return response()->json([
                    'success' => true,
                    'data' => $trademarks->items(),
                    'pagination' => [
                        'current_page' => $trademarks->currentPage(),
                        'last_page' => $trademarks->lastPage(),
                        'per_page' => $trademarks->perPage(),
                        'total' => $trademarks->total(),
                    ]
                ]);
                
            } catch (\Exception $e) {
                $ref = strtoupper(Str::random(8));
                Log::error('TeamWatch API: failed to search trademarks', [
                    'ref' => $ref,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile() . ':' . $e->getLine(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => "Failed to search trademarks. Please try again or contact support (ref: $ref)."
                ], 500);
            }

        });
        
        /**
         * Get trademark details by ID
         * GET /api/litigation/teamwatch/trademarks/{id}
         */
        Route::get('/trademarks/{id}', function ($id) {
            try {
                $trademark = DB::table('trade_mark_tickets as tm')
                    ->leftJoin('li_cases_ids as lci', 'tm.id', '=', 'lci.id_tkt')
                    ->leftJoin('li_cases as lc', 'lci.case_id', '=', 'lc.id')
                    ->leftJoin('clients as c', 'tm.client_id', '=', 'c.id')
                    ->leftJoin('countries as co', 'tm.country_id', '=', 'co.id')
                    ->leftJoin('associates as a', 'tm.associate_id', '=', 'a.id')
                    ->leftJoin('methodes as m', 'tm.methode_id', '=', 'm.id')
                    ->leftJoin('procedures as p', 'tm.procedure_id', '=', 'p.id')
                    ->where('tm.id', $id)
                    ->whereNull('tm.deleted_at')
                    ->whereNotNull('lci.id_tkt') // Only trademarks linked to cases
                    ->where('lci.type', '=', 2) // Type 2 = Trademark
                    ->select(
                        'tm.*',
                        'c.client_name',
                        'co.country_name',
                        'a.associate_name',
                        'm._methode_name as status_name',
                        'm.color as status_color',
                        'p.procedure_name',
                        'lc.id as case_id',
                        'lc.title as case_title',
                        'lc.aiptref as case_aiptref',
                        'lc.case_number'
                    )
                    ->first();
                
                if (!$trademark) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Trademark not found or not linked to a litigation case'
                    ], 404);
                }
                
                return response()->json([
                    'success' => true,
                    'data' => $trademark
                ]);
                
            } catch (\Exception $e) {
                $ref = strtoupper(Str::random(8));
                Log::error('TeamWatch API: failed to retrieve trademark', [
                    'ref' => $ref,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile() . ':' . $e->getLine(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => "Failed to retrieve trademark. Please try again or contact support (ref: $ref)."
                ], 500);
            }
        });
        
        /**
         * Get all trademarks for a specific case
         * GET /api/litigation/teamwatch/cases/{case_id}/trademarks
         */
        Route::get('/cases/{case_id}/trademarks', function ($case_id) {
            try {
                $trademarks = DB::table('trade_mark_tickets as tm')
                    ->join('li_cases_ids as lci', 'tm.id', '=', 'lci.id_tkt')
                    ->leftJoin('clients as c', 'tm.client_id', '=', 'c.id')
                    ->leftJoin('countries as co', 'tm.country_id', '=', 'co.id')
                    ->where('lci.case_id', $case_id)
                    ->where('lci.type', '=', 2) // Type 2 = Trademark
                    ->whereNull('tm.deleted_at')
                    ->select(
                        'tm.id',
                        'tm.aiptref',
                        'tm.trademark_name',
                        'tm.filing_no',
                        'tm.filing_date',
                        'tm.class',
                        'tm.img_paths',
                        'c.client_name',
                        'co.country_name'
                    )
                    ->get();
                
                return response()->json([
                    'success' => true,
                    'data' => $trademarks
                ]);
                
            } catch (\Exception $e) {
                $ref = strtoupper(Str::random(8));
                Log::error('TeamWatch API: failed to retrieve case trademarks', [
                    'ref' => $ref,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile() . ':' . $e->getLine(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => "Failed to retrieve trademarks. Please try again or contact support (ref: $ref)."
                ], 500);
            }
        });
        
        /**
         * Get summary statistics of linked trademarks
         * GET /api/litigation/teamwatch/trademarks/summary
         */
        Route::get('/trademarks/summary', function () {
            try {
                $totalTrademarks = DB::table('trade_mark_tickets as tm')
                    ->join('li_cases_ids as lci', 'tm.id', '=', 'lci.id_tkt')
                    ->whereNull('tm.deleted_at')
                    ->where('lci.type', '=', 2)
                    ->count();
                
                $totalCases = DB::table('li_cases_ids')
                    ->where('type', '=', 2)
                    ->distinct('case_id')
                    ->count('case_id');
                
                $trademarksByCountry = DB::table('trade_mark_tickets as tm')
                    ->join('li_cases_ids as lci', 'tm.id', '=', 'lci.id_tkt')
                    ->leftJoin('countries as co', 'tm.country_id', '=', 'co.id')
                    ->whereNull('tm.deleted_at')
                    ->where('lci.type', '=', 2)
                    ->select('co.country_name', DB::raw('count(*) as count'))
                    ->groupBy('co.country_name')
                    ->orderBy('count', 'desc')
                    ->limit(10)
                    ->get();
                
                $recentTrademarks = DB::table('trade_mark_tickets as tm')
                    ->join('li_cases_ids as lci', 'tm.id', '=', 'lci.id_tkt')
                    ->leftJoin('li_cases as lc', 'lci.case_id', '=', 'lc.id')
                    ->whereNull('tm.deleted_at')
                    ->where('lci.type', '=', 2)
                    ->whereNull('lc.deleted_at')
                    ->select('tm.id', 'tm.trademark_name', 'tm.aiptref', 'lc.title as case_title', 'tm.created_at')
                    ->orderBy('tm.created_at', 'desc')
                    ->limit(10)
                    ->get();
                
                return response()->json([
                    'success' => true,
                    'data' => [
                        'total_trademarks' => $totalTrademarks,
                        'total_cases_with_trademarks' => $totalCases,
                        'trademarks_by_country' => $trademarksByCountry,
                        'recent_trademarks' => $recentTrademarks
                    ]
                ]);
                
            } catch (\Exception $e) {
                $ref = strtoupper(Str::random(8));
                Log::error('TeamWatch API: failed to retrieve summary', [
                    'ref' => $ref,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile() . ':' . $e->getLine(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => "Failed to retrieve summary. Please try again or contact support (ref: $ref)."
                ], 500);
            }
        });
        
        /**
         * Get cases with their linked trademarks
         * GET /api/litigation/teamwatch/cases/with-trademarks
         * Query params: page, per_page
         */
        Route::get('/cases/with-trademarks', function (Request $request) {
            try {
                $query = DB::table('li_cases as lc')
                    ->join('li_cases_ids as lci', 'lc.id', '=', 'lci.case_id')
                    ->join('trade_mark_tickets as tm', 'lci.id_tkt', '=', 'tm.id')
                    ->leftJoin('li_clients as c', 'lc.client_id', '=', 'c.id')
                    ->where('lci.type', '=', 2)
                    ->whereNull('tm.deleted_at')
                    ->whereNull('lc.deleted_at')
                    ->select(
                        'lc.id as case_id',
                        'lc.aiptref as case_aiptref',
                        'lc.title as case_title',
                        'lc.case_number',
                        'c.client_name',
                        DB::raw('COUNT(DISTINCT tm.id) as trademark_count'),
                        DB::raw('GROUP_CONCAT(DISTINCT tm.trademark_name SEPARATOR ", ") as trademark_names')
                    )
                    ->groupBy('lc.id', 'lc.aiptref', 'lc.title', 'lc.case_number', 'c.client_name');
                
                // Filter by case AIPTREF
                if ($request->has('case_aiptref')) {
                    $query->where('lc.aiptref', 'like', "%{$request->case_aiptref}%");
                }
                
                // Filter by client
                if ($request->has('client_id')) {
                    $query->where('lc.client_id', $request->client_id);
                }
                
                // Order by
                $sortable = ['lc.created_at', 'lc.aiptref', 'lc.title', 'lc.case_number', 'c.client_name', 'trademark_count'];
                $orderBy = in_array($request->get('order_by'), $sortable, true) ? $request->get('order_by', 'lc.created_at') : 'lc.created_at';
                $orderDir = in_array($request->get('order_dir'), ['asc', 'desc'], true) ? $request->get('order_dir', 'desc') : 'desc';
                $query->orderBy($orderBy, $orderDir);
                
                // Pagination
                $perPage = $request->get('per_page', 15);
                $cases = $query->paginate($perPage);
                
                return response()->json([
                    'success' => true,
                    'data' => $cases->items(),
                    'pagination' => [
                        'current_page' => $cases->currentPage(),
                        'last_page' => $cases->lastPage(),
                        'per_page' => $cases->perPage(),
                        'total' => $cases->total(),
                    ]
                ]);
                
            } catch (\Exception $e) {
                $ref = strtoupper(Str::random(8));
                Log::error('TeamWatch API: failed to retrieve cases with trademarks', [
                    'ref' => $ref,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile() . ':' . $e->getLine(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => "Failed to retrieve cases. Please try again or contact support (ref: $ref)."
                ], 500);
            }
        });
    });
});
