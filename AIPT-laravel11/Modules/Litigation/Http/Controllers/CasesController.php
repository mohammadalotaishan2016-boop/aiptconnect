<?php

namespace Modules\Litigation\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Services\CaseAuditService;
use Modules\Litigation\Services\CaseTrashService;
use Modules\Litigation\Http\Requests\CaseTrademarkRequest;
use Modules\Litigation\Services\LitigationTrademarkService;
use Modules\Litigation\Services\LinkTargetSearchService;
use App\Models\TradeMarkTicket;
use App\Models\Client;
use Illuminate\Validation\Rule;
use App\Traits\LogsErrors;
class CasesController extends Controller
{
    use LogsErrors; // Include the LogsErrors trait for error logging
     /**
    * Display a listing of the resource.
    *
    * @return \Illuminate\Http\Response
    */

    function __construct(protected CaseTrashService $caseTrashService, protected LitigationTrademarkService $trademarkService)

    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-cases-list|litigation-cases-view', ['only' => ['index','show','trashed']]);
        $this->middleware('permission:litigation-cases-create', ['only' => ['create','store','createTrademark']]);
        $this->middleware('permission:litigation-cases-edit', ['only' => ['edit','update','syncOpponentTrademarkToCase']]);
        $this->middleware('permission:litigation-cases-delete', ['only' => ['destroyCase','restore']]);
        $this->middleware('permission:litigation-cases-sync', ['only' => ['sync','linkSearch']]);
        $this->middleware('permission:litigation-cases-result', ['only' => ['result']]);
        $this->middleware('permission:litigation-cases-audit-logs', ['only' => ['getAuditLogs']]);
    }

    /**
     * Display a listing of the resource.
     * @return Renderable 
     */
    public function index()
    {
        // Increase memory limit for this operation
        ini_set('memory_limit', '2048M');
            
        // Force garbage collection
        gc_collect_cycles();
        // Get cases with related data - optimized query to prevent memory issues
        $cases = DB::table('li_cases')
        ->leftJoin('li_countries', 'li_countries.id', '=', 'li_cases.country_id')
        ->leftJoin('li_clients', 'li_clients.id', '=', 'li_cases.client_id')
        ->leftJoin('users', 'users.id', '=', 'li_cases.attorney_id')
        ->leftJoin('li_methodes', 'li_methodes.id', '=', 'li_cases.methode_id')
        ->whereNull('li_cases.deleted_at')
        ->select('li_cases.id' , 'li_cases.department' , 'li_cases.aiptref' ,'li_cases.case_number' , 'li_cases.title' ,
        'li_cases.case_type','li_cases.status' , 'li_cases.filing_date' , 'li_cases.closing_date' , 'li_cases.img_path',
        'li_countries.name','li_methodes._methode_name','li_methodes.color' ,'li_clients.client_name' ,  /*addedby*/'users.name as user')
        ->orderBy('li_cases.id', 'desc')
        ->paginate(3);
        
        // Get trademark images separately to avoid memory issues with joins
        $caseIds = $cases->pluck('id')->toArray();
        $trademarkImages = [];
        if (!empty($caseIds)) {
            $trademarkImages = DB::table('li_cases_ids')
                ->leftJoin('trade_mark_tickets', 'trade_mark_tickets.id', '=', 'li_cases_ids.id_tkt')
                ->whereIn('li_cases_ids.case_id', $caseIds)
                ->select('li_cases_ids.case_id', 'trade_mark_tickets.img_paths as tm_img_path')
                ->get()
                ->groupBy('case_id');
        }   
        // Clear memory before returning view
        unset($caseIds);
        gc_collect_cycles();
        return view('litigation::cases.index',compact('cases', 'trademarkImages'));
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        $countries  = DB::table('li_countries')->get(['id','name']);
        $clients  = DB::select("SELECT 	li_clients.id , li_clients.client_name FROM li_clients ;");
        $associates  = DB::select("SELECT 	li_associates.id , li_associates.associate_name FROM li_associates ;");
        $methodes  = DB::select("SELECT li_methodes.id,li_methodes._methode_name,li_methodes.color FROM li_methodes;");
        //$procedures  = DB::select("SELECT 	li_procedures.id , 	li_procedures.procedure_name  FROM 	li_procedures ;");
        $users  = User::withTrashed()->litigationAttorneys()->get(['id', 'name']);
             $procedures  = DB::table('li_procedures')->get(['id','procedure_name']);    
        return view('litigation::cases.add',compact('countries','clients','associates','methodes','procedures','users'));
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        // Start transaction for all operations
        DB::beginTransaction();
        
        try {
            // Log incoming request
            Log::info('Case creation request received', [
                'has_aiptref' => $request->has('aiptref'),
                'aiptref' => $request->aiptref,
                'has_type' => $request->has('type'),
                'type' => $request->type,
                'has_trademark_data' => $request->has('has_trademark_data'),
                'is_outside_trademark_case' => $request->has('is_outside_trademark_case'),
                'user' => auth()->user()->name ?? 'unknown'
            ]);
            
            // STEP 1: Validate main form fields
            $validated = $request->validate([
                'aiptref'=> 'required|string|max:255|unique:li_cases,aiptref',
                'type'=>['required', 'in:1,2,3,4'],
                'Case_Number'=> 'nullable|string',
                'Title'=> 'nullable|string',
            ], [
                'aiptref.unique' => 'This AIPT Ref is already used by another case.',
            ]);
        
            Log::info('Main form validation passed');
        
            // STEP 2: Store the case FIRST
            $caseId = DB::table('li_cases')
                ->insertGetId([
                    'aiptref'=> $request->aiptref,
                    'department'=> $request->type,
                    'case_number'=> $request->Case_Number ?? null,
                    'title'=> $request->Title ?? null,
                    'client_id'=> $request->client ? (int) $request->client : null,
                    'attorney_id'=> $request->assign ? (int) $request->assign : null,
                    'country_id'=> $request->country ? (int) $request->country : null,
                    'methode_id'=> $request->methode ? (int) $request->methode : null,
                    'case_type'=> $request->case_type ?? null,
                    'transrelated'=> $request->transrelated ? (int) $request->transrelated : 0,
                    'status'=> 'Open',
                    'filing_date'=> $request->filing_date ?? null,
                    'description'=> $request->description ?? null,
                    'associate_id'=> $request->associate ? (int) $request->associate : null,
                    'added_by'=> auth()->user()->id,
                    'created_at'=> Carbon::now(),
                    'updated_at'=> Carbon::now()
                ]);
            
            if (!$caseId || $caseId <= 0) {
                DB::rollBack();
                throw new \Exception('Failed to insert case into database - no ID returned');
            }
            
            Log::info('Case stored successfully', [
                'case_id' => $caseId,
                'aiptref' => $request->aiptref,
                'user' => auth()->user()->name
            ]);

            // Create case note
            DB::table('li_case_note')
                ->insert([
                    'case_id'=> $caseId,
                    'attorney_id'=> $request->assign ? (int) $request->assign : null,
                    'added_by'=> auth()->user()->id,
                    'note'=> 'the case created at '.Carbon::now(),
                    'created_at'=> Carbon::now(),
                ]);

            // Log case creation in audit log
            CaseAuditService::logCaseCreated($caseId, [
                'aiptref' => $request->aiptref,
                'title' => $request->Title,
                'case_number' => $request->Case_Number,
                'client_id' => $request->client,
                'attorney_id' => $request->assign,
                'country_id' => $request->country,
                'methode_id' => $request->methode,
                'case_type' => $request->case_type,
                'filing_date' => $request->filing_date,
                'description' => $request->description,
                'associate_id' => $request->associate
            ]);

            // STEP 3: If case stored successfully AND trademark checkbox is checked, store trademark using private function
            $trademarkClientId = null; // Store client ID from trademark creation
            if ($request->has('is_outside_trademark_case') && $request->is_outside_trademark_case == '1' && 
                $request->has('has_trademark_data') && $request->has_trademark_data == '1') {
                
                Log::info('Case stored successfully, now creating trademark', [
                    'case_id' => $caseId
                ]);
                
                try {
                    // Use private function to store trademark (returns array with trademark_id and client_id)
                    $request->validate(CaseTrademarkRequest::rulesFor($request, 'trademark_'), CaseTrademarkRequest::caseFormMessages());

                    $trademarkResult = $this->trademarkService->storeForCase(
                        CaseTrademarkRequest::fields($request, 'trademark_'),
                        CaseTrademarkRequest::uploads($request, 'trademark_'),
                        $caseId,
                        auth()->user()
                    );
                    
                    if (is_array($trademarkResult)) {
                        $trademarkId = $trademarkResult['trademark_id'] ?? null;
                        $trademarkClientId = $trademarkResult['li_client_id'] ?? null;
                    } else {
                        $trademarkId = $trademarkResult;
                    }
                    
                    if ($trademarkId) {
                        Log::info('Trademark stored successfully', [
                            'case_id' => $caseId,
                            'trademark_id' => $trademarkId,
                            'trademark_client_id' => $trademarkClientId
                        ]);
                    }
                } catch (\Exception $e) {
                    // If trademark creation fails, rollback everything
                    DB::rollBack();

                    $ref = $this->logError($e, 'Trademark creation failed during case creation', [
                        'case_id' => $caseId
                    ]);


                    $message = "The case was not saved because the trademark could not be created. Please try again or contact support (ref: $ref).";

                    return redirect()->back()
                        ->with('error', $message)
                        ->withInput();
                }

            }
            
            // STEP 3.5: Update case client_id if it was null and we have a client from trademark modal
            if (!$request->client && $trademarkClientId) {
                DB::table('li_cases')
                    ->where('id', $caseId)
                    ->update([
                        'client_id' => $trademarkClientId,
                        'updated_at' => Carbon::now()
                    ]);
                
                Log::info('Updated case client_id from trademark modal', [
                    'case_id' => $caseId,
                    'client_id' => $trademarkClientId
                ]);
            }

            // STEP 4: Commit transaction - everything succeeded
            DB::commit();
            
            Log::info('All operations completed successfully', [
                'case_id' => $caseId,
                'has_trademark' => $request->has('has_trademark_data'),
                'user' => auth()->user()->name
            ]);
            
            // STEP 5: Return to index cases
            return redirect()->route('litigation.cases.index')
                ->with('success', 'Case created successfully!');
                
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Rollback on validation error
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            
            Log::error('Case creation validation failed', [
                'errors' => $e->errors(),
                'user' => auth()->user()->name ?? 'unknown'
            ]);
            
            return redirect()->back()
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Exception $e) {
            // Rollback on any exception
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            $ref = $this->logError($e, 'Failed to create case', [
                'trace' => $e->getTraceAsString(),
                'user' => auth()->user()->name ?? 'unknown'
            ]);


            return redirect()->back()
                ->with('error', "Failed to create case. Please try again or contact support (ref: $ref).")
                ->withInput();

        }
    }
    


    /**
     * Sync an existing opponent trademark to a case
     * This method can be called to link an existing opponent trademark to a case
     * 
     * Usage examples:
     * 1. Via HTTP POST: POST /litigation/cases/sync-opponent-trademark/{caseId}/{opponentTrademarkId}
     *    with optional 'related_trademark_id' in request body
     * 

     * 3. Directly in code:
     *    DB::table('li_opponent_trademarks')
     *        ->where('id', $opponentTrademarkId)
     *        ->update(['case_id' => $caseId, 'updated_at' => Carbon::now()]);
     * 
     * @param int $caseId The ID of the case to sync to
     * @param int $opponentTrademarkId The ID of the opponent trademark to sync
     * @param Request $request The HTTP request; 'related_trademark_id' in the body is optional
     * @return \Illuminate\Http\JsonResponse|array Returns JSON response for HTTP calls, or array for programmatic calls
     */

    public function syncOpponentTrademarkToCase($caseId, $opponentTrademarkId, Request $request)
    {
        try {
            DB::beginTransaction();
            
            // Verify opponent trademark exists
            $opponentTrademark = DB::table('li_opponent_trademarks')
                ->where('id', $opponentTrademarkId)
                ->whereNull('deleted_at')
                ->first();
            
            if (!$opponentTrademark) {
                throw new \Exception('Opponent trademark not found or has been deleted');
            }
            
            // Verify case exists
            $case = DB::table('li_cases')->where('id', $caseId)->whereNull('deleted_at')->first();
            if (!$case) {
                throw new \Exception('Case not found');
            }
            
            // Update opponent trademark with case_id
            $updateData = [
                'case_id' => $caseId,
                'updated_at' => Carbon::now()
            ];
            
            // If related_trademark_id is provided (from request or parameter), also update it
            $relatedTrademarkId = null;
            if ($request && $request->has('related_trademark_id')) {
                $relatedTrademarkId = $request->related_trademark_id;
            }
            
            if ($relatedTrademarkId) {
                // Verify trademark exists
                $trademark = DB::table('trade_mark_tickets')
                    ->where('id', $relatedTrademarkId)
                    ->whereNull('deleted_at')
                    ->first();
                
                if (!$trademark) {
                    throw new \Exception('Related trademark not found or has been deleted');
                }
                
                $updateData['related_trademark_id'] = $relatedTrademarkId;
            }
            
            $updated = DB::table('li_opponent_trademarks')
                ->where('id', $opponentTrademarkId)
                ->update($updateData);
            
            if ($updated) {
                DB::commit();
                
                Log::info('Existing opponent trademark synced to case', [
                    'opponent_trademark_id' => $opponentTrademarkId,
                    'case_id' => $caseId,
                    'related_trademark_id' => $relatedTrademarkId,
                    'user' => auth()->user()->name
                ]);
                
                $result = [
                    'success' => true,
                    'message' => 'Opponent trademark successfully synced to case',
                    'opponent_trademark_id' => $opponentTrademarkId,
                    'case_id' => $caseId,
                    'related_trademark_id' => $relatedTrademarkId
                ];
                
                // Return JSON response for HTTP requests, array for programmatic calls
                if ($request && ($request->ajax() || $request->wantsJson())) {
                    return response()->json($result);
                }
                
                return $result;
            } else {
                throw new \Exception('Failed to update opponent trademark');
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            $ref = $this->logError($e, 'Failed to sync opponent trademark to case', [
                'opponent_trademark_id' => $opponentTrademarkId,
                'case_id' => $caseId,
                'user' => auth()->user()->name ?? 'unknown'
            ]);

            $result = [
                'success' => false,
                'message' => "Failed to sync opponent trademark. Please try again or contact support (ref: $ref)."
            ];

            
            // Return JSON response for HTTP requests, array for programmatic calls
            if ($request && ($request->ajax() || $request->wantsJson())) {
                return response()->json($result, 400);
            }
            
            return $result;
        }
    }

    /**
     * Create trademark from case creation flow (AJAX endpoint)
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createTrademark(CaseTrademarkRequest $request)
    {
        $result = $this->trademarkService->createTrademark(
            CaseTrademarkRequest::fields($request),
            CaseTrademarkRequest::uploads($request),
            $request->case_id,
            $request->case_aiptref,
            auth()->user()
        );

        if (!$result['success']) {
            return response()->json(['success' => false, 'message' => $result['message']], $result['status']);
        }

        return response()->json([
            'success' => true,
            'message' => $result['case_id']
                ? 'Trademark created successfully and linked to case'
                : 'Trademark created successfully. It will be linked to the case when the case is created.',
            'trademark_id' => $result['trademark_id'],
            'case_id' => $result['case_id'],
            'case_aiptref' => $request->case_aiptref,
        ]);
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
       
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id, LinkTargetSearchService $linkSearch)
    {
        // Increase memory limit for this operation
        ini_set('memory_limit', '2048M');
            
        // Force garbage collection
        gc_collect_cycles();
        $case = DB::table('li_cases')
        ->where('li_cases.id', '=', $id)
        ->whereNull('li_cases.deleted_at')
        ->first();       
        
        // Check if case exists
        if (!$case) {
            abort(404, 'Case not found');
        }
        
        $countries  = DB::table('li_countries')->get(['id','name']);
        $clients  = DB::table('li_clients')->select(['id', 'client_name'])->get();
        $methodes  = DB::table('li_methodes')->select(['id', '_methode_name', 'color'])->get();
        $users  = User::withTrashed()->litigationAttorneys()->get(['id', 'name']);
       
        $link = DB::table('li_cases_ids')
        ->where('li_cases_ids.case_id', '=', $id)
        ->select(['case_id','id_tkt','type'])
        ->get();

        $linkTitles = $link->mapWithKeys(fn ($lin) => [
            $lin->type . '-' . $lin->id_tkt => $linkSearch->describe((int) $lin->type, (int) $lin->id_tkt),
        ]);
        $associates  = DB::table('li_associates')->select(['id', 'associate_name'])->get();
        $procedures  = DB::table('li_procedures')->select(['id', 'procedure_name'])->get();
        
        // Check if case already has linked trademark
        $hasLinkedTrademark = DB::table('li_cases_ids')
            ->where('case_id', $id)
            ->where('type', 2) // TM type
            ->exists();
        
        $opponentTrademarks = DB::table('li_opponent_trademarks as ot')
            ->leftJoin('li_methodes as m', 'm.id', '=', 'ot.methode_id')
            ->leftJoin('trade_mark_tickets as tmt', 'tmt.id', '=', 'ot.related_trademark_id')
            ->where('ot.case_id', $id)
            ->orderBy('ot.created_at', 'desc')
            ->select([
                'ot.*',
                'm._methode_name as methode_name',
                'm.color as methode_color',
                'tmt.id as related_trademark_id',
                'tmt.aiptref as related_trademark_aiptref',
                'tmt.trademark_name as related_trademark_name',
            ])
            ->get();
        
        // Trademarks linked to this case, for the opponent modal's "Link to Related Trademark" select
        $trademarkstkt = DB::table('li_cases_ids')
            ->join('trade_mark_tickets', 'trade_mark_tickets.id', '=', 'li_cases_ids.id_tkt')
            ->where('li_cases_ids.case_id', $id)
            ->where('li_cases_ids.type', 2)
            ->whereNull('trade_mark_tickets.deleted_at')
            ->get(['trade_mark_tickets.id', 'trade_mark_tickets.trademark_name', 'trade_mark_tickets.aiptref']);

        
        // Get audit logs for this case - using direct query to avoid memory issues
        try {
            $auditLogs = DB::table('li_case_audit_logs')
                ->where('case_id', $id)
                ->orderBy('created_at', 'desc')
                
                ->get();
        } catch (\Exception $e) {
            // If audit logs fail, use empty collection
            $auditLogs = collect([]);
        }
        
        $secretaryRelatedTickets = collect([]);
        try {
            if (class_exists(\Modules\Secretary\Entities\SecretaryTicket::class)) {
                $trademarkIdsFromLinks = DB::table('li_cases_ids')
                    ->where('case_id', $id)
                    ->whereIn('type', [2, 3])
                    ->pluck('id_tkt')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
                $opponentTrademarkIds = DB::table('li_opponent_trademarks')
                    ->where('case_id', $id)
                    ->whereNotNull('related_trademark_id')
                    ->pluck('related_trademark_id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
                $trademarkIds = array_values(array_unique(array_merge($trademarkIdsFromLinks, $opponentTrademarkIds)));

                $patentIds = DB::table('li_cases_ids')
                    ->where('case_id', $id)
                    ->where('type', 1)
                    ->pluck('id_tkt')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $linkedLitigationIds = DB::table('li_cases_ids')
                    ->where('case_id', $id)
                    ->where('type', 4)
                    ->pluck('id_tkt')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $secretaryRelatedTickets = \Modules\Secretary\Entities\SecretaryTicket::query()
                    ->visibleToUser(auth()->user())
                    ->where(function ($q) use ($id, $trademarkIds, $patentIds, $linkedLitigationIds) {
                        $q->where('related_litigation_id', $id);
                        if ($trademarkIds !== []) {
                            $q->orWhereIn('related_trademark_id', $trademarkIds);
                        }
                        if ($patentIds !== []) {
                            $q->orWhereIn('related_patent_id', $patentIds);
                        }
                        if ($linkedLitigationIds !== []) {
                            $q->orWhereIn('related_litigation_id', $linkedLitigationIds);
                        }
                    })
                    ->with(['creator', 'assignee', 'department'])
                    ->orderByDesc('created_at')
                    ->get();
            }
        } catch (\Throwable $e) {
            Log::warning('Secretary related tickets on litigation case edit: '.$e->getMessage());
        }

        return view('litigation::cases.edit', compact(
            'countries',
            'case',
            'clients',
            'associates',
            'methodes',
            'users',
            'link',
            'procedures',
            'trademarkstkt',
            'linkTitles',
            'auditLogs',
            'opponentTrademarks',
            'hasLinkedTrademark',
            'secretaryRelatedTickets'
        ));
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        // Debug: Log the request data
        Log::info('Update request data:', $request->all());
        
        $case = DB::table('li_cases')
        ->leftJoin('li_procedures', 'li_procedures.id', '=', 'li_cases.procedure_id')
        ->where('li_cases.id', $id)
        ->whereNull('li_cases.deleted_at')
        ->first(['li_cases.attorney_id','li_cases.img_path','li_cases.next_procedure_date','li_procedures.procedure_name','li_procedures.id']);
        
        // Check if case exists
        if (!$case) {
            abort(404, 'Case not found');
        }

        // the AIPT ref must stay unique; the case may keep its own ref
        $request->validate([
            'aiptref' => ['required', 'string', 'max:255', Rule::unique('li_cases', 'aiptref')->ignore($id)],
        ], [
            'aiptref.unique' => 'This AIPT Ref is already used by another case.',
        ]);

        // Debug: Log the current case data
        Log::info('Current case data:', (array) $case);


        // The edit form's attorney select is named "assigned".
        $assign = $request->filled('assigned') ? (int) $request->assigned : $case->attorney_id;
       
        //if ($request->hasFile('img_path')) {
        //$fileName = uniqid().'_'.$request->id.'_'.auth()->user()->id.'.'.$request->img_path->extension();
        //$request->img_path->move(public_path('/Public/Li_files_logos'), $fileName);
        //}else{
        //   $fileName =null; 
        //}

        if($request->hasFile('img_path')){
        $file = $request->file('img_path');
        $extention = $file->getClientOriginalExtension();
       // $filename = 'case'.$id.'.'.$extention;
        Storage::put('public/Li_files_logos/'.$case->img_path, 'public/Li_files_logos/'.$case->img_path.'old'); // keep the same folder to just rename 
        $fileName = uniqid().'_'.$request->id.'_'.auth()->user()->id.'.'.$request->img_path->extension();
        $file->move('public/Li_files_logos/', $fileName);
        DB::table('li_cases')
        ->where('id', $id)
        ->update([
        'img_path'=> $fileName ,
        ]);
        
        // Log file upload
        CaseAuditService::logFileUpload($id, $fileName, 'image');
        }
    

        $updateData = [
            'aiptref' => $request->aiptref,
            'department' => $request->type,
            'case_number' => $request->Case_Number,
            'title' => $request->Title,
            'client_id' => $request->client ? (int) $request->client : null,
            'attorney_id' => $assign,
            'country_id' => $request->country ? (int) $request->country : null,
            'methode_id' => $request->methode ? (int) $request->methode : null,
            'case_type' => $request->case_type,
            'transrelated'=> $request->transrelated ? (int) $request->transrelated : 0,
            'filing_date' => $request->filing_date,
            'closing_date' => $request->closing_date,
            'description' => $request->description,
            'associate_id' => $request->associate ? (int) $request->associate : null,
            'procedure_id' => $request->procedure_id ? (int) $request->procedure_id : null,
            'next_procedure_date' => $request->next_procedure_date,
            // 'added_by' => auth()->user()->id,
            // 'created_at' => Carbon::today()
        ];
        
        // Debug: Log the update data
        Log::info('Update data being applied:', $updateData);
        
        // Get current case data for comparison
        $currentCase = DB::table('li_cases')->where('id', $id)->first();
        
        // Log comprehensive case update
        CaseAuditService::logCaseUpdated($id, $currentCase, $updateData);
        
        // Log specific procedure changes if they occurred
        if($request->next_procedure_date != $case->next_procedure_date ||
           $request->procedure_id != $case->procedure_id){
            
            // Get procedure names for better logging
            $oldProcedureName = $case->procedure_name ?? 'None';
            $newProcedureName = DB::table('li_procedures')->where('id', $request->procedure_id)->value('procedure_name') ?? 'None';
            
            CaseAuditService::logProcedureChange(
                $id, 
                $oldProcedureName, 
                $newProcedureName,
                $case->next_procedure_date,
                $request->next_procedure_date
            );
        }
        
        LiCases::where('id', (int) $id)->update($updateData);

        DB::table('li_case_note')
        ->insert([
        'case_id'=> $id,
        'attorney_id'=> null,
        'added_by'=> auth()->user()->id,
        'note'=>  'case updated',
        'created_at'=>  Carbon::now(),
        ]);
        
          if($request->next_procedure_date != $case->next_procedure_date ||
           $request->procedure_id != $case->procedure_id){
        DB::table('li_case_note')
        ->insert([
        'case_id'=> $id,
        'attorney_id'=> null,
        'added_by'=> auth()->user()->id,
        'note'=>  'the procedure changed from ' . ($case->procedure_name ?? 'None') . ' and from date ' . ($case->next_procedure_date ?? 'None') . ' to ' . ($request->next_procedure_date ?? 'None'),
        'created_at'=>  Carbon::now(),
        ]);
        }
        
        Log::info(json_encode($request->all()).'/'.auth()->user()->name);
        return redirect()->route('litigation.cases.index')->with('success','action done successfully and case updated');
    }

    /**
     * Get audit logs for a case via AJAX
     */
    public function getAuditLogs($id)
    {
        try {
            $auditLogs = DB::table('li_case_audit_logs')
                ->where('case_id', $id)
                ->orderBy('created_at', 'desc')
                 
                ->get();
            
            $formattedLogs = $auditLogs->map(function($log) {
                return [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'formatted_date' => \Carbon\Carbon::parse($log->created_at)->format('M d, Y \a\t g:i A'),
                    'user_name' => 'System User', // Simplified for now
                    'badge_class' => $this->getBadgeClass($log->action),
                    'changes' => $log->changes ? json_decode($log->changes, true) : null,
                    'field_name' => $log->field_name,
                    'old_value' => $log->old_value,
                    'new_value' => $log->new_value
                ];
            });
            
            return response()->json([
                'success' => true,
                'logs' => $formattedLogs
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'logs' => []
            ]);
        }
    }
    
    private function getBadgeClass($action)
    {
        $badgeClasses = [
            'created' => 'badge-success',
            'updated' => 'badge-primary',
            'restored' => 'badge-success',
            'deleted' => 'badge-danger',
            'status_changed' => 'badge-warning',
            'assigned' => 'badge-info',
            'procedure_changed' => 'badge-secondary',
            'procedure_completed' => 'badge-success',
            'file_uploaded' => 'badge-dark',
            'note_added' => 'badge-light'
        ];
        
        return $badgeClasses[$action] ?? 'badge-secondary';
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */

    public function destroyCase($id)
    {
        // soft delete: the case goes to the trash, its notes, hearings, documents and history stay
        if (! $this->caseTrashService->moveToTrash($id, auth()->id())) {
            return redirect()->back()
                ->with('error', 'Failed to delete case.');
        }

        return redirect()
            ->route('litigation.cases.index')
            ->with('success', 'Case moved to trash.');
    }

    /**
     * Cases in the trash.
     * @return Renderable
     */
    public function trashed()
    {
        $cases = $this->caseTrashService->trashed();

        return view('litigation::cases.trashed', compact('cases'));
    }

    /**
     * Bring a case back from the trash.
     * @param int $id
     */
    public function restore($id)
    {
        if (! $this->caseTrashService->restore($id)) {
            return redirect()->route('litigation.cases.trashed')
                ->with('error', 'Failed to restore case.');
        }

        return redirect()->route('litigation.cases.trashed')
            ->with('success', 'Case restored.');
    }

    public function sync(Request $request, $id)
    {
        $request->validate(['link' => 'required|integer|min:1', 'type' => 'required|in:1,2,3,4']);
        if (!DB::table('li_cases')->where('id', $id)->whereNull('deleted_at')->exists()) {
            return redirect()->back()->with('error', 'Sync not done');
        }

        $link =['case_id' => (int) $id, 'id_tkt' => (int) $request->link, 'type' => (int) $request->type];

        
        // a case is not linked to itself
        if ($link['type'] === 4 && $link['id_tkt'] === $link['case_id']) {
            return redirect()->back()->withInput()->with('error', 'A case cannot be linked to itself');
        }



        if (!$this->linkTargetExists($link['type'], $link['id_tkt'])) {
            return redirect()->back()->withInput()->with('error', 'No ticket with this ID was found in the selected department');
        }

        if (DB::table('li_cases_ids')->where($link)->exists()
            || !$this->trademarkService->insertCaseLink($link + ['added_by' => auth()->id(), 'created_at' => Carbon::now()])) {
            return redirect()->back()->with('error', 'This item is already synced to the case');
        }

        return redirect()->back()->with('success', 'Sync done');
    }
    
    /**
     * Select2 search for the "Link Related Case" form: tickets of the chosen department by AIPT ref or name.
     */
    public function linkSearch(Request $request, $id, LinkTargetSearchService $search)
    {
        $validated = $request->validate([
            'type' => 'required|in:1,2,3,4',
            'q' => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        return response()->json($search->search(
            (int) $validated['type'], trim($validated['q'] ?? ''), (int) ($validated['page'] ?? 1), (int) $id
        ));
    }


    /**
     * Whether the ticket a "Link Related Case" entry points to exists, by its type.
     */
    private function linkTargetExists(int $type, int $ticketId): bool
    {
        $tables = [
            1 => 'pt_patent_tkts',     // Patent & CP & Factorial Model
            2 => 'trade_mark_tickets', // Trademark
            3 => 'tmw_drafts',         // Trademark W (TeamWatch drafts)
            4 => 'li_cases',           // Litigation
        ];

        $query = DB::table($tables[$type])->where('id', $ticketId);
        if (in_array($type, [2, 4], true)) {
            $query->whereNull('deleted_at');
        }

        return $query->exists();
    }
//444633*8/3
    function result($id, $type) {
        // where a linked ticket opens, by the department chosen in "Link Related Case"
        $routes = [
            1 => 'patent.applications.edit',   // Patent & CP & Factorial Model
            2 => 'trademarkstkts.show',        // Trademark
            3 => 'tmw.drafts.show',            // Trademark W (TeamWatch drafts)
            4 => 'litigation.cases.edit',      // Litigation
        ];

        if (! isset($routes[(int) $type])) {
            abort(404);
        }

        return redirect()->route($routes[(int) $type], ['id' => (int) $id]);
    }

}
