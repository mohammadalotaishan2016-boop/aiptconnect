<?php

namespace Modules\Litigation\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use DB;
use App\Models\TradeMarkTicket;
use Illuminate\Support\Facades\Log;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiClient;
use Modules\Litigation\Entities\LiDocument;
use Modules\Litigation\Entities\LiCourtHearing;
use Modules\Litigation\Entities\LiRequests;
use Modules\Litigation\Entities\LiProcedure;
use Modules\Litigation\Entities\LiMethode;
use Modules\Litigation\Entities\LiCountry;
use Modules\Litigation\Entities\LiAssociate;
use Modules\Litigation\Entities\TypeClient;
use App\Models\User;
use Modules\Litigation\Services\CaseAuditService; 
use Modules\Litigation\Services\ReportFilter;



class ReportsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-reports-tm-request', ['only' => ['tm_request_report']]);
        $this->middleware('permission:litigation-reports-tm-report', ['only' => ['tm_report']]);
        $this->middleware('permission:litigation-reports-pt-request', ['only' => ['pt_request_report']]);
        $this->middleware('permission:litigation-reports-pt-report', ['only' => ['pt_report']]);
        $this->middleware('permission:litigation-reports-procedure-request', ['only' => ['procedure_request_report']]);
        $this->middleware('permission:litigation-reports-procedure-report', ['only' => ['procedure_report']]);
        $this->middleware('permission:litigation-reports-procedure-done', ['only' => ['procedureDone']]);
        $this->middleware('permission:litigation-dashboard-view', ['only' => ['statistics']]);
        $this->middleware('permission:litigation-reports-cases-select', ['only' => ['select']]);
        $this->middleware('permission:litigation-reports-cases-result', ['only' => ['result']]);
        $this->middleware('teamwatch.access', ['only' => ['teamwatchTrademarksSummary']]);
    }

    /*
     * index / create / store / show / edit / update / destroy below are the empty module scaffold.
     * They are not routed (Routes/web.php does not map them), so they are unreachable and need no
     * permission middleware.
     */

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return view('litigation::index');
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('litigation::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('litigation::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('litigation::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }

    public function tm_request_report()
    {
        // the Country filter of the form (trade_mark_tickets.country_id points to countries)
        $countries = DB::table('countries')->whereNull('deleted_at')->orderBy('country_name')->get(['id', 'country_name']);

        return view('litigation::reports.tm_view', compact('countries'));
    }

    /**
     * Show the next procedure date report form
     */
    public function procedure_request_report()
    {
        $countries = DB::table('li_countries')->get(['id','name']);
        $clients = DB::table('li_clients')->get(['id','client_name']);
        $methodes = DB::table('li_methodes')->get(['id','_methode_name']);
        $users = User::withTrashed()->litigationAttorneys()->get(['id','name']);
        $procedures = DB::table('li_procedures')->get(['id','procedure_name']);
        
        return view('litigation::reports.procedure_view', compact('countries','clients','methodes','users','procedures'));
    }

    /**
     * Generate the next procedure date report
     */
    public function procedure_report(Request $request)
    {
        $query = DB::table('li_cases as c')
            ->leftJoin('li_procedures as p', 'c.procedure_id', '=', 'p.id')
            ->leftJoin('li_clients as cl', 'c.client_id', '=', 'cl.id')
            ->leftJoin('users as u', 'c.attorney_id', '=', 'u.id')
            ->leftJoin('li_countries as co', 'c.country_id', '=', 'co.id')
            ->leftJoin('li_methodes as m', 'c.methode_id', '=', 'm.id')
            ->whereNotNull('c.next_procedure_date')
            ->whereNotNull('c.procedure_id')
            ->whereNull('c.deleted_at')
            ->where('c.next_procedure_date', '!=', '0000-00-00 00:00:00')
            ->where('c.next_procedure_date', '!=', '')
            ->where('c.next_procedure_date', '>', '1900-01-01')
            ->select(
                'c.id',
                'c.aiptref',
                'c.case_number',
                'c.title',
                'c.next_procedure_date',
                'c.filing_date',
                'c.closing_date',
                'c.img_path',
                'p.procedure_name',
                'cl.client_name',
                'u.name as attorney_name',
                'co.name as country_name',
                'm._methode_name as status_name',
                'm.color as status_color'
            );

        // Apply filters
        (new ReportFilter([
            'country' => 'c.country_id',
            'methode' => 'c.methode_id',
            'client' => 'c.client_id',
            'user' => 'c.attorney_id',
            'procedure' => 'c.procedure_id',
            'date' => 'c.next_procedure_date',
            'created' => 'c.created_at',
        ], ['1' => 'c.title', '2' => 'c.aiptref', '3' => 'c.case_number'], '1'))->apply($query, $request);

        
        // Order by next procedure date
        $query->orderBy('c.next_procedure_date', 'asc');
        
        // Get count before pagination
        $count = $query->count();
        $cases = $query->paginate(20)->withQueryString();
        
        // Get filter values for display
        $filterValues = [
            'country' => $request->countries ? DB::table('li_countries')->where('id', $request->countries)->value('name') : null,
            'status' => $request->methodes ? DB::table('li_methodes')->where('id', $request->methodes)->value('_methode_name') : null,
            'client' => $request->clients ? DB::table('li_clients')->where('id', $request->clients)->value('client_name') : null,
            'user' => $request->users ? DB::table('users')->where('id', $request->users)->value('name') : null,
            'procedure' => $request->procedures ? DB::table('li_procedures')->where('id', $request->procedures)->value('procedure_name') : null,
        ];
        
        // Log the request for debugging
        Log::info('procedure report: ' . auth()->user()->name);
        Log::info('Query SQL: ' . $query->toSql());
        Log::info('Total count: ' . $count);
        
        return view('litigation::reports.procedure_result', compact('cases', 'count', 'filterValues'))
            ->with('i', (request()->input('page', 1) - 1) * 20);
    }

    /**
     * Mark procedure as done
     */
    public function procedureDone($id)
    {
        try {
            // Get the case
            $case = DB::table('li_cases')
                ->where('id', (int)$id)
                ->whereNull('deleted_at')
                ->first(['id', 'next_procedure_date', 'procedure_id']);
            
            if (!$case) {
                return redirect()->back()->with('error', 'Case not found');
            }
            
            // Get procedure name for the note
            $procedureName = DB::table('li_procedures')
                ->where('id', $case->procedure_id)
                ->value('procedure_name');
            
            // Update the case - clear the next procedure date and procedure_id
            DB::table('li_cases')
                ->where('id', (int)$id)
                ->update([
                    'next_procedure_date' => null,
                    'procedure_id' => null,
                    'updated_at' => \Carbon\Carbon::now(),
                ]);
            
            // Add a note
            DB::table('li_case_note')->insert([
                'case_id' => $id,
                'added_by' => auth()->user()->id,
                'note' => auth()->user()->name . ' marked the procedure "' . ($procedureName ?? 'Unknown') . '" as done at ' . \Carbon\Carbon::now()->format('Y-m-d H:i:s'),
                'created_at' => \Carbon\Carbon::now(),
            ]);
            
            // Log to audit trail
            CaseAuditService::log(
                $id,
                'procedure_completed',
                'Procedure "' . ($procedureName ?? 'Unknown') . '" marked as done',
                'procedure_id',
                $procedureName,
                'Completed',
                [
                    'procedure_name' => $procedureName,
                    'previous_date' => $case->next_procedure_date,
                    'completed_by' => auth()->user()->name,
                    'completed_at' => \Carbon\Carbon::now()->toDateTimeString()
                ]
            );
            
            // Log the action
            Log::info('Procedure marked as done for case ' . $id . ' by ' . auth()->user()->name);
            
            return redirect()->back()->with('success', 'Procedure marked as done successfully');
            
        } catch (\Exception $e) {
            Log::error('Error marking procedure as done: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to mark procedure as done');
        }
    }


    function tm_report(Request $request) {

        //$request->has('procedures')  $request->has('countries') $request->has('methodes') $request->has('associates') $request->has('clients') $request->has('applicant')
        
          
        $query = TradeMarkTicket::query();
        
        if ($request->has('search') &&  $request->search != null && $request->has('type') && (int)$request->type != null && (int)$request->type==1) {
         $query->where('trade_mark_tickets.trademark_name', "like", "%" . $request->search . "%");
        }
        if ($request->has('search') &&  $request->search != null && $request->has('type') && (int)$request->type != null && (int)$request->type==2) {
         $query->where('trade_mark_tickets.aiptref',$request->search);
        }
        if ($request->has('search') &&  $request->search != null && $request->has('type') && (int)$request->type != null && (int)$request->type==3) {
         $query  ->where('trade_mark_tickets.filing_no','=',$request->search);
        }

        // the Country filter: 0 = all countries
        $countryId = (int) $request->input('countries');
        if ($countryId !== 0) {
            $query->where('trade_mark_tickets.country_id', $countryId);
        }

        // the Class filter (Nice class 1-45; the column is text, e.g. "9"): anything else = all classes
        $tmClass = (int) $request->input('class');
        $tmClass = ($tmClass < 1 || $tmClass > 45) ? null : $tmClass;
        if ($tmClass) {
            $query->where('trade_mark_tickets.class', $tmClass);
        }

        $ids =  $query->select('id')->get();
        $count  =  $query->count();
        $paginatedItems =  $query
        ->select('id','procedure_id','applicant_id','associate_id','trademark_name','aiptref','img_paths','class',
        'filing_no','filing_date','renewal_date','client_id','methode_id')
        ->paginate(5);
        // null when no country is chosen, or when the id does not exist
        $countries = $countryId !== 0
            ? DB::table('countries')->where('id', $countryId)->value('country_name')
            : null;
        
        // Log the request for debugging
        Log::info('tm report: ' . auth()->user()->name);
        Log::info($query->toSql());
        return view('litigation::reports.tm_result', compact('paginatedItems','countries','tmClass','count','ids'))
        ->with('i', (request()->input('page', 1) - 1) * 5);
        
     
}




        public function pt_request_report()
        {
        return view('litigation::reports.pt_view');
        }


        function pt_report(Request $request) {

        // Enhanced search across multiple fields
        $tkts = DB::table('pt_patent_tkts')
        ->where(function($query) use ($request) {
            $query->where('aipt_ref', 'like', "%". $request->search ."%")
                  ->orWhere('application_title', 'like', "%". $request->search ."%")
                  ->orWhere('client_ref', 'like', "%". $request->search ."%")
                  ->orWhere('pct_no', 'like', "%". $request->search ."%");
        })
        ->orderBy ('id', 'desc')
        ->get();

        $countryId = (int) $request->input('countries');
        $countries = $countryId
            ? DB::table('pt_countries')->where('id', $countryId)->value('name')
            : null;
        Log::info('pt report: ' . auth()->user()->name);
        return view('litigation::reports.pt-result', compact('tkts','countries'));


        }


        public function select()
        {
               $countries  = DB::table('li_countries')
               ->get(['id','name']);
               $clients  = DB::table('li_clients')
               ->get(['id','client_name']);
               $methodes  = DB::table('li_methodes')
               ->get(['id','_methode_name']);
             //  $procedures  = DB::table('li_procedures')->get(['id','procedure_name']);
               $users  = User::withTrashed()->litigationAttorneys()->get(['id','name']);
     //          Log::info(json_encode('report').'/'.auth()->user()->name);
               return view('litigation::reports.li_view',compact('countries','clients','methodes','users'));
        }
        function result(Request $request) {
            $query = ReportFilter::cases('li_cases.')->apply(LiCases::query(), $request);
            // Ensure case_number is selected (it should be by default, but let's be explicit)
            $query->select('li_cases.*');

            $cases = $query->paginate(10)->withQueryString();
            $ids =  $query->select('id')->get();
            $count  = $cases->total();

            $countries = ((int) $request->input('countries') !== 0)
                ? DB::table('li_countries')->where('id', $request->input('countries'))->value('name')
                : null;

            // Log the request for debugging
            Log::info('cases report: ' . auth()->user()->name);
            Log::info($query->toSql());
            return view('litigation::reports.li_result', compact('cases','countries','count','ids'))

            ->with('i', (request()->input('page', 1) - 1) * 5);

        }


    /**
     * Display comprehensive statistics dashboard
     * @return Renderable
     */
    public function statistics()
    {
        try {
            // Basic counts
            $totalCases = LiCases::count();
            $totalClients = LiClient::count();
            $totalDocuments = LiDocument::withTrashed()->count();
            $totalHearings = LiCourtHearing::count();
            $totalRequests = LiRequests::count();
            $totalProcedures = LiProcedure::count();
            $totalCountries = LiCountry::count();
            $totalAttorneys = User::withTrashed()->litigationAttorneys()->count();

            // Case status breakdown
            $caseStatusStats = LiCases::select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get()
                ->pluck('count', 'status')
                ->toArray();

            // Cases by country
            $casesByCountry = LiCases::join('li_countries', 'li_cases.country_id', '=', 'li_countries.id')
                ->select('li_countries.name as country_name', DB::raw('count(*) as count'))
                ->groupBy('li_countries.id', 'li_countries.name')
                ->orderBy('count', 'desc')
                 
                ->get();

            // Cases by attorney
            $casesByAttorney = LiCases::join('users', 'li_cases.attorney_id', '=', 'users.id')
                ->select('users.name as attorney_name', DB::raw('count(*) as count'))
                ->groupBy('users.id', 'users.name')
                ->orderBy('count', 'desc')
                
                ->get();

            // Cases by client
            $casesByClient = LiCases::join('li_clients', 'li_cases.client_id', '=', 'li_clients.id')
                ->select('li_clients.client_name', DB::raw('count(*) as count'))
                ->groupBy('li_clients.id', 'li_clients.client_name')
                ->orderBy('count', 'desc')
                
                ->get();

            // Monthly case trends (last 12 months)
            $monthlyTrends = LiCases::select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('count(*) as count')
            )
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

            // Cases by method/status
            $casesByMethod = LiCases::join('li_methodes', 'li_cases.methode_id', '=', 'li_methodes.id')
                ->select('li_methodes._methode_name as method_name', 'li_methodes.color', DB::raw('count(*) as count'))
                ->groupBy('li_methodes.id', 'li_methodes._methode_name', 'li_methodes.color')
                ->orderBy('count', 'desc')
                ->get();

            // Recent activity (last 30 days)
            $recentCases = LiCases::where('created_at', '>=', now()->subDays(30))->count();
            $recentDocuments = LiDocument::withTrashed()->where('created_at', '>=', now()->subDays(30))->count();
            $recentHearings = LiCourtHearing::where('created_at', '>=', now()->subDays(30))->count();

            // Case duration analysis
            $caseDurationStats = LiCases::select(
                DB::raw('AVG(DATEDIFF(COALESCE(closing_date, NOW()), filing_date)) as avg_duration'),
                DB::raw('MIN(DATEDIFF(COALESCE(closing_date, NOW()), filing_date)) as min_duration'),
                DB::raw('MAX(DATEDIFF(COALESCE(closing_date, NOW()), filing_date)) as max_duration')
            )->first();

            // Open vs Closed cases
            $openCases = LiCases::whereIn('status', ['Open', 'Pending'])->count();
            $closedCases = LiCases::where('status', 'Closed')->count();

            // Document types breakdown
            $documentTypes = LiDocument::withTrashed()->select('document_type', DB::raw('count(*) as count'))
                ->groupBy('document_type')
                ->orderBy('count', 'desc')
                ->get();

            // Hearing status breakdown
            $hearingStatus = LiCourtHearing::select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get()
                ->pluck('count', 'status')
                ->toArray();

            // Client types breakdown
            $clientTypes = LiClient::join('li_client_types', 'li_clients.type_clients_id', '=', 'li_client_types.id')
                ->select('li_client_types.type_client_name as type_name', DB::raw('count(*) as count'))
                ->groupBy('li_client_types.id', 'li_client_types.type_client_name')
                ->orderBy('count', 'desc')
                ->get();

            // Yearly case trends (last 5 years)
            $yearlyTrends = LiCases::select(
                DB::raw('YEAR(created_at) as year'),
                DB::raw('count(*) as count')
            )
            ->where('created_at', '>=', now()->subYears(5))
            ->groupBy('year')
            ->orderBy('year')
            ->get();

            // Cases with upcoming procedures
            $upcomingProcedures = LiCases::whereNotNull('next_procedure_date')
                ->where('next_procedure_date', '>', now())
                ->where('next_procedure_date', '<=', now()->addDays(30))
                ->count();

            // Cases overdue (past next procedure date)
            $overdueCases = LiCases::whereNotNull('next_procedure_date')
                ->where('next_procedure_date', '<', now())
                ->where('status', '!=', 'Closed')
                ->count();

            // Prepare data for charts
            $chartData = [
                'caseStatus' => [
                    'labels' => array_keys($caseStatusStats),
                    'data' => array_values($caseStatusStats),
                    'colors' => ['#28a745', '#ffc107', '#dc3545', '#17a2b8']
                ],
                'casesByCountry' => [
                    'labels' => $casesByCountry->pluck('country_name')->toArray(),
                    'data' => $casesByCountry->pluck('count')->toArray()
                ],
                'casesByAttorney' => [
                    'labels' => $casesByAttorney->pluck('attorney_name')->toArray(),
                    'data' => $casesByAttorney->pluck('count')->toArray()
                ],
                'monthlyTrends' => [
                    'labels' => $monthlyTrends->pluck('month')->toArray(),
                    'data' => $monthlyTrends->pluck('count')->toArray()
                ],
                'casesByMethod' => [
                    'labels' => $casesByMethod->pluck('method_name')->toArray(),
                    'data' => $casesByMethod->pluck('count')->toArray(),
                    'colors' => $casesByMethod->pluck('color')->toArray()
                ],
                'documentTypes' => [
                    'labels' => $documentTypes->pluck('document_type')->toArray(),
                    'data' => $documentTypes->pluck('count')->toArray()
                ],
                'hearingStatus' => [
                    'labels' => array_keys($hearingStatus),
                    'data' => array_values($hearingStatus)
                ],
                'clientTypes' => [
                    'labels' => $clientTypes->pluck('type_name')->toArray(),
                    'data' => $clientTypes->pluck('count')->toArray()
                ],
                'yearlyTrends' => [
                    'labels' => $yearlyTrends->pluck('year')->toArray(),
                    'data' => $yearlyTrends->pluck('count')->toArray()
                ]
            ];

            // Summary statistics
            $summary = [
                'totalCases' => $totalCases,
                'totalClients' => $totalClients,
                'totalDocuments' => $totalDocuments,
                'totalHearings' => $totalHearings,
                'totalRequests' => $totalRequests,
                'totalProcedures' => $totalProcedures,
                'totalCountries' => $totalCountries,
                'totalAttorneys' => $totalAttorneys,
                'openCases' => $openCases,
                'closedCases' => $closedCases,
                'recentCases' => $recentCases,
                'recentDocuments' => $recentDocuments,
                'recentHearings' => $recentHearings,
                'upcomingProcedures' => $upcomingProcedures,
                'overdueCases' => $overdueCases,
                'avgDuration' => round($caseDurationStats->avg_duration ?? 0),
                'minDuration' => $caseDurationStats->min_duration ?? 0,
                'maxDuration' => $caseDurationStats->max_duration ?? 0
            ];

            return view('litigation::reports.statistics', compact('summary', 'chartData', 'casesByCountry', 'casesByAttorney', 'casesByClient', 'monthlyTrends', 'casesByMethod', 'documentTypes', 'clientTypes', 'yearlyTrends'));

        } catch (\Exception $e) {
            Log::error('Litigation Statistics Error: ' . $e->getMessage());
            return view('litigation::reports.statistics', [
                'summary' => [],
                'chartData' => [],
                'error' => 'Failed to load statistics. Please try again later.'
            ]);
        }
    }

    /**
     * TeamWatch: Display summary of linked trademarks
     * @return Renderable
     */
    public function teamwatchTrademarksSummary()
    {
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
                ->whereNull('lc.deleted_at')
                ->where('lci.type', '=', 2)
                ->select('tm.id', 'tm.trademark_name', 'tm.aiptref', 'lc.title as case_title', 'tm.created_at')
                ->orderBy('tm.created_at', 'desc')
                ->limit(10)
                ->get();
            
            return view('litigation::reports.teamwatch-summary', compact(
                'totalTrademarks',
                'totalCases',
                'trademarksByCountry',
                'recentTrademarks'
            ));
            
        } catch (\Exception $e) {
            Log::error('TeamWatch Summary Error: ' . $e->getMessage());
            return view('litigation::reports.teamwatch-summary', [
                'totalTrademarks' => 0,
                'totalCases' => 0,
                'trademarksByCountry' => collect([]),
                'recentTrademarks' => collect([]),
                'error' => 'Failed to load summary. Please try again later.'
            ]);
        }
    }

    
}
