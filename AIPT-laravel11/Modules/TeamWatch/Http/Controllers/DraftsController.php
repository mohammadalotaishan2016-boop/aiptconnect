<?php

namespace Modules\TeamWatch\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

use Illuminate\Support\Facades\Storage;


use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Response;

use Illuminate\Pagination\LengthAwarePaginator;

use App\Mail\SendDraftEmail;
use Illuminate\Support\Facades\Mail;

use Modules\TeamWatch\Entities\Draft;
use Modules\TeamWatch\Services\TrademarkSearchService;
use Modules\TeamWatch\Http\Requests\TrademarkSearchRequest;
use App\Models\TradeMarkTicket;

use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DraftsController extends Controller
{
    /**
     * @var TrademarkSearchService
     */
    protected $searchService;

    /**
     * Constructor
     */
    public function __construct(TrademarkSearchService $searchService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:teamwatch-draft-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:teamwatch-draft-list', ['only' => ['autofiled', 'index', 'draftMail', 'show', 'tm']]);
        $this->middleware('permission:teamwatch-draft-delete', ['only' => ['destroy']]);
        $this->middleware('permission:teamwatch-draft-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:teamwatch-trademark-export', ['only' => ['exportOftFile', 'exportSearchResults']]);
        $this->middleware('permission:teamwatch-trademark-search', ['only' => ['trademarkSearch', 'searchSuggestions']]);

        $this->middleware('auth');
        $this->searchService = $searchService;
    }
    
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request)
    {

        // Get the filter values from the request
        $query = DB::table('tmw_drafts');
        
        // Apply filters if values are provided
        if ($request->has('type') && $request->type != '') {
            $query->where('status', $request->type);
        }
       
        if ($request->has('me') && $request->me != '') {
            $query->where('tmw_drafts.assigned_to', '=',auth()->user()->id);
        }

        // Get the filtered items
        $drafts = $query->leftJoin('trade_mark_tickets', 'trade_mark_tickets.id', '=', 'tmw_drafts.related_TKT')
        ->select('trade_mark_tickets.trademark_name','trade_mark_tickets.class','trade_mark_tickets.register_no','trade_mark_tickets.country_id',
        'trade_mark_tickets.client_id','trade_mark_tickets.applicant_id','trade_mark_tickets.img_paths',
        
        'tmw_drafts.img_paths as similar_img_paths','tmw_drafts.Applicant',
        'tmw_drafts.status','tmw_drafts.publication_date as similar_publication_date','tmw_drafts.filing_date as similar_filing_date',
        'tmw_drafts.filing_no as similar_filing_no','tmw_drafts.class as similar_class','tmw_drafts.country_id_similar',
        'tmw_drafts.opposition_date as similar_opposition_date','tmw_drafts.opposition_deadline as similar_opposition_deadline',
        'tmw_drafts.assigned_to' ,'tmw_drafts.id' ,'tmw_drafts.related_TKT'
        )
        //->orderBy(DB::raw('SOUNDEX(trademark_name)'), 'asc')
        ->paginate(10);
      
        return view('teamwatch::drafts.index', compact('drafts'));
     }
     
    /**
     * Professional Trademark Search
     * 
     * Provides comprehensive search capabilities including:
     * - Quick search across multiple fields
     * - Advanced filtering with multiple criteria
     * - Phonetic matching (SOUNDEX)
     * - Fuzzy search for typo tolerance
     * - Relevance scoring and result ranking
     *
     * @param TrademarkSearchRequest $request
     * @return Renderable
     */
    public function trademarkSearch(TrademarkSearchRequest $request)
    {
        try {
            // Perform search using the service
            $searchResult = $this->searchService->search($request);
            
            // Get search statistics for dashboard widgets
            $statistics = $this->searchService->getSearchStatistics();
            
            return view('teamwatch::drafts.trademark-search', [
                'results' => $searchResult['results'],
                'meta' => $searchResult['meta'],
                'filters' => $searchResult['filters'],
                'statistics' => $statistics,
                'request' => $request,
            ]);
            
        } catch (\Exception $e) {
            Log::error('Trademark Search Error: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'request' => $request->all(),
            ]);
            
            return back()->with('error', 'An error occurred while searching. Please try again.');
        }
    }

    /**
     * Get search suggestions for autocomplete (AJAX)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function searchSuggestions(Request $request)
    {
        $term = $request->input('term', '');
        
        if (strlen($term) < 2) {
            return response()->json([]);
        }
        
        try {
            $suggestions = $this->searchService->getSuggestions($term, 10);
            
            return response()->json([
                'success' => true,
                'suggestions' => $suggestions,
            ]);
        } catch (\Exception $e) {
            Log::error('Search Suggestions Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'suggestions' => [],
            ]);
        }
    }

    /**
     * Export search results (AJAX)
     *
     * @param TrademarkSearchRequest $request
     * @return \Illuminate\Http\JsonResponse|\Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function exportSearchResults(TrademarkSearchRequest $request)
    {
        try {
            // Override per_page for export to get all results
            $request->merge(['per_page' => 100]);
            $searchResult = $this->searchService->search($request);
            
            $format = $request->input('format', 'csv');
            $results = $searchResult['results']->items();
            
            if ($format === 'csv') {
                return $this->exportToCsv($results);
            }
            
            return response()->json([
                'success' => true,
                'data' => $results,
                'meta' => $searchResult['meta'],
            ]);
            
        } catch (\Exception $e) {
            Log::error('Export Search Results Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to export results.',
            ], 500);
        }
    }

    /**
     * Export results to CSV format
     *
     * @param array $results
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    private function exportToCsv(array $results)
    {
        $filename = 'trademark_search_' . date('Y-m-d_His') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];
        
        $columns = [
            'ID', 'Trademark Name', 'AIPT Ref', 'Client Ref', 'Register No',
            'Filing No', 'Filing Date', 'Class', 'Country', 'Client',
            'Applicant', 'Linked to Case', 'Created At'
        ];
        
        $callback = function () use ($results, $columns) {
            $file = fopen('php://output', 'w');
            
            // Add BOM for Excel UTF-8 compatibility
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            
            // Write header row
            fputcsv($file, $columns);
            
            // Write data rows
            foreach ($results as $row) {
                fputcsv($file, [
                    $row->id ?? '',
                    $row->trademark_name ?? '',
                    $row->aiptref ?? '',
                    $row->clientref ?? '',
                    $row->register_no ?? '',
                    $row->filing_no ?? '',
                    $row->filing_date ?? '',
                    $row->class ?? '',
                    $row->country_name ?? '',
                    $row->client_name ?? '',
                    $row->applicant_name ?? '',
                    ($row->is_linked_to_case ?? 0) ? 'Yes' : 'No',
                    $row->created_at ?? '',
                ]);
            }
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
    }

    /**
     * Legacy tm method - redirects to new search
     * Kept for backward compatibility
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse|Renderable
     */
    public function tm(Request $request)
    {
        // Map old parameters to new format
        if ($request->has('search')) {
            $request->merge(['q' => $request->input('search')]);
        }
        
        if ($request->has('linked_only') && $request->input('linked_only') == '1') {
            $request->merge(['linked_to_case' => true]);
        }
        
        // Redirect to new search with mapped parameters
        return redirect()->route('tmw.trademark.search', $request->all());
    }
    

    function autofiled(Request $request) {
        $id = (int)$request->query('id');
        $tkt = DB::table('trade_mark_tickets')
       // ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
        ->where('id',$id)
       // ->select('trade_mark_tickets.*', 'countries.country_name as countryname')
        ->get();
        
        $countries  = DB::select("SELECT countries.id , countries.country_name 
        FROM countries ;");
        return view('teamwatch::drafts.add', compact('tkt','countries'));
        

       
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        
        $countries  = DB::select("SELECT countries.id , countries.country_name 
        FROM countries ;");
        
        return view('teamwatch::drafts.add', compact('countries'));
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
         
        $tkt = DB::table('tmw_drafts')
         ->where('id',$request->ID)
         ->get();

        $id = DB::table('tmw_drafts')
            ->insertGetId([
            'status'=>'created',
            //client
            'related_TKT'=>   $request->ID ,
            //similar 
            'publication_date' =>  $request->similar_Publication_date ,
            'filing_date' =>  $request->similar_filing_date ,
            'filing_no' =>  $request->similar_filing_no ,
            'class' =>  $request->similar_class ,
            'country_id_similar' =>  $request->similar_country ,
            'img_paths' => null,
            'Applicant' => $request->similar_Applicant,
            
            'opposition_date' => $request->similar_opposition_date ,
            'opposition_deadline' => $request->similar_opposition_deadline ,
            'added_by' => auth()->user()->id,
            'assigned_to' => auth()->user()->id,
            'created_at'=> Carbon::today()
            ]);
         
            $file = $request->file('similar_attach');
            $extention = $file->getClientOriginalExtension();
          
            $filename = 'tmw'.$id.'.'.$extention;
            
            $file->move('TMW/', $filename);

            DB::table('tmw_drafts')->where('id', $id)->update(['img_paths'=>$filename]);
            
            DB::table('tmw_drafts_histories')
            ->insertGetId([
                'type'=> 'status update',
                'comment'=>'Draft created',
                'file_path'=> null,
                'related_TKT'=> $id,
                'added_by' => auth()->user()->id,
                'created_at'=>now()
              ]);

            Log::info(json_encode($request->all()).'/'.auth()->user()->name);

            return redirect()->route('tmw.drafts.index')->with('success','action done successfully');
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
    public function edit($id)
    {
       
        $countries  = DB::select("SELECT countries.id , countries.country_name 
        FROM countries ;");
        $draft = DB::table('tmw_drafts')
         ->leftJoin('trade_mark_tickets', 'trade_mark_tickets.id', '=', 'tmw_drafts.related_TKT')
         ->where('tmw_drafts.id','=' ,(int)$id)
         ->select('trade_mark_tickets.class','trade_mark_tickets.register_no','trade_mark_tickets.country_id',
         'trade_mark_tickets.client_id','trade_mark_tickets.applicant_id','trade_mark_tickets.img_paths',
         'tmw_drafts.img_paths as similar_img_paths','tmw_drafts.Applicant',
         'tmw_drafts.status','tmw_drafts.publication_date as similar_publication_date','tmw_drafts.filing_date as similar_filing_date',
         'tmw_drafts.filing_no as similar_filing_no','tmw_drafts.class as similar_class','tmw_drafts.country_id_similar',
         'tmw_drafts.opposition_date as similar_opposition_date','tmw_drafts.opposition_deadline as similar_opposition_deadline',
         'tmw_drafts.assigned_to' ,'tmw_drafts.id','tmw_drafts.related_TKT'
         )
        ->get();
        
         
        $trademark_ticket_histories  = DB::table('tmw_drafts_histories')
        ->Join('users', 'users.id', '=', 'tmw_drafts_histories.added_by')  
        ->where('tmw_drafts_histories.related_TKT','=',$id)
        ->select(
          'tmw_drafts_histories.id' , 'tmw_drafts_histories.type' , 
        'tmw_drafts_histories.comment' , 'tmw_drafts_histories.file_path' ,
        'tmw_drafts_histories.created_at' , 'users.username'
          )
        ->get();
     
        return view('teamwatch::drafts.edit', compact('draft','countries','trademark_ticket_histories'));
      //  return view('teamwatch::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
       if($request->hasFile('attach') || !is_null($request->comment)){
             $this->fileUploadPost($request ,  $id);
            return redirect()->back()->with('success','Attachment created successfully');
       }
     
        DB::table('tmw_drafts')->where('id', $id)
        ->update([
            'status'=> $request->Status ,
            //client
            'related_TKT'=>   (int)$request->ID_draft ,
            //similar 
            'publication_date' =>  $request->similar_Publication_date ,
            'filing_date' =>  $request->similar_filing_date ,
            'filing_no' =>  $request->similar_filing_no ,
            'class' =>  $request->similar_class ,
            'country_id_similar' =>  $request->similar_country ,
            'Applicant' => $request->similar_Applicant,
            'opposition_date' => $request->similar_opposition_date ,
            'opposition_deadline' => $request->similar_opposition_deadline ,
            'updated_at'=> Carbon::today()
        ]);

        $tmw_draft = DB::table('tmw_drafts')->where('id', $id)->get();
     
        if($request->hasFile('similar_attach')){
            $file = $request->file('similar_attach');
            $extention = $file->getClientOriginalExtension();
            $filename = 'tmw'.$tmw_draft[0]->id.'.'.$extention;
            Storage::put('TMW/'.$tmw_draft[0]->img_paths, 'public/TMW_old/'.$tmw_draft[0]->img_paths.'old'); // keep the same folder to just rename
            $file->move('TMW/', $filename);
            DB::table('tmw_drafts')->where('id', $tmw_draft[0]->id)->update(['img_paths'=>$filename]);
        }

        DB::table('tmw_drafts_histories')
        ->insertGetId([
            'type'=> 'status update',
            'comment'=>' Draft updated ',
            'file_path'=> null,
            'related_TKT'=> $id,
            'added_by' => auth()->user()->id,
            'created_at'=>now()
          ]);
        
        Log::info(json_encode($request->all()).'/'.auth()->user()->name);

        return redirect()->route('tmw.drafts.index')->with('success','action done successfully');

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

    
    public function exportOftFile(Request $request)
    {
        // Get all drafts with related data
        $drafts = DB::table('tmw_drafts')
            ->leftJoin('countries', 'tmw_drafts.country_id_similar', '=', 'countries.id')
            ->leftJoin('users', 'tmw_drafts.assigned_to', '=', 'users.id')
            ->select(
                'tmw_drafts.*',
                'countries.country_name',
                'tmw_drafts.Applicant as applicant_name',
                'users.name as assigned_user_name'
            )
            ->orderBy('tmw_drafts.created_at', 'desc')
            ->get();

        // Get statistics
        $totalDrafts = $drafts->count();
        $completedDrafts = $drafts->where('status', 'client responded')->count();
        $pendingDrafts = $drafts->where('status', 'created')->count();
        $rejectedDrafts = $drafts->where('status', 'rejected')->count();

        // Get status distribution
        $statusData = $drafts->groupBy('status')->map(function ($group) {
            return $group->count();
        });

        // Get monthly trends (last 6 months)
        $monthlyData = $drafts->groupBy(function ($draft) {
            return \Carbon\Carbon::parse($draft->created_at)->format('Y-m');
        })->map(function ($group) {
            return $group->count();
        });

        return view('teamwatch::drafts.mail', compact(
            'drafts',
            'totalDrafts',
            'completedDrafts', 
            'pendingDrafts',
            'rejectedDrafts',
            'statusData',
            'monthlyData'
        ));
    }

    public function draftMail($id)
    {
        // Get specific draft with related data
        $draft = DB::table('tmw_drafts')
            ->leftJoin('countries', 'tmw_drafts.country_id_similar', '=', 'countries.id')
            ->leftJoin('users', 'tmw_drafts.assigned_to', '=', 'users.id')
            ->select(
                'tmw_drafts.*',
                'countries.country_name',
                'tmw_drafts.Applicant as applicant_name',
                'users.name as assigned_user_name'
            )
            ->where('tmw_drafts.id', $id)
            ->first();

        if (!$draft) {
            abort(404, 'Draft not found');
        }

        // Get draft history
        $history = DB::table('tmw_drafts_histories')
            ->leftJoin('users', 'tmw_drafts_histories.added_by', '=', 'users.id')
            ->select(
                'tmw_drafts_histories.*',
                'users.name as added_by_name'
            )
            ->where('tmw_drafts_histories.related_TKT', $id)
            ->orderBy('tmw_drafts_histories.created_at', 'desc')
            ->get();

        return view('teamwatch::drafts.draft-mail', compact('draft', 'history'));
    }
 
 
 
    private function fileUploadPost(Request $request , $id)
    {

      //dd($request);
      if($request->hasFile('attach')){
     
        $request->validate([
          'comment' => 'required|max:500',
          'attach' => 'required|mimes:pdf,xlsx,csv,docx,doc,oft',
      ]);
        $fileName = uniqid().'_'.$id.'_'.auth()->user()->id.'.'.$request->attach->extension();

      // $fileName = uniqid().now().'_'.$id.'_'.auth()->user()->id.'.'.$request->file->extension();
     // dd($fileName);
        $filePath =  $request->attach->move('public/TMW_Draft_files/', $fileName);
    // $filePath = $request->attach->move(public_path('/public/TMW_Draft_files'), $fileName);
        //   $filePath = $request->attach->move(public_path('/Public/TMW_Draft_files'), $fileName);

    //  $filePath = $req->file('file')->storeAs('uploads', $fileName, 'public');
          DB::table('tmw_drafts_histories')
        ->insertGetId([
             'type'=> 'attachment Upload' ,
          'comment'=> $request->comment,
          
          'file_path'=> $fileName,
          'related_TKT'=> $id,
          'added_by' => auth()->user()->id,
          'created_at'=>now()
          ]);
        Log::info(json_encode($request->all()).'/'.auth()->user()->name);
      return redirect()->back()->with('success','Attachment created successfully');

      }else{
      $request->validate([
                  'comment' => 'required|max:50',
                  'attach' => 'mimes:pdf,xlsx,csv,docx,doc',
      ]);
     
       DB::table('tmw_drafts_histories')
            ->insertGetId([
                  'type'=> 'commment' ,
                'comment'=> $request->comment,
              
                'file_path'=> null,
                'related_TKT'=> $id,
                'added_by' => auth()->user()->id,
                'created_at'=>now()
              ]);

      Log::info(json_encode($request->all()).'/'.auth()->user()->name);
        return redirect()->back()->with('success','Attachment created successfully');
      }

    } 
    
    
    

}
