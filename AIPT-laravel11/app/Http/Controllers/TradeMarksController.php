<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;

use App\Exports\TradeMarkTicketExport;
use App\Exports\ClientTrademarksExport;
use Maatwebsite\Excel\Facades\Excel;


use App\DataTables\TrademarksDataTable;

use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\Storage;

use App\Models\AccTransaction;
use App\Models\TrademarkTicketHistory;
use App\Models\TradeMarkTicket;
use App\Models\TrademarkChangeLog;
use App\Services\TrademarkChangeLogger;

use Illuminate\Pagination\Paginator;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Session;

use Illuminate\Support\Facades\Notification;
use App\Notifications\TrademarksNotification;

use App\Models\User;
use App\Models\DeadlineDatesMessages;


use Barryvdh\DomPDF\Facade\Pdf;

class TradeMarksController extends Controller
{

  /**
   * Display a listing of the resource.
   *
   * @return \Illuminate\Http\Response
   */
  function __construct()
  {
    $this->middleware('permission:trademark-list|trademark-create|trademark-edit|trademark-delete', ['only' => ['index', 'store']]);
    $this->middleware('permission:trademark-create', ['only' => ['create', 'store']]);
    $this->middleware('permission:trademark-edit', ['only' => ['edit', 'update']]);
    $this->middleware('permission:trademark-delete', ['only' => ['passeddeadlinetrademarkstkts']]);
    // $this->middleware('permission:trademark-request_report', ['only' => ['request_report']]);
    //$this->middleware('permission:trademark-exportExcel', ['only' => ['excel']]);
  }

  /**
   * Display a listing of the resource.
   *
   * @return \Illuminate\Http\Response
   */
  public function index()
  {
    // Cache key based on page number
    $page = request()->get('page', 1);
    $cacheKey = 'trademarkstkts_index_page_' . $page;
    
    // Cache the query results for 5 minutes (300 seconds)
    $trademarkstkts = \Cache::remember($cacheKey, 300, function() {
      return DB::table('trade_mark_tickets')
        ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
        ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
        ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
        ->leftJoin('users', 'users.id', '=', 'trade_mark_tickets.assigned_to')
        ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
        ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
        ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
        ->select(
          'trade_mark_tickets.id',
          'trade_mark_tickets.clientref',
          'trade_mark_tickets.aiptref',
          'trade_mark_tickets.class',
          'trade_mark_tickets.trademark_name',
          'trade_mark_tickets.renewal_date',
          'trade_mark_tickets.img_paths',
          DB::raw('COALESCE(associates.associate_name, "N/A") as associate_name'),
          DB::raw('COALESCE(countries.country_name, "N/A") as country_name'),
          DB::raw('COALESCE(procedures.procedure_name, "N/A") as procedure_name'),
          DB::raw('COALESCE(applicants.name, "N/A") as apname'),
          DB::raw('COALESCE(methodes._methode_name, "Unknown") as _methode_name'),
          DB::raw('COALESCE(methodes.color, "#cccccc") as color'),
          DB::raw('COALESCE(clients.client_name, "N/A") as client_name'),
          DB::raw('COALESCE(users.name, "Unassigned") as name')
        )
        ->orderBy('trade_mark_tickets.id', 'desc')
        ->paginate(25);
    });
    
    return view('trademarkstkts', compact('trademarkstkts'));
  }

  /**
   * Display trademark renewals page
   *
   * @return \Illuminate\Http\Response
   */
  public function renewals()
  {
    $today = Carbon::today();
    
    // Get paginated data - now showing ALL renewals (including overdue) that are not marked as done
    $trademarkstkts = DB::table('trade_mark_tickets')
      ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
      ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
      ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
      ->leftJoin('users', 'users.id', '=', 'trade_mark_tickets.assigned_to')
      ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
      ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
      ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
      ->whereNotNull('trade_mark_tickets.renewal_date')
      ->where(function($query) {
        $query->whereNull('trade_mark_tickets.renewal_status')
              ->orWhere('trade_mark_tickets.renewal_status', '!=', 'done');
      })
      ->select(
        'trade_mark_tickets.id',
        'trade_mark_tickets.TKT_Type',
        'trade_mark_tickets.clientref',
        'trade_mark_tickets.aiptref',
        'trade_mark_tickets.class',
        'trade_mark_tickets.register_no',
        'trade_mark_tickets.trademark_name',
        'trade_mark_tickets.renewal_date',
        'trade_mark_tickets.renewal_status',
        'trade_mark_tickets.img_paths',
        'trade_mark_tickets.filing_date',
        'associates.associate_name',
        'countries.country_name',
        'procedures.procedure_name',
        'trade_mark_tickets.filing_no',
        'applicants.name as apname',
        'methodes._methode_name',
        'methodes.color',
        'clients.client_name',
        'users.name',
        'trade_mark_tickets.assigned_to'
      )
      ->orderBy('trade_mark_tickets.renewal_date', 'asc')
      ->paginate(25);
    
    // Calculate statistics from ALL records (not just current page)
    $allRenewals = DB::table('trade_mark_tickets')
      ->whereNotNull('renewal_date')
      ->where(function($query) {
        $query->whereNull('renewal_status')
              ->orWhere('renewal_status', '!=', 'done');
      })
      ->select('renewal_date')
      ->get();
    
    $overdueCount = 0;
    $criticalCount = 0;
    $warningCount = 0;
    $okCount = 0;
    $futureCount = 0;
    
    foreach($allRenewals as $renewal) {
      $renewalDate = Carbon::parse($renewal->renewal_date);
      $daysUntil = (int) $today->diffInDays($renewalDate, false);
      
      if($daysUntil < 0) $overdueCount++;  // Past due
      elseif($daysUntil <= 30) $criticalCount++;
      elseif($daysUntil <= 90) $warningCount++;
      elseif($daysUntil <= 180) $okCount++;
      else $futureCount++;
    }
      
    return view('tickets.renewals', compact('trademarkstkts', 'overdueCount', 'criticalCount', 'warningCount', 'okCount', 'futureCount'));
  }

  /**
   * Mark a trademark renewal as done
   *
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function markRenewalDone($id)
  {
    try {
      $trademark = DB::table('trade_mark_tickets')->where('id', $id)->first();
      
      if (!$trademark) {
        return redirect()->back()->with('error', 'Trademark not found');
      }

      // Update the renewal status
      DB::table('trade_mark_tickets')
        ->where('id', $id)
        ->update([
          'renewal_status' => 'done',
          'renewal_marked_done_at' => now(),
          'renewal_marked_done_by' => auth()->id(),
          'updated_at' => now()
        ]);

      // Log the change
      Log::info('Trademark renewal marked as done', [
        'trademark_id' => $id,
        'trademark_name' => $trademark->trademark_name ?? 'N/A',
        'marked_by' => auth()->user()->name,
        'marked_at' => now()
      ]);

      // Create a change log entry if the model supports it
      if (class_exists('App\Models\TrademarkChangeLog')) {
        \App\Models\TrademarkChangeLog::create([
          'trademark_id' => $id,
          'user_id' => auth()->id(),
          'change_type' => 'renewal_marked_done',
          'old_value' => 'pending',
          'new_value' => 'done',
          'changed_at' => now()
        ]);
      }

      return redirect()->back()->with('success', 'Renewal marked as done successfully');

    } catch (\Exception $e) {
      Log::error('Error marking renewal as done: ' . $e->getMessage());
      return redirect()->back()->with('error', 'Failed to mark renewal as done');
    }
  }

  function brachedtrademarkstkts_view()
  {
    $userIds = [5, 6, 8, 118, 113, 1327];
    $countries  = DB::table('countries')->whereNull('deleted_at')->get(['id', 'country_name']);
    $clients  = DB::table('clients')->whereNull('deleted_at')->get(['id', 'client_name']);
    $associates  = DB::table('associates')->whereNull('deleted_at')->get(['id', 'associate_name']);
    $methodes  = DB::table('methodes')->whereIn('id', $userIds)->whereNull('deleted_at')->get(['id', '_methode_name']);
    $procedures  = DB::table('procedures')->whereNull('deleted_at')->get(['id', 'procedure_name']);
    $users  = DB::table('users')->whereNull('deleted_at')->get(['id', 'username']);
    $applicants  = DB::select("SELECT applicants.id , applicants.name FROM applicants WHERE applicants.deleted_at IS NULL");
    Log::info('brachedtrademarkstkts_view/' . auth()->user()->name);
    return view('tickets.breached_report', compact('countries', 'clients', 'associates', 'methodes', 'procedures', 'users', 'applicants'));
  }

  function brachedtrademarkstkts(Request $request)
  {

    $query = DeadlineDatesMessages::query()
      ->join('trade_mark_tickets', 'trade_mark_tickets.id', '=', 'deadline_dates_messages.related_TKT')
      ->select('trade_mark_tickets.id', 'trade_mark_tickets.aiptref', 'trade_mark_tickets.trademark_name', 'trade_mark_tickets.methode_id', 'trade_mark_tickets.img_paths', 'deadline_dates_messages.date', 'deadline_dates_messages.methode_id as apname');

    // Apply filters if present
    if ($request->input('countries')) {
      $query->where('deadline_dates_messages.country_id', (int)$request->input('countries'));
    }

    if ($request->input('methodes')) {
      $query->where('deadline_dates_messages.methode_id', (int)$request->input('methodes'));
    }

    if ($request->input('associates')) {
      $query->where('deadline_dates_messages.associate_id', (int)$request->input('associates'));
    }

    if ($request->input('clients')) {
      $query->where('deadline_dates_messages.client_id', (int)$request->input('clients'));
    }

    if ($request->input('applicant')) {
      $query->where('deadline_dates_messages.applicant_id', (int)$request->input('applicant'));
    }

    // Improved date check
    if ($request->input('starts_at') && $request->input('ends_at')) {
      $query->whereBetween('deadline_dates_messages.date', [
        $request->input('starts_at'),
        $request->input('ends_at')
      ]);
    }
    //$query->orderByRaw('DATE(deadline_dates_messages.date) ASC');
    // Debugging - Show the raw SQL query
    // Uncomment the following line to inspect the raw SQL query
    // dd($query->toSql(), $query->getBindings());
    //->paginate(10)->appends($request->except('page'))  
    //  {{ --$items->links()--}}
    // Order by date (ascending) for nearest dates first
    $items = $query->orderBy('deadline_dates_messages.date', 'ASC')->get();

    return view('tickets.trademarkstkts-report-result-deadline', compact('items'));
  }

  public function empty()
  {
    $trademarkstkts = DB::table('trade_mark_tickets')
      ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
      ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
      ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
      ->leftJoin('users', 'users.id', '=', 'trade_mark_tickets.assigned_to')
      ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
      ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
      ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
      ->whereNull('trade_mark_tickets.img_paths')
      ->select(
        'trade_mark_tickets.id',
        'trade_mark_tickets.TKT_Type',
        'trade_mark_tickets.clientref',
        'trade_mark_tickets.aiptref',
        'trade_mark_tickets.class',
        'trade_mark_tickets.register_no',
        'trade_mark_tickets.trademark_name',
        'trade_mark_tickets.renewal_date',
        'trade_mark_tickets.img_paths',
        'trade_mark_tickets.filing_date',
        'associates.associate_name',
        'countries.country_name',
        'procedures.procedure_name',
        'trade_mark_tickets.filing_no',
        'applicants.name as apname',
        'methodes._methode_name',
        'methodes.color',
        'clients.client_name',
        /*addedby*/
        'users.name',
        'trade_mark_tickets.assigned_to'
      )
      ->orderBy('trade_mark_tickets.filing_date', 'asc')
      ->paginate(10);
    //   dd($trademarkstkts); 
    return view('tickets.empty', compact('trademarkstkts'));
  }

  /**
   * Show the form for creating a new resource.
   *
   * @return \Illuminate\Http\Response
   */
  public function create()
  {
    $countries  = DB::select("SELECT countries.id , countries.country_name FROM countries WHERE countries.deleted_at IS NULL;");
    $clients  = DB::select("SELECT clients.id , clients.client_name FROM clients WHERE clients.deleted_at IS NULL;");
    $associates  = DB::select("SELECT associates.id , associates.associate_name FROM associates WHERE associates.deleted_at IS NULL;");
    $methodes  = DB::select("SELECT methodes.id , methodes._methode_name , methodes.color FROM methodes WHERE id != 2646 AND methodes.deleted_at IS NULL;");
    $procedures  = DB::select("SELECT procedures.id , procedures.procedure_name FROM procedures WHERE methode_id != 2646 AND procedures.deleted_at IS NULL;");
    $users  = DB::select("SELECT users.id , users.name FROM users WHERE users.deleted_at IS NULL;");
    $applicants  = DB::select("SELECT applicants.id , applicants.name FROM applicants WHERE applicants.deleted_at IS NULL;");
    return view('tickets.add', compact('countries', 'clients', 'associates', 'methodes', 'procedures', 'users', 'applicants'));
  }

  /**
   * Store a newly created resource in storage.
   *
   * @param  \Illuminate\Http\Request  $request
   * @return \Illuminate\Http\Response 
   */
  public function store(Request $request)
  {


    $trade_mark_tickets = TradeMarkTicket::where('trademark_name', $request->Name_TradeMark)
      ->where('country_id', (int)$request->country)
      ->get();
    $validatedData = $request->validate([
      'aiptref' =>   'required',
      'clientref' =>   'required',
      'Name_TradeMark' =>   'required',
      'client' => 'required|exists:clients,id',
      'associate' => 'required|exists:associates,id',
      'procedure' => 'required|exists:procedures,id',
      'methode' => 'required|exists:methodes,id',
      'country' => 'required|exists:countries,id',
      'user' => 'required|exists:users,id',
      'applicant' => 'required|exists:applicants,id',
      'attach' => 'required|image|mimes:jpg,png,jpeg,gif,svg|max:2048',

    ]);


    if (is_null($request->folder_path)) {
      $request->folder_path == 'C:\\';
    }

    $id = DB::table('trade_mark_tickets')
      ->insertGetId([
        'aiptref' =>   $request->aiptref,
        'clientref' =>  $request->clientref,
        'trademark_name' => $request->Name_TradeMark,
        'client_id' => $request->client,
        'added_by' => auth()->user()->id,
        'assigned_to' => auth()->user()->id,
        'associate_id' => $request->associate,
        'procedure_id' => $request->procedure,
        'country_id' => $request->country,
        'methode_id' => $request->methode,
        'assigned_to' => auth()->user()->id,
        'register_no' => $request->registrationno,
        'filing_no' => $request->filing_no,
        'filing_date' => $request->filing_date,
        'renewal_date' => $request->renewal_date,
        'class' => $request->class,
        'applicant_id' => $request->applicant,
        'folder_path' => $request->folder_path,
        'created_at' => Carbon::today()
      ]);
    //   dd($id);
    $file = $request->file('attach');
    $extention = $file->getClientOriginalExtension();
    $filename = 'trademark_' . $id . '.' . $extention;
    $file->move('public/TradeMarksLogo/', $filename);

    DB::table('trade_mark_tickets')
      ->where('id', $id)
      ->update([
        'imageexport' =>   '/' . $filename,
        'img_paths' =>   $filename,
      ]);

    TrademarkTicketHistory::create([
      'type' => 'status update',
      'comment' => ' create the trademark ',
      'status' => 'created successfully',
      'related_TKT' => $id,
      'added_by' => auth()->user()->id,
      'created_at' => now()
    ]);


    $check_trademark = DB::table('trade_mark_tickets')->where('trade_mark_tickets.id', "=", $id)->get();
    $manger = User::where('id', '=', $check_trademark[0]->assigned_to)->get();

    if ($request->methode == 6) {
      $t = new \DateTime($request->testdate2);
      $p = (int)$request->methode;
      $t->modify("+2days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      //to employee
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => $check_trademark[0]->client_id,
        "associate_id" => $check_trademark[0]->associate_id,
        "methode_id" => $check_trademark[0]->methode_id,
        "country_id" => $check_trademark[0]->country_id,
        "applicant_id" => $check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);

      //$check_methode = DB::table('trade_mark_tickets')->where('trade_mark_tickets.id', "=",$check_trademark[0]->country_id)->get();



    } else if ($request->methode == 118) {

      $t = new \DateTime($request->testdate2);
      $p = (int)$request->methode;
      $t->modify("+3months")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => $check_trademark[0]->client_id,
        "associate_id" => $check_trademark[0]->associate_id,
        "methode_id" => $check_trademark[0]->methode_id,
        "country_id" => $check_trademark[0]->country_id,
        "applicant_id" => $check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    } else if ($request->methode == 5) {

      $t = new \DateTime($request->testdate2);
      $p = (int)$request->methode;
      $t->modify("+25days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => $check_trademark[0]->client_id,
        "associate_id" => $check_trademark[0]->associate_id,
        "methode_id" => $check_trademark[0]->methode_id,
        "country_id" => $check_trademark[0]->country_id,
        "applicant_id" => $check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    } else if ($request->methode == 8) {

      $t = new \DateTime($request->testdate2);
      $p = (int)$request->methode;
      $t->modify("+30days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => $check_trademark[0]->client_id,
        "associate_id" => $check_trademark[0]->associate_id,
        "methode_id" => $check_trademark[0]->methode_id,
        "country_id" => $check_trademark[0]->country_id,
        "applicant_id" => $check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    } else if ($request->methode == 113) {

      $t = new \DateTime($request->testdate2);
      $p = (int)$request->methode;
      $t->modify("+25days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => $check_trademark[0]->client_id,
        "associate_id" => $check_trademark[0]->associate_id,
        "methode_id" => $check_trademark[0]->methode_id,
        "country_id" => $check_trademark[0]->country_id,
        "applicant_id" => $check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    } else if ($request->methode == 1327) {

      $t = new \DateTime($request->testdate2);
      $p = (int)$request->methode;
      $t->modify("+25days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => $check_trademark[0]->client_id,
        "associate_id" => $check_trademark[0]->associate_id,
        "methode_id" => $check_trademark[0]->methode_id,
        "country_id" => $check_trademark[0]->country_id,
        "applicant_id" => $check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    }
    Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
    return redirect()->route('trademarkstkts.index')->with('success', 'action done successfully');
  }

  /**
   * Display the specified resource.
   *
   * @param  int  $id
   * @return \Illuminate\Http\Response
   */
  public function show($id)
  {
    //dd($id);
    $trademarkstkt = DB::table('trade_mark_tickets')
      ->where('trade_mark_tickets.id', '=', $id)
      ->select(
        'trade_mark_tickets.id',
        'trade_mark_tickets.TKT_Type',
        'trade_mark_tickets.id',
        'trade_mark_tickets.TKT_Type',
        'trade_mark_tickets.id',
        'trade_mark_tickets.TKT_Type',
        'trade_mark_tickets.clientref',
        'trade_mark_tickets.aiptref',
        'trade_mark_tickets.folder_path',
        'trade_mark_tickets.class',
        'trade_mark_tickets.register_no',
        'trade_mark_tickets.trademark_name',
        'trade_mark_tickets.renewal_date',
        'trade_mark_tickets.img_paths',
        'trade_mark_tickets.assigned_to',
        'trade_mark_tickets.procedure_id',
        'trade_mark_tickets.methode_id',
        'trade_mark_tickets.client_id',
        'trade_mark_tickets.associate_id',
        'trade_mark_tickets.country_id',
        'trade_mark_tickets.applicant_id',
        'trade_mark_tickets.filing_no',
        'trade_mark_tickets.filing_date',
        'trade_mark_tickets.client_comments'
      )
      ->get();
    //  dd($trademarkstkt);
    $countries  = DB::select("SELECT countries.id , countries.country_name 
        FROM countries WHERE countries.deleted_at IS NULL;");
    $clients  = DB::select("SELECT clients.id , clients.client_name 
        FROM clients WHERE clients.deleted_at IS NULL;");
    $associates  = DB::select("SELECT associates.id , associates.associate_name 
        FROM associates WHERE associates.deleted_at IS NULL;");
    $methodes  = DB::select("SELECT methodes.id , methodes._methode_name , methodes.color FROM methodes WHERE id != 2646 AND methodes.deleted_at IS NULL;");
    $procedures  = DB::select("SELECT procedures.id , procedures.procedure_name FROM procedures WHERE methode_id != 2646 AND procedures.deleted_at IS NULL;");
    $users  = DB::select("SELECT users.id , users.name 
        FROM users WHERE users.deleted_at IS NULL;");
    $applicants  = DB::select("SELECT applicants.id , applicants.name 
         FROM applicants WHERE applicants.deleted_at IS NULL;");

    // Get request types for financial transactions
    $requestTypes = DB::table('actions_type_transactions')->get(['id', 'name']);

    $trademark_ticket_histories  = DB::table('trademark_ticket_histories')
      ->Join('users', 'users.id', '=', 'trademark_ticket_histories.added_by')
      ->where('trademark_ticket_histories.related_TKT', '=', $id)
      ->select(
        'trademark_ticket_histories.id',
        'trademark_ticket_histories.type',
        'trademark_ticket_histories.comment',
        'trademark_ticket_histories.file_path',
        'trademark_ticket_histories.created_at',
        'users.username'
      )
      ->get();
    //   dd($trademark_ticket_histories);
    $trademark_ticket_notifications_filing = DB::table('deadline_dates_messages')
      ->where('deadline_dates_messages.related_TKT', '=', $id)
      ->where('deadline_dates_messages.methode_id', '=', 6)
      ->where('deadline_dates_messages.current_status', '=', 1)
      ->orderBy('deadline_dates_messages.date', 'DESC')
      ->limit(1)->get();

    $trademark_ticket_notifications_underexamination = DB::table('deadline_dates_messages')
      ->where('deadline_dates_messages.related_TKT', '=', $id)
      ->where('deadline_dates_messages.methode_id', '=', 118)
      ->where('deadline_dates_messages.current_status', '=', 1)
      ->orderBy('deadline_dates_messages.date', 'DESC')
      ->limit(1)->get();

    $trademark_ticket_notifications_Acceptance = DB::table('deadline_dates_messages')
      ->where('deadline_dates_messages.related_TKT', '=', $id)
      ->where('deadline_dates_messages.methode_id', '=', 5)
      ->where('deadline_dates_messages.current_status', '=', 1)
      ->orderBy('deadline_dates_messages.date', 'DESC')
      ->limit(1)->get();

    $trademark_ticket_notifications_Published = DB::table('deadline_dates_messages')
      ->where('deadline_dates_messages.related_TKT', '=', $id)
      ->where('deadline_dates_messages.methode_id', '=', 8)
      ->where('deadline_dates_messages.current_status', '=', 1)
      ->orderBy('deadline_dates_messages.id', 'DESC')
      ->limit(1)->get();

    $trademark_ticket_notifications_Rejected = DB::table('deadline_dates_messages')
      ->where('deadline_dates_messages.related_TKT', '=', $id)
      ->where('deadline_dates_messages.methode_id', '=', 113)
      ->where('deadline_dates_messages.current_status', '=', 1)
      ->orderBy('deadline_dates_messages.date', 'DESC')
      ->limit(1)->get();

    $trademark_ticket_notifications_Final_registration = DB::table('deadline_dates_messages')
      ->where('deadline_dates_messages.related_TKT', '=', $id)
      ->where('deadline_dates_messages.methode_id', '=', 1327)
      ->where('deadline_dates_messages.current_status', '=', 1)
      ->orderBy('deadline_dates_messages.date', 'DESC')
      ->limit(1)->get();

    $trademark_ticket_notifications_current = DB::table('deadline_dates_messages')
      ->where('deadline_dates_messages.related_TKT', '=', $id)
      ->where('deadline_dates_messages.methode_id', '=', $trademarkstkt[0]->methode_id)
      ->where('deadline_dates_messages.current_status', '=', 1)
      ->limit(1)->orderBy('deadline_dates_messages.date', 'DESC')
      ->get();

    // Get comprehensive change logs for this trademark
    try {
      $auditLogs = TrademarkChangeLog::where('trademark_id', $id)
        ->with('changedBy')
        ->orderBy('created_at', 'desc')
        ->limit(50)
        ->get();
    } catch (\Exception $e) {
      Log::error('Error loading trademark change logs in show method: ' . $e->getMessage());
      $auditLogs = collect([]);
    }

    //dd($trademark_ticket_notifications_current);

    $secretaryRelatedTickets = collect([]);
    try {
      if (class_exists(\Modules\Secretary\Entities\SecretaryTicket::class)) {
        $secretaryRelatedTickets = \Modules\Secretary\Entities\SecretaryTicket::query()
          ->visibleToUser(auth()->user())
          ->where('related_trademark_id', $id)
          ->with(['creator', 'assignee', 'department'])
          ->orderByDesc('created_at')
          ->get();
      }
    } catch (\Throwable $e) {
      Log::warning('Secretary related tickets on trademark show: '.$e->getMessage());
    }

    return view('tickets.edit', compact(
      'trademarkstkt',
      'countries',
      'clients',
      'associates',
      'methodes',
      'procedures',
      'users',
      'trademark_ticket_histories',
      'applicants',
      'requestTypes',
      'trademark_ticket_notifications_filing',
      'trademark_ticket_notifications_underexamination',
      'trademark_ticket_notifications_Acceptance',
      'trademark_ticket_notifications_Published',
      'trademark_ticket_notifications_Rejected',
      'trademark_ticket_notifications_Final_registration',
      'trademark_ticket_notifications_current',
      'auditLogs',
      'secretaryRelatedTickets'
    ));
  }

  /**
   * Get audit logs for a trademark via AJAX - PRODUCTION READY
   * Fetches comprehensive change logs from trademark_change_logs table
   * 
   * @param  int  $id
   * @return \Illuminate\Http\JsonResponse
   */
  public function getAuditLogs($id)
  {
    try {
      // Get comprehensive change logs from trademark_change_logs table
      $changeLogs = TrademarkChangeLog::where('trademark_id', $id)
        ->with(['changedBy', 'oldMethode', 'newMethode', 'oldProcedure', 'newProcedure'])
        ->orderBy('created_at', 'desc')
        ->get();
      
      // Group logs by timestamp to show batched changes together
      $groupedLogs = [];
      foreach ($changeLogs as $log) {
        $timestamp = $log->created_at->format('Y-m-d H:i:s');
        
        if (!isset($groupedLogs[$timestamp])) {
          $groupedLogs[$timestamp] = [
            'id' => $log->id,
            'action' => $log->action,
            'formatted_date' => $log->created_at->format('M d, Y \a\t g:i A'),
            'user_name' => $log->changedBy ? $log->changedBy->name : 'System',
            'user_email' => $log->changedBy ? $log->changedBy->email : '',
            'ip_address' => $log->ip_address,
            'notes' => $log->notes,
            'badge_class' => $this->getChangeLogBadgeClass($log->action),
            'changes' => [],
            'changed_fields' => $log->changed_fields ?? []
          ];
        }
        
        // Add individual field changes
        if ($log->field_name) {
          $groupedLogs[$timestamp]['changes'][] = [
            'field' => $log->getFieldLabel(),
            'field_name' => $log->field_name,
            'old_value' => $log->old_value ?? 'N/A',
            'new_value' => $log->new_value ?? 'N/A'
          ];
        }
      }
      
      // Convert to array and sort by date
      $formattedLogs = array_values($groupedLogs);
      
      return response()->json([
        'success' => true,
        'logs' => $formattedLogs,
        'total' => count($formattedLogs)
      ]);
    } catch (\Exception $e) {
      Log::error('Error fetching trademark change logs: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'logs' => [],
        'message' => 'Error loading change logs: ' . $e->getMessage()
      ]);
    }
  }
  
  /**
   * Get badge CSS class for change log action
   */
  private function getChangeLogBadgeClass($action)
  {
    $badgeClasses = [
      'created' => 'badge-success',
      'updated' => 'badge-primary',
      'deleted' => 'badge-danger',
      'restored' => 'badge-info',
    ];
    
    return $badgeClasses[$action] ?? 'badge-secondary';
  }

  /**
   * Format audit log description
   */
  private function formatAuditDescription($log)
  {
    switch($log->event) {
      case 'created':
        return 'Trademark ticket created';
      case 'updated':
        if ($log->changed_fields && is_array($log->changed_fields)) {
          $fields = implode(', ', $log->changed_fields);
          return "Updated: {$fields}";
        }
        return 'Trademark ticket updated';
      case 'deleted':
        return 'Trademark ticket deleted';
      case 'restored':
        return 'Trademark ticket restored';
      default:
        return ucfirst($log->event);
    }
  }

  /**
   * Get badge CSS class for audit log event
   */
  private function getBadgeClass($event)
  {
    $badgeClasses = [
      'created' => 'badge-success',
      'updated' => 'badge-primary',
      'deleted' => 'badge-danger',
      'restored' => 'badge-info',
      'status_changed' => 'badge-warning',
      'assigned' => 'badge-info',
    ];
    
    return $badgeClasses[$event] ?? 'badge-secondary';
  }

  /**
   * Show the form for editing the specified resource.
   *
   * @param  int  $id
   * @return \Illuminate\Http\Response
   */
  public function edit($id)
  {
    //

  }

  /**
   * Update the specified resource in storage.
   *
   * @param  \Illuminate\Http\Request  $request
   * @param  int  $id
   * @return \Illuminate\Http\Response
   */
  public function update(Request $request, $id)
  {

    if ($request->hasFile('attach') || !is_null($request->comment)) {
      $this->fileUploadPost($request,  $id);
      return redirect()->back()->with('success', 'Attachment created successfully');
    } else {

      $request->validate([
        'aiptref' =>   '',
        'clientref' =>   '',
        'Name_TradeMark' =>   '',
        'client' => 'exists:clients,id',
        'associate' => 'exists:associates,id',
        'procedure' => 'exists:procedures,id',
        'methode' => 'exists:methodes,id',
        'applicant' => 'exists:applicants,id',
        'country' => 'exists:countries,id',
        'assigned' => 'exists:users,id',
        'class' => '',
        'filing_no' => '',
        'filing_date' => ''
      ]);

      $trade_mark_tickets = DB::table('trade_mark_tickets')
        ->where('id', $id)->get();
      
      // Capture OLD data before update for change logging
      $oldData = (array) $trade_mark_tickets[0];
      
      // dd($trade_mark_tickets[0]->assigned_to);
      if (is_null($request->assigned)) {
        $assigned = $trade_mark_tickets[0]->assigned_to;
      } else {
        $assigned = $request->assigned;
      }

      if (is_null($request->inputPfolderlink)) {
        $request->inputPfolderlink == 'C:\\';
      }
      
      // Prepare new data
      $newData = [
          'aiptref' =>   $request->aiptref,
          'clientref' =>  $request->clientref,
          'trademark_name' => $request->Name_TradeMark,
          'client_id' => $request->client,
          'assigned_to' =>  $assigned,
          'associate_id' => $request->associate,
          'procedure_id' => $request->procedure,
          'country_id' => $request->country,
          'applicant_id' => $request->applicant,
          'methode_id' => $request->methode,
          'register_no' => $request->registrationno,
          'filing_no' => $request->filing_no,
          'renewal_date' => $request->renewal_date,
          'filing_date' => $request->filing_date,
          'class' => $request->class,
          'folder_path' => $request->inputPfolderlink,
          'client_comments' => $request->client_comments,
          'created_at' => Carbon::today()
      ];
      
      // Update the record
      DB::table('trade_mark_tickets')
        ->where('id', $id)
        ->update($newData);

      if (!empty($newData['country_id']) && (string) ($oldData['country_id'] ?? '') !== (string) $newData['country_id']) {
        AccTransaction::syncCountryForTrademark((int) $id, (int) $newData['country_id']);
      }
      
      // Log ALL changes - PRODUCTION READY
      try {
        // Merge old data with new data for complete comparison
        $completeNewData = array_merge($oldData, $newData);
        TrademarkChangeLogger::logChanges($id, $oldData, $completeNewData, 'updated', 'Trademark ticket updated via edit form');
        
        // Log specific status change if methode changed
        if ($oldData['methode_id'] != $newData['methode_id']) {
          TrademarkChangeLogger::logStatusChange($id, $oldData['methode_id'], $newData['methode_id'], 'Status updated by user');
        }
        
        // Log specific procedure change if procedure changed
        if ($oldData['procedure_id'] != $newData['procedure_id']) {
          TrademarkChangeLogger::logProcedureChange($id, $oldData['procedure_id'], $newData['procedure_id'], 'Procedure updated by user');
        }
      } catch (\Exception $e) {
        Log::error('Failed to log trademark changes: ' . $e->getMessage());
      }

      if ($request->hasFile('image')) {
        $file = $request->file('image');
        $extention = $file->getClientOriginalExtension();
        $filename = 'trademark_' . $id . '.' . $extention;
        Storage::put('public/TradeMarksLogo/' . $trade_mark_tickets[0]->img_paths, 'public/TradeMarksLogo/' . $trade_mark_tickets[0]->img_paths . 'old'); // keep the same folder to just rename 
        $file->move('public/TradeMarksLogo/', $filename);
        DB::table('trade_mark_tickets')
          ->where('id', $id)
          ->update([
            'img_paths' =>   $filename,
            'imageexport' =>  $filename,
          ]);
      }

      // Log changes for methode and procedure
      $oldTrademark = $trade_mark_tickets[0];
      $hasChanges = false;
      $changeData = [
        'trademark_id' => $id,
        'changed_by' => auth()->user()->id,
        'change_reason' => $request->change_reason ?? 'Updated via edit form'
      ];

      // Check for methode changes
      if ($oldTrademark->methode_id != $request->methode) {
        $changeData['old_methode_id'] = $oldTrademark->methode_id;
        $changeData['new_methode_id'] = $request->methode;
        $hasChanges = true;
      }

      // Check for procedure changes
      if ($oldTrademark->procedure_id != $request->procedure) {
        $changeData['old_procedure_id'] = $oldTrademark->procedure_id;
        $changeData['new_procedure_id'] = $request->procedure;
        $hasChanges = true;
      }

      // Create change log if there are changes
      if ($hasChanges) {
        TrademarkChangeLog::create($changeData);
      }

      TrademarkTicketHistory::create([
        'type' => 'status update',
        'comment' => 'updated the trademark',
        'status' => 'updateed successfully',
        'related_TKT' => $id,
        'added_by' => auth()->user()->id,
        'created_at' => now()
      ]);



      //dd($check_trademark[0]->methode_id);

    }

    $check_trademark = DB::table('trade_mark_tickets')->where('trade_mark_tickets.id', "=", $id)->get();

    if (!is_null($request->testdate2)  && $request->methode == 6) {

      $t = new \DateTime($request->testdate2);
      //$p= (int)$request->methode;
      $t->modify("+2days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      //to employee

      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => (int)$check_trademark[0]->client_id,
        "associate_id" => (int)$check_trademark[0]->associate_id,
        "methode_id" => (int)$request->methode,
        "country_id" => (int)$check_trademark[0]->country_id,
        "applicant_id" => (int)$check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    } else if (!is_null($request->testdate2) &&  $request->methode == 118) {

      $t = new \DateTime($request->testdate2);
      //$p= (int)$request->methode;
      $t->modify("+3months")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));

      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => (int)$check_trademark[0]->client_id,
        "associate_id" => (int)$check_trademark[0]->associate_id,
        "methode_id" => (int)$request->methode,
        "country_id" => (int)$check_trademark[0]->country_id,
        "applicant_id" => (int)$check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    } else if (!is_null($request->testdate2) &&  $request->methode == 5) {
      $t = new \DateTime($request->testdate2);
      //$p= (int)$request->methode;
      $t->modify("+25days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => (int)$check_trademark[0]->client_id,
        "associate_id" => (int)$check_trademark[0]->associate_id,
        "methode_id" => (int)$request->methode,
        "country_id" => (int)$check_trademark[0]->country_id,
        "applicant_id" => (int)$check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    } else if (!is_null($request->testdate2) &&  $request->methode == 8) {
      //dd((int)$request->client_id);
      $t = new \DateTime($request->testdate2);
      //$p= (int)$request->methode;
      $t->modify("+30days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => (int)$check_trademark[0]->client_id,
        "associate_id" => (int)$check_trademark[0]->associate_id,
        "methode_id" => (int)$request->methode,
        "country_id" => (int)$check_trademark[0]->country_id,
        "applicant_id" => (int)$check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    } else if (!is_null($request->testdate2) &&  $request->methode == 113) {

      $t = new \DateTime($request->testdate2);
      //$p= (int)$request->methode;
      $t->modify("+25days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => $check_trademark[0]->assigned_to,
        "client_id" => (int)$check_trademark[0]->client_id,
        "associate_id" => (int)$check_trademark[0]->associate_id,
        "methode_id" => (int)$request->methode,
        "country_id" => (int)$check_trademark[0]->country_id,
        "applicant_id" => (int)$check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    } else if (!is_null($request->testdate2) &&  $request->methode == 1327) {
      //dd($check_trademark[0]->assigned_to);
      $t = new \DateTime($request->testdate2);
      //$p= (int)$request->methode;
      $t->modify("+25days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => (int)$check_trademark[0]->assigned_to,
        "client_id" => (int)$check_trademark[0]->client_id,
        "associate_id" => (int)$check_trademark[0]->associate_id,
        "methode_id" => (int)$request->methode,
        "country_id" => (int)$check_trademark[0]->country_id,
        "applicant_id" => (int)$check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    } else if (!is_null($request->testdate2) &&  $request->methode == 2665) {
      //dd($check_trademark[0]->assigned_to);
      $t = new \DateTime($request->testdate2);
      //$p= (int)$request->methode;
      $t->modify("+25days")->format('Y-m-d');
      $formattedDate = $t->format('Y-m-d');
      $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
      DB::table('deadline_dates_messages')->insert([
        "predate" => $dayTowBefore,
        "date" => $formattedDate,
        "current_status" => 1, //latest update
        "noti_to" => (int)$check_trademark[0]->assigned_to,
        "client_id" => (int)$check_trademark[0]->client_id,
        "associate_id" => (int)$check_trademark[0]->associate_id,
        "methode_id" => (int)$request->methode,
        "country_id" => (int)$check_trademark[0]->country_id,
        "applicant_id" => (int)$check_trademark[0]->applicant_id,
        "related_TKT" => $id,
        "added_by" => auth()->user()->id,
        "created_at" => Carbon::today()
      ]);
    }




    Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
    return redirect()->route('trademarkstkts.index')->with('success', 'action done successfully');
  }




  private function fileUploadPost(Request $request, $id)
  {
    if ($request->hasFile('attach')) {

      $request->validate([
        'comment' => 'required|max:250',
        'attach' => 'required|mimes:pdf,xlsx,csv,docx,doc',
      ]);
      $fileName = uniqid() . '_' . $id . '_' . auth()->user()->id . '.' . $request->attach->extension();
      $filePath = $request->attach->move(public_path('/Public/TM_files'), $fileName);
      TrademarkTicketHistory::create([
        'type' => 'attachment Upload',
        'comment' => $request->comment,
        'status' => 'Uploaded successfully',
        'file_path' => $fileName,
        'related_TKT' => $id,
        'added_by' => auth()->user()->id,
        'created_at' => now()
      ]);
      Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
      return redirect()->back()->with('success', 'Attachment created successfully');
    } else {
      $request->validate([
        'comment' => 'required|max:250',
        'attach' => 'mimes:pdf,xlsx,csv,docx,doc',
      ]);

      TrademarkTicketHistory::create([
        'type' => 'commment',
        'comment' => $request->comment,
        'status' => 'Uploaded successfully',
        'file_path' => null,
        'related_TKT' => $id,
        'added_by' => auth()->user()->id,
        'created_at' => now()
      ]);

      Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
      return redirect()->back()->with('success', 'Attachment created successfully');
    }
  }

  /**
   * Remove the specified resource from storage.
   *
   * @param  int  $id
   * @return \Illuminate\Http\Response
   */
  public function destroy($id)
  {
    // Only allow user_id == 1 to delete trademarks
    if (auth()->id() != 1) {
      Log::warning('Unauthorized delete attempt', [
        'user_id' => auth()->id(),
        'trademark_id' => $id
      ]);
      return redirect()->back()->with('error', 'You do not have permission to delete trademarks.');
    }

    try {
      // Get the trademark before deletion
      $trademark = TradeMarkTicket::findOrFail($id);
      $trademarkName = $trademark->trademark_name;
      $trademarkId = $trademark->id;

      // Log the deletion before deleting
      Log::info('Trademark deletion initiated', [
        'trademark_id' => $id,
        'trademark_name' => $trademarkName,
        'deleted_by' => auth()->user()->name,
        'deleted_by_id' => auth()->id()
      ]);

      // Create history entry before deletion
      TrademarkTicketHistory::create([
        'type' => 'deletion',
        'comment' => 'Trademark deleted by ' . auth()->user()->name,
        'status' => 'deleted',
        'related_TKT' => $id,
        'added_by' => auth()->user()->id,
        'created_at' => now()
      ]);

      // Log change in change log if it exists
      if (class_exists('App\Models\TrademarkChangeLog')) {
        try {
          TrademarkChangeLog::create([
            'trademark_id' => $id,
            'user_id' => auth()->id(),
            'action' => 'deleted',
            'notes' => 'Trademark deleted by ' . auth()->user()->name,
            'created_at' => now()
          ]);
        } catch (\Exception $e) {
          Log::warning('Could not create change log entry for deletion: ' . $e->getMessage());
        }
      }

      // Delete related records
      // Delete deadline messages
      DB::table('deadline_dates_messages')
        ->where('related_TKT', $id)
        ->delete();

      // Delete trademark ticket histories
      DB::table('trademark_ticket_histories')
        ->where('related_TKT', $id)
        ->delete();

      // Delete change logs
      try {
        DB::table('trademark_change_logs')
          ->where('trademark_id', $id)
          ->delete();
      } catch (\Exception $e) {
        Log::warning('Could not delete change logs: ' . $e->getMessage());
      }

      // Delete the trademark itself
      $trademark->delete();

      Log::info('Trademark deleted successfully', [
        'trademark_id' => $id,
        'trademark_name' => $trademarkName,
        'deleted_by' => auth()->user()->name
      ]);

      return redirect()->route('trademarkstkts.index')->with('success', 'Trademark "' . $trademarkName . '" has been deleted successfully.');

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
      Log::error('Trademark not found for deletion', [
        'trademark_id' => $id,
        'user_id' => auth()->id()
      ]);
      return redirect()->back()->with('error', 'Trademark not found.');
    } catch (\Exception $e) {
      Log::error('Error deleting trademark: ' . $e->getMessage(), [
        'trademark_id' => $id,
        'user_id' => auth()->id(),
        'trace' => $e->getTraceAsString()
      ]);
      return redirect()->back()->with('error', 'An error occurred while deleting the trademark. Please try again.');
    }
  }


  function request_report(Request $request)
  {
    $countries  = DB::table('countries')
      //   ->where('countries.country_name', "like", "%" . $request->search . "%")
      ->whereNull('deleted_at')
      ->get(['id', 'country_name']);
    $clients  = DB::table('clients')
      //  ->where('clients.client_name', "like", "%" . $request->search . "%")
      ->whereNull('deleted_at')
      ->get(['id', 'client_name']);
    $associates  = DB::table('associates')
      //  ->where('associates.associate_name', "like", "%" . $request->search . "%") 
      ->whereNull('deleted_at')
      ->get(['id', 'associate_name']);

    //$methodes  = DB::select("SELECT methodes.id , methodes._methode_name , methodes.color FROM methodes WHERE id != 2646;");
    //$procedures  = DB::select("SELECT procedures.id , procedures.procedure_name FROM procedures WHERE methode_id != 2646  ;");

    $methodes  = DB::table('methodes')
      //->where('methodes.id', != ,2646)
      ->whereNull('deleted_at')
      ->get(['id', '_methode_name']);
    $procedures  = DB::table('procedures')
      //->where('procedures.methode_id', != ,2646)
      ->whereNull('deleted_at')
      ->get(['id', 'procedure_name']);
    $users  = DB::table('users')
      //  ->where('users.name', "like", "%" . $request->search . "%")
      ->whereNull('deleted_at')
      ->get(['id', 'username']);

    $applicants  = DB::select("SELECT applicants.id , applicants.name 
         FROM applicants WHERE applicants.deleted_at IS NULL");
    Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
    return view('trademarkstkts-report', compact('countries', 'clients', 'associates', 'methodes', 'procedures', 'users', 'applicants'));
  }

  function report(Request $request)
  {

    //$request->has('procedures')  $request->has('countries') $request->has('methodes') $request->has('associates') $request->has('clients') $request->has('applicant')

    if (!is_null($request->search) && ($request->has('procedures') || $request->has('countries') || $request->has('associates') || $request->has('clients') || $request->has('applicant') || $request->has('type'))) {

      $query = TradeMarkTicket::query();

      if ($request->has('search') &&  $request->search != null && $request->has('type') && (int)$request->type != null && (int)$request->type == 1) {
        $query //->where('trade_mark_tickets.trademark_name', "like", "%" . $request->search . "%");
          ->where('trademark_name', '=', $request->search)
          ->orWhere('trademark_name', 'LIKE', "%$request->search%")
          ->orWhereRaw('SOUNDEX(trademark_name) = SOUNDEX(?)', [$request->search])
          ->orderByRaw(
            "CASE 
                                    WHEN trademark_name = ? THEN 1
                                    WHEN trademark_name LIKE ? THEN 2
                                    ELSE 3
                                END",
            [$request->search, "%$request->search%"]
          )
          ->orderBy('trademark_name', 'ASC'); // Secondary sorting by name
      }
      if ($request->has('search') &&  $request->search != null && $request->has('type') && (int)$request->type != null && (int)$request->type == 2) {
        $query->where('trade_mark_tickets.aiptref', $request->search);
      }
      if ($request->has('search') &&  $request->search != null && $request->has('type') && (int)$request->type != null && (int)$request->type == 3) {
        $query->where('trade_mark_tickets.filing_no', '=', $request->search);
      }
      if ($request->has('search') &&  $request->search != null && $request->has('type') && (int)$request->type != null && (int)$request->type == 4) {
        $query->where('trade_mark_tickets.register_no', '=', $request->search);
      }

      if ($request->has('procedures') && (int)$request->procedures != null) {
        $query->where('procedure_id', (int)$request->input('procedures'));
      }
      if ($request->has('countries') && (int)$request->countries != null) {
        $query->where('country_id', (int)$request->input('countries'));
      }
      if ($request->has('methodes') && (int)$request->methodes != null) {
        $query->where('methode_id', (int)$request->input('methodes'));
      }
      if ($request->has('associates') && (int)$request->associates != null) {
        $query->where('associate_id', (int)$request->input('associates'));
      }
      if ($request->has('clients') && (int)$request->clients != null) {
        $query->where('client_id', (int)$request->input('clients'));
      }
      if ($request->has('users') && (int)$request->users != null) {
        $query->where('assigned_to', (int)$request->input('users'));
      }
      if ($request->has('applicant') && (int)$request->applicant != null) {
        $query->where('applicant_id', (int)$request->input('applicant'));
      }


      $ids =  $query->select('id')->get();
      $count  =  $query->count();
      $paginatedItems =  $query
        ->select(
          'id',
          'procedure_id',
          'applicant_id',
          'associate_id',
          'trademark_name',
          'aiptref',
          'img_paths',
          'class',
          'filing_no',
          'filing_date',
          'renewal_date',
          'client_id',
          'methode_id'
        )
        ->paginate(5);
      if ($request->input('countries') != 0) {
        $countriesvalue  = DB::table('countries')
          ->where('id', $request->input('countries'))
          ->get(['country_name']);
        $countries = $countriesvalue[0]->country_name;
      } else {
        $countries = null;
      }

      // Log the request for debugging
      Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
      Log::info($query->toSql());
      Log::info($query->getBindings());
      return view('trademarkstkts-report-result-query', compact('paginatedItems', 'countries', 'count', 'ids'))
        ->with('i', (request()->input('page', 1) - 1) * 5);
    } else if (is_null($request->search)) {
      $query = TradeMarkTicket::query();
      if ($request->has('procedures') && (int)$request->procedures != null) {
        $query->where('procedure_id', (int)$request->input('procedures'));
      }
      if ($request->has('countries') && (int)$request->countries != null) {
        $query->where('country_id', (int)$request->input('countries'));
      }
      if ($request->has('methodes') && (int)$request->methodes != null) {
        $query->where('methode_id', (int)$request->input('methodes'));
      }
      if ($request->has('associates') && (int)$request->associates != null) {
        $query->where('associate_id', (int)$request->input('associates'));
      }
      if ($request->has('clients') && (int)$request->clients != null) {
        $query->where('client_id', (int)$request->input('clients'));
      }
      if ($request->has('users') && (int)$request->users != null) {
        $query->where('assigned_to', (int)$request->input('users'));
      }
      if ($request->has('applicant') && (int)$request->applicant != null) {
        $query->where('applicant_id', (int)$request->input('applicant'));
      }
      if ($request->has('ends_at') && $request->has('starts_at') && (int)$request->starts_at != null && (int)$request->ends_at != null) {
        $query->whereBetween('filing_date', [$request->starts_at, $request->ends_at]);
      }
      if ($request->has('starts_create_at') && $request->has('ends_create_at') && (int)$request->starts_create_at != null && (int)$request->ends_create_at != null) {
        $query->whereBetween('created_at', [$request->starts_create_at, $request->ends_create_at]);
      }

      if ($request->has('starts_renewal') && $request->has('ends_renewal') &&  $request->starts_renewal != null && $request->ends_renewal != null) {
        $query->whereBetween('renewal_date', [$request->starts_renewal, $request->ends_renewal]);
      }
      $ids =  $query->select('id')->get();
      $count  =  $query->count();
      $paginatedItems =  $query
        ->select(
          'id',
          'procedure_id',
          'applicant_id',
          'associate_id',
          'trademark_name',
          'aiptref',
          'img_paths',
          'class',
          'filing_no',
          'filing_date',
          'renewal_date',
          'client_id',
          'methode_id'
        )
        ->paginate(5);
      if ($request->input('countries') != 0) {
        $countriesvalue  = DB::table('countries')
          ->where('id', $request->input('countries'))
          ->get(['country_name']);
        $countries = $countriesvalue[0]->country_name;
      } else {
        $countries = null;
      }

      // Log the request for debugging
      Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
      Log::info($query->toSql());
      Log::info($query->getBindings());
      return view('trademarkstkts-report-result-query', compact('paginatedItems', 'countries', 'count', 'ids'))
        ->with('i', (request()->input('page', 1) - 1) * 5);
    }
  }

  public function excel(Request $request)
  {
    try {
      //  return abort(401);

      Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
      
      // Validate the request
      if (!$request->has('fname') || !is_array($request->fname) || empty($request->fname)) {
        Log::error('TradeMarksController: Invalid fname parameter for Excel export', [
          'fname' => $request->fname,
          'user_id' => auth()->id()
        ]);
        return redirect()->back()->with('error', 'No trademark tickets selected for export.');
      }

      // Limit the number of records to prevent memory issues
      $maxRecords = 1000;
      $limitedFname = array_slice($request->fname, 0, $maxRecords);
      
      if (count($request->fname) > $maxRecords) {
        Log::warning('TradeMarksController: Limited Excel export records', [
          'original_count' => count($request->fname),
          'limited_count' => count($limitedFname),
          'user_id' => auth()->id()
        ]);
      }

      return Excel::download(new TradeMarkTicketExport($limitedFname), 'Download_TradeMarks_' . date('Y-m-d_H-i-s') . '.xlsx');
      
    } catch (\Exception $e) {
      Log::error('TradeMarksController: Error in Excel export', [
        'error' => $e->getMessage(),
        'fname' => $request->fname ?? 'not_provided',
        'user_id' => auth()->id()
      ]);
      
      return redirect()->back()->with('error', 'An error occurred while generating the Excel file. Please try again or contact support.');
    }
  }

  public function pdf(Request $request)
  {
    $trademarkstkts = TradeMarkTicket::whereIn('id', $request->fname)->get();
    $countries = $request->cntry;
    $count = $request->cont;
    Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
    return view('trademarkstkts-report-pdf', compact('trademarkstkts', 'countries', 'count'));
  }


  //public function pdf(Request $request)
  //{
  // Log the request data and user name
  //Log::info(json_encode($request->all()) . '/' . auth()->user()->name);

  // Get data from request
  ///$trademarkstkts = TradeMarkTicket::whereIn('id', $request->fname)->get();
  //$countries = $request->cntry;
  //$count = $request->cont;

  // Prepare data for the view
  //  $data = [
  //      'title' => 'Sample PDF',
  //      'trademarkstkts' => $trademarkstkts,
  //       'countries' => $countries,
  //        'count' => $count,
  //     ];

  // Load PDF view and return download
  //      $pdf = Pdf::loadView('trademarkstkts-report-pdf', $data);
  //       return $pdf->download('trademarkstkts-report-pdf.pdf');
  // }

  public function downloadFile($file_name) {}

  function trademarkstktspython(Request $request)
  {

    $path = request()->query('path');

    $array = explode('/', $path);

    // $arr2 = $array = explode('.', $array[2]);
    $img = $array[2];
    //$array = explode('.', $id);
    $check_trademark = TradeMarkTicket::where('img_paths', $img)->get();

    if (count($check_trademark) != 0) {
      Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
      return redirect()->route('trademarkstkts.show', $check_trademark[0]->id)->with('success2', 'check the trademark');
    } else {
      Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
      return redirect()->route('trademarkstkts.index')->with('success', 'no trademark found');
    }
  }



  function addRequest($id)
  {
    if (auth()->user()->department_id == 8) {
      $id_case =  DB::table('li_cases')
        ->insertGetId([
          'aiptref' => null,
          'department' =>  null,
          'Case_Number' =>  null,
          'title' =>  null,
          'client_id' =>  null,
          'attorney_id' => null,
          'country_id' => null,
          'methode_id' => null,
          'case_type' =>   null,
          'status' =>  'open',
          'filing_date' =>   null,
          'description' =>     null,
          'added_by' =>    auth()->user()->id,
          'created_at' => Carbon::today()
        ]);

      DB::table('li_cases_ids')->insert([
        'case_id' => (int) $id_case,
        'id_tkt' => (int) $id,
        'type' => 2,
        'added_by' =>    auth()->user()->id,
        'created_at' =>  Carbon::now(),
      ]);

      $case = DB::table('li_cases')
        ->where('li_cases.id', '=', $id_case)
        ->get();
      Log::info(json_encode('add request') . '/' . auth()->user()->name);
      return redirect()->route('litigation.cases.edit', ['id' => $id_case]);

      // return view('litigation.cases.edit',compact('countries','case','clients','methodes','users','link')); 
    } else {
      return abort(401);
    }
  }

  function passeddeadlinetrademarkstkts($id)
  {
    $m = DB::table('messages')->where('id', $id)->get();
    //dd($m);
    DB::table('messages')
      ->where('id', $id)
      ->update(['department_id' => 5]);

    TrademarkTicketHistory::create([
      'type' => 'status update',
      'comment' => 'deleted a notification from Breached Tickets about :' . $m[0]->message,
      'status' => 'created successfully',
      'related_TKT' => $m[0]->title,
      'added_by' => auth()->user()->id,
      'created_at' => now()
    ]);

    Log::info(('passeddeadlinetrademarkstkts' . $id) . '/' . auth()->user()->name);
    return redirect()->route('trademarkstkts.brachedtrademarkstkts')->with('success', 'notification set as done by ' . auth()->user()->name);
  }

  function download(Request $request)
  {
    $id = $request->query('id');
    $pathToFile = public_path('Public/TM_files/' . $id);
    // Check if the file exists
    if (file_exists($pathToFile)) {
      return response()->download($pathToFile, 'TM File');
    }

    return response()->json(['error' => 'File not found'], 404);
  }

  function folders($id)
  {

    $filePath = '\\\\172.16.0.2\\Tarek';

    // Make sure to handle access permissions
    if (file_exists($filePath)) {
      header('Content-Type: application/octet-stream');
      header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
      readfile($filePath);
      exit;
    } else {
      echo "File not found.";
    }
    //$file_location = $trademarkstkt[0]->folder_path;
    //exec("start \"\" \"{$id}\"");
    //openFolder('start \"\" \"{$id}\""'); // Change this to your desired path
    return redirect()->back();
  }



  public function fetchCurrencies()
  {
    //try {
    $response = Http::get('https://open.er-api.com/v6/latest/USD');

    if ($response->successful()) {
      $json = $response->json();

      if (isset($json['rates'])) {
        return response()->json([
          'success' => true,
          'base' => 'USD',
          'rates' => $json['rates']
        ]);
      }
    }

    return response()->json([
      'error' => 'Failed to fetch rates',
      'details' => $response->body()
    ], 500);
    //} catch (\Throwable $e) {
    //    return response()->json([
    //        'error' => 'Server error',
    //        'message' => $e->getMessage()
    //    ], 500);
    //}
  }

  /**
   * Show the form for client trademark export
   */
  public function clientExportForm()
  {
    try {
      // Get all clients for the dropdown
      $clients = DB::table('clients')
        ->whereNull('deleted_at')
        ->orderBy('client_name', 'asc')
        ->get(['id', 'client_name']);

      Log::info('TradeMarksController: Client export form accessed', [
        'user_id' => auth()->id(),
        'user_name' => auth()->user()->name
      ]);

      return view('tickets.client-export-form', compact('clients'));
    } catch (\Exception $e) {
      Log::error('TradeMarksController: Error loading client export form', [
        'error' => $e->getMessage(),
        'user_id' => auth()->id()
      ]);
      return redirect()->back()->with('error', 'Error loading export form. Please try again.');
    }
  }

  /**
   * Show preview with trademark selection checkboxes
   */
  public function clientExportPreview(Request $request)
  {
    try {
      // Check if "export all" is selected
      $exportAll = $request->has('export_all') && $request->export_all == '1';

      // Validate the request with conditional date requirements
      $rules = [
        'client_id' => 'required|exists:clients,id',
      ];

      // Only require dates if "export all" is not checked
      if (!$exportAll) {
        $rules['start_date'] = 'required|date';
        $rules['end_date'] = 'required|date|after_or_equal:start_date';
      }

      $request->validate($rules);

      // Get client information
      $client = DB::table('clients')
        ->where('id', $request->client_id)
        ->first();

      if (!$client) {
        return redirect()->back()->with('error', 'Client not found.');
      }

      // Get trademarks for this client within date range
      $trademarks = DB::table('trade_mark_tickets')
        ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
        ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
        ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
        ->where('trade_mark_tickets.client_id', $request->client_id)
        ->whereBetween('trade_mark_tickets.created_at', [$request->start_date, $request->end_date])
        ->select(
          'trade_mark_tickets.id',
          'trade_mark_tickets.created_at',
          'trade_mark_tickets.aiptref',
          'procedures.procedure_name',
          'trade_mark_tickets.trademark_name',
          'trade_mark_tickets.filing_no',
          'trade_mark_tickets.class',
          'countries.country_name',
          'methodes._methode_name as status',
          'methodes.color as status_color'
        )
        ->orderBy('trade_mark_tickets.created_at', 'desc')
        ->get();

      // Calculate text color for each status based on background color
      foreach ($trademarks as $trademark) {
        if ($trademark->status_color) {
          $trademark->text_color = $this->getContrastColor($trademark->status_color);
        }
      }

      Log::info('TradeMarksController: Client export preview accessed', [
        'client_id' => $request->client_id,
        'client_name' => $client->client_name,
        'start_date' => $request->start_date,
        'end_date' => $request->end_date,
        'trademarks_count' => $trademarks->count(),
        'user_id' => auth()->id(),
        'user_name' => auth()->user()->name
      ]);

      return view('tickets.client-export-preview', [
        'client' => $client,
        'trademarks' => $trademarks,
        'start_date' => $request->start_date,
        'end_date' => $request->end_date
      ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
      return redirect()->back()
        ->withErrors($e->validator)
        ->withInput();
    } catch (\Exception $e) {
      Log::error('TradeMarksController: Error loading client export preview', [
        'error' => $e->getMessage(),
        'client_id' => $request->client_id ?? 'N/A',
        'user_id' => auth()->id()
      ]);
      return redirect()->back()->with('error', 'Error loading preview. Please try again.');
    }
  }

  /**
   * Helper function to determine text color based on background color
   */
  private function getContrastColor($hexColor)
  {
    // Remove # if present
    $hexColor = ltrim($hexColor, '#');
    
    // Convert to RGB
    $r = hexdec(substr($hexColor, 0, 2));
    $g = hexdec(substr($hexColor, 2, 2));
    $b = hexdec(substr($hexColor, 4, 2));

    // Calculate luminance
    $luminance = (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) / 255;
    
    // Return black for light backgrounds, white for dark
    return $luminance > 0.6 ? '#000000' : '#ffffff';
  }

  /**
   * Export client trademarks to Excel with dynamic column selection
   */
  public function exportClientTrademarks(Request $request)
  {
    try {
      // Check if "export all" is selected
      $exportAll = $request->has('export_all') && $request->export_all == '1';

      // Validate the request with conditional date requirements
      $rules = [
        'client_id' => 'required|exists:clients,id',
        'columns' => 'required|array|min:1',
        'columns.*' => 'required|string',
        'sort_by' => 'required|in:creation_date,filing_date,renewal_date,received_date',
        'sort_direction' => 'required|in:asc,desc'
      ];

      // Only require dates if "export all" is not checked
      if (!$exportAll) {
        $rules['start_date'] = 'required|date';
        $rules['end_date'] = 'required|date|after_or_equal:start_date';
      }

      $request->validate($rules);

      // Get client information
      $client = DB::table('clients')
        ->where('id', $request->client_id)
        ->first();

      if (!$client) {
        return redirect()->back()->with('error', 'Client not found.');
      }

      // Get selected columns and sorting options
      $selectedColumns = $request->columns;
      $sortBy = $request->sort_by;
      $sortDirection = $request->sort_direction;

      Log::info('TradeMarksController: Exporting client trademarks with selected columns', [
        'client_id' => $request->client_id,
        'client_name' => $client->client_name,
        'export_all' => $exportAll,
        'start_date' => $exportAll ? 'N/A (All records)' : $request->start_date,
        'end_date' => $exportAll ? 'N/A (All records)' : $request->end_date,
        'selected_columns' => $selectedColumns,
        'columns_count' => count($selectedColumns),
        'sort_by' => $sortBy,
        'sort_direction' => $sortDirection,
        'user_id' => auth()->id(),
        'user_name' => auth()->user()->name
      ]);

      // Generate filename
      $filename = 'Trademarks_' . str_replace(' ', '_', $client->client_name) . '_' . date('Y-m-d_H-i-s') . '.xlsx';

      // Export to Excel with selected columns and sorting
      return Excel::download(
        new ClientTrademarksExport(
          $request->client_id,
          $client->client_name,
          $exportAll ? null : $request->start_date,
          $exportAll ? null : $request->end_date,
          $selectedColumns,  // Pass selected columns to export class
          $sortBy,           // Pass sort field
          $sortDirection,    // Pass sort direction
          $exportAll         // Pass export all flag
        ),
        $filename
      );

    } catch (\Illuminate\Validation\ValidationException $e) {
      return redirect()->back()
        ->withErrors($e->validator)
        ->withInput();
    } catch (\Exception $e) {
      Log::error('TradeMarksController: Error exporting client trademarks', [
        'error' => $e->getMessage(),
        'client_id' => $request->client_id ?? 'N/A',
        'user_id' => auth()->id()
      ]);
      
      return redirect()->back()->with('error', 'An error occurred while generating the Excel file. Please try again or contact support.');
    }
  }
}
