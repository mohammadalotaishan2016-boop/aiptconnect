<?php

namespace Modules\Litigation\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use DB;
use Carbon\Carbon;
use Modules\Litigation\Entities\LiCases;
class LitigationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-dashboard-view', ['only' => ['index']]);
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        $userId = auth()->user()->id;

        $latestHearingsSub = DB::table('li_court_hearings as h')
            ->select('h.case_id', 'h.completed_at')
            ->join(DB::raw('(SELECT case_id, MAX(hearing_date) as latest_hearing_date FROM li_court_hearings GROUP BY case_id) as latest'), function ($join) {
                $join->on('h.case_id', '=', 'latest.case_id')
                     ->on('h.hearing_date', '=', 'latest.latest_hearing_date');
            });

        // Assigned cases with a pending procedure, and how many of them have no completed latest hearing.
        // Rows are counted per latest hearing (not per case) so ties on hearing_date count as before.
        $stats = DB::table('li_cases as c')
            ->leftJoinSub($latestHearingsSub, 'latest_hearings', function ($join) {
                $join->on('latest_hearings.case_id', '=', 'c.id');
            })
            ->where('c.attorney_id', $userId)
            ->whereNull('c.deleted_at')
            ->whereNotNull('c.next_procedure_date')
            ->whereNotNull('c.procedure_id')
            ->selectRaw('COUNT(DISTINCT c.id) as cases_with_procedures')
            ->selectRaw('COALESCE(SUM(latest_hearings.completed_at IS NULL), 0) as pending_deadlines')
            ->first();

        $casesWithProcedures = (int) $stats->cases_with_procedures;
        $assignedCasesCount = $casesWithProcedures;
        $pendingDeadlines = (int) $stats->pending_deadlines;

        // Data for the 3 tables (only for authenticated users)
        // 1. Procedure Request Report Table
        $procedureReportCases = DB::table('li_cases as c')
            ->leftJoin('li_procedures as p', 'c.procedure_id', '=', 'p.id')
            ->leftJoin('li_clients as cl', 'c.client_id', '=', 'cl.id')
            ->leftJoin('users as u', 'c.attorney_id', '=', 'u.id')
            ->leftJoin('li_countries as co', 'c.country_id', '=', 'co.id')
            ->leftJoin('li_methodes as m', 'c.methode_id', '=', 'm.id')
            ->whereNotNull('c.next_procedure_date')
            ->whereNotNull('c.procedure_id')
            ->where('c.next_procedure_date', '!=', '0000-00-00 00:00:00')
            ->where('c.next_procedure_date', '!=', '')
            ->where('c.next_procedure_date', '>', '1900-01-01')
            ->where('c.attorney_id', $userId)
            ->whereNull('c.deleted_at')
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
            )
            ->orderBy('c.next_procedure_date', 'asc')
            ->get();

        // 2. Hearing Deadlines Table (for authenticated user only)
        $hearingDeadlines = DB::table('li_court_hearings as ch')
            ->join('li_cases as c', 'ch.case_id', '=', 'c.id')
            ->where('c.attorney_id', $userId)
            ->whereNull('c.deleted_at')
            ->where(function($query) {
                $query->whereNotNull('c.next_procedure_date')
                      ->whereNotNull('c.procedure_id');
            })
            ->where(function($query) {
                $query->whereNull('ch.status')
                      ->orWhere('ch.status', '!=', 'Completed');
            })
            ->select(
                'ch.id as hearing_id',
                'ch.hearing_date',
                'ch.court_name',
                'ch.judge_name',
                'ch.status',
                'ch.notes',
                'c.id',
                'c.img_path',
                'c.case_number',
                'c.title',
                'c.country_id',
                'c.methode_id',
                'ch.case_id',
                'ch.completed_at'
            )
            ->get();

        // 3. Cases Index Table
        $allCases = DB::table('li_cases')
            ->leftJoin('li_countries', 'li_countries.id', '=', 'li_cases.country_id')
            ->leftJoin('li_clients', 'li_clients.id', '=', 'li_cases.client_id')
            ->leftJoin('users', 'users.id', '=', 'li_cases.attorney_id')
            ->leftJoin('li_methodes', 'li_methodes.id', '=', 'li_cases.methode_id')
            ->where('li_cases.attorney_id', $userId)
            ->whereNull('li_cases.deleted_at')
            ->select('li_cases.id' , 'li_cases.department' , 'li_cases.aiptref' ,'li_cases.case_number' , 'li_cases.title' ,
            'li_cases.case_type','li_cases.status' , 'li_cases.filing_date' , 'li_cases.closing_date' , 'li_cases.img_path',
            'li_countries.name','li_methodes._methode_name','li_methodes.color' ,'li_clients.client_name' ,  /*addedby*/'users.name as user')
            ->orderBy('li_cases.id', 'desc')
            ->get();

        $assignedCases = DB::table('li_cases')
            ->leftJoin('li_procedures', 'li_procedures.id', '=', 'li_cases.procedure_id')
            ->where('li_cases.attorney_id', $userId)
            ->whereNull('li_cases.deleted_at')
            ->whereNotNull('li_cases.next_procedure_date')
            ->whereNotNull('li_cases.procedure_id')
            ->select('li_cases.id', 'li_cases.title', 'li_cases.next_procedure_date', 'li_procedures.procedure_name')
            ->orderBy('li_cases.next_procedure_date')
            ->get();

        $userHearings = DB::table('li_court_hearings as h')
            ->join('li_cases as c', 'h.case_id', '=', 'c.id')
            ->where('c.attorney_id', $userId)
            ->whereNull('c.deleted_at')
            ->whereNotNull('c.next_procedure_date')
            ->whereNotNull('c.procedure_id')
            ->where(function ($query) {
                $query->whereNull('h.status')->orWhere('h.status', '!=', 'Completed');
            })
            ->whereNull('h.completed_at')
            ->select('h.id as hearing_id', 'h.case_id', 'h.hearing_date', 'h.completed_at')
            ->orderBy('h.hearing_date')
            ->get();

        $today = Carbon::today();

        $upcomingHearingsCount = $hearingDeadlines->filter(function ($hearing) use ($today) {
            if (!is_null($hearing->completed_at) || empty($hearing->hearing_date)) {
                return false;
            }
            try {
                $hearingDate = Carbon::parse($hearing->hearing_date);
            } catch (\Exception $e) {
                return false;
            }
            $diff = (int) $today->diffInDays($hearingDate, false);
            return $diff >= 0 && $diff <= 7;
        })->count();

        return view('litigation::index',compact(
            'casesWithProcedures',
            'assignedCasesCount',
            'upcomingHearingsCount',
            'pendingDeadlines',
            'procedureReportCases',
            'hearingDeadlines',
            'allCases',
            'assignedCases',
            'userHearings'
        ));

    }

    /*
     * create / store / show / edit / update / destroy below are the empty module scaffold.
     * They are not routed (Routes/web.php maps only index to this controller), so they are unreachable
     * and need no permission middleware.
     */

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
}
