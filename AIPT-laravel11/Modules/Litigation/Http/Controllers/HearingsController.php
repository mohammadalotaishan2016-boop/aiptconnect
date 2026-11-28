<?php

namespace Modules\Litigation\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Modules\Litigation\Entities\LiCases; 
use Modules\Litigation\Services\ReportFilter;

class HearingsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-hearings-list|litigation-hearings-view', ['only' => ['index','show']]);
        $this->middleware('permission:litigation-hearings-create', ['only' => ['create','store']]);
        $this->middleware('permission:litigation-hearings-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:litigation-hearings-delete', ['only' => ['destroy']]);
        $this->middleware('permission:litigation-hearings-download', ['only' => ['download']]);
        $this->middleware('permission:litigation-hearings-done', ['only' => ['done']]);
        $this->middleware('permission:litigation-deadlines-list', ['only' => ['deadlines_index']]);
        $this->middleware('permission:litigation-deadlines-report-index', ['only' => ['report_deadlines_view']]);
        $this->middleware('permission:litigation-deadlines-report-result', ['only' => ['result']]);
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index($id)
    {
        // dd((int) $id);
        $hearings =   DB::table('li_court_hearings')
        ->leftJoin('li_cases', 'li_cases.id', '=', 'li_court_hearings.case_id')
        ->leftJoin('users', 'users.id', '=', 'li_court_hearings.added_by')
        ->where('li_court_hearings.case_id', (int) $id)->whereNull('li_cases.deleted_at')
      //  ->where('li_documents.attorney_id', null)
        ->get(['li_court_hearings.id', 'users.name','li_court_hearings.case_id','li_court_hearings.hearing_date','li_court_hearings.court_name','li_court_hearings.judge_name','li_court_hearings.status','li_court_hearings.notes']);
        //   dd($case_documents);
       // $case_id = $id;
        return view('litigation::hearing.index',compact('hearings','id'));
       
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create($id)
    {
        return view('litigation::hearing.add',compact('id'));
        //return view('litigation::.add');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
       // dd($request);   //  id	case_id	hearing_date	court_name	judge_name	status	notes	added_by	created_at	updated_at	

        $request->validate([
            'hearing_date' => 'required|date',
        ]);

        DB::table('li_court_hearings')->insert([
            'case_id'=>   (int) $request->id,
            'hearing_date'=> $request->hearing_date,
            'court_name'=>  $request->court_name,
            'judge_name'=>$request->judge_name,
             'status'=>  $request->type,
             'notes'=>  $request->notes,
            'added_by'=>    auth()->user()->id,
            'created_at'=>  Carbon::now(),
        ]);
        Log::info(json_encode($request->all()).'/'.auth()->user()->name); 
        return redirect()->route('litigation.hearing.index', ['id' => $request->id]);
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
        $hearing =   DB::table('li_court_hearings')
        ->where('li_court_hearings.id', (int) $id)
        ->get();
        $link = 1;
          //  dd($hearing);
        return view('litigation::hearing.edit',compact('hearing','link'));
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
               // dd($request);
        $hearing =   DB::table('li_court_hearings')
        ->where('li_court_hearings.id', (int) $id)
        ->get('hearing_date');
        
        if($hearing[0]->hearing_date != $request->hearing_date){
            DB::table('li_case_note')->insert([
            'case_id'=>   $request->id,
            'added_by'=>    auth()->user()->id,
            'note'=>  auth()->user()->name.' changed the deadline of this hearing court ' .Carbon::now() ,
            'created_at'=>  Carbon::now(),
            ]);
        }
        DB::table('li_court_hearings')
        ->where('id', (int)$id)
        ->update([
        'case_id'=>   $request->id,
        'hearing_date'=> $request->hearing_date,
        'court_name'=>  $request->court_name,
        'judge_name'=>$request->judge_name,
         'status'=>  $request->type,
         'notes'=>  $request->notes,
        ]);


    Log::info(json_encode($request->all()).'/'.auth()->user()->name); 
    return redirect()->route('litigation.hearing.index', ['id' => $request->id]);
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        DB::table('li_court_hearings')->where('id', (int)$id)->delete();
        Log::info(json_encode($id).'/'.auth()->user()->name);
        return redirect()->back()->with('success','court hearings deleted successfully');
    }
    function done($id,$case_id){
     //   dd($id);
        DB::table('li_court_hearings')
        ->where('id', (int)$id)
        ->whereNull('completed_at')
        ->update([
        'completed_at'=> Carbon::now(),
        'completed_by'=> auth()->user()->id,
        ]);

        DB::table('li_case_note')->insert([
            'case_id'=>   $case_id,
            'added_by'=>    auth()->user()->id,
            'note'=>  auth()->user()->name.' marked the deadline of this hearing court as done at ' .Carbon::now() ,
            'created_at'=>  Carbon::now(),
            ]);
    Log::info(json_encode('done').'/'.auth()->user()->name); 
    return redirect()->back()->with('success','court hearing marked as done successfully');

    }


    //deadlines

    function deadlines_index() {
        
        $cases = DB::table('li_cases')
        ->leftJoin('li_countries', 'li_countries.id', '=', 'li_cases.country_id')
        ->leftJoin('li_clients', 'li_clients.id', '=', 'li_cases.client_id')
        ->leftJoin('users', 'users.id', '=', 'li_cases.attorney_id')
        ->leftJoin('li_methodes', 'li_methodes.id', '=', 'li_cases.methode_id')
        ->whereNull('li_cases.deleted_at')
        ->select('li_cases.id' , 'li_cases.department' , 'li_cases.aiptref' ,'li_cases.case_number' , 'li_cases.title' ,
        'li_cases.case_type','li_cases.status' , 'li_cases.filing_date' , 'li_cases.closing_date' ,
        'li_countries.name','li_methodes._methode_name','li_methodes.color' ,'li_clients.client_name' ,  /*addedby*/'users.name as user')
        ->paginate(10);

        // Get the case IDs for the authenticated user
        $cases_ids = DB::table('li_cases')
        ->where('attorney_id', auth()->user()->id)
        ->whereNull('deleted_at')
        ->pluck('id')
        ->toArray();    
           
        // Fetch court hearings that are NOT completed (pending only)
        $deadlines = DB::table('li_court_hearings as ch')
        ->leftJoin('li_cases as c', 'ch.case_id', '=', 'c.id')
        ->leftJoin('li_countries as co', 'co.id', '=', 'c.country_id')
        ->leftJoin('li_methodes as m', 'm.id', '=', 'c.methode_id')
        ->leftJoin('users as u', 'u.id', '=', 'c.attorney_id')
        ->whereNull('ch.completed_at') // Not marked as done
        ->whereNull('c.deleted_at') // Ensure the case is not soft-deleted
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
            'ch.case_id',
            'ch.completed_at',
            'c.id',
            'c.img_path',
            'c.case_number',
            'c.title',
            'c.country_id',
            'c.methode_id',
            'c.attorney_id',
            'co.name as country_name',
            'm._methode_name as method_name',
            'm.color as method_color',
            'u.name as attorney_name'
        )
        ->orderBy('ch.hearing_date', 'asc')
        ->get();
        
        return view('litigation::reports.li_deadline_index',compact('deadlines','cases_ids','cases'));
    }

    function report_deadlines_view() {
        $countries  = DB::table('li_countries')->get(['id','name']);
        $clients  = DB::table('li_clients')->get(['id','client_name']);
        $methodes  = DB::table('li_methodes')->get(['id','_methode_name']);
        $users  = User::withTrashed()->litigationAttorneys()->get(['id','name']);
        return view('litigation::reports.li_deadline_view',compact('countries','clients','methodes','users'));
    }



    function result(Request $request) {
        $query = LiCases::query();
        $query->leftJoin('li_court_hearings', 'li_court_hearings.case_id', '=', 'li_cases.id');
        ReportFilter::cases('li_cases.')->apply($query, $request);

        $query->select('li_cases.*','li_court_hearings.*');
        $cases =  $query->paginate(10)->withQueryString();
        $ids =  $query->select('li_court_hearings.id')->get();
        $count  =  $query->count();

        $countries = ((int) $request->input('countries') !== 0)
            ? DB::table('li_countries')->where('id', $request->input('countries'))->value('name')
            : null;
        // Log the request for debugging
        Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
        Log::info($query->toSql());
        Log::info($query->getBindings());
        return view('litigation::reports.li_deadline_result', compact('cases','countries','count','ids'))
        ->with('i', (request()->input('page', 1) - 1) * 5);
    }


    

}
