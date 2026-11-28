<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use DB;
use App\Models\Client;
use Illuminate\Support\Facades\Log;
use App\Models\TradeMarkTicket;
use Illuminate\Support\Facades\Schema;
use App\Support\IdentityMasker;

//use Barryvdh\DomPDF\Facade as PDF;
use PDF;
class ClientsController extends Controller
{

      /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response`
     */
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:client-edit', ['only' => ['consolidateClients', 'sendtoclient', 'sendtoclientaction', 'sendtoclientprint']]);
        $this->middleware('permission:client-list', ['only' => ['countryAnalysis', 'countryAnalysisData', 'exportPdf', 'generateProfessionalReport', 'statistics']]);

        $this->middleware('auth');
        $this->middleware('permission:client-list|client-create|client-edit|client-delete', ['only' => ['index','show']]);
        $this->middleware('permission:client-create', ['only' => ['create','store']]);
        $this->middleware('permission:client-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:client-delete', ['only' => ['destroy', 'trashed', 'restore', 'forceDelete']]);
        $this->middleware('permission:client-consolidate', ['only' => ['showConsolidationForm']]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $clients = DB::select("SELECT clients.id , clients.client_name , clients.img_path , countries.country_name ,clients.code , type_clients.type_client_name  ,associates.associate_name, associates.code as associate_code, associates.id as associate_id
            FROM clients 
            INNER JOIN countries
            ON countries.id = clients.country_id
            INNER JOIN type_clients
            ON type_clients.id = clients.type_clients_id
            INNER JOIN associates
            ON associates.id = clients.associate_id
            WHERE clients.deleted_at IS NULL
            ORDER BY clients.client_name;");
          
            return view('clients.index', compact('clients'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
            $countries  = DB::select("SELECT countries.id , countries.country_name 
            FROM countries WHERE countries.deleted_at IS NULL;");
            $type_clients  = DB::select("SELECT type_clients.id , type_clients.type_client_name 
            FROM type_clients WHERE type_clients.deleted_at IS NULL;");
            $associates  = DB::select("SELECT associates.id , associates.associate_name, associates.code 
            FROM associates WHERE associates.deleted_at IS NULL;");
            return view('clients.add', compact('countries','type_clients','associates'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
          $request->validate([
            'name'=>   'required|unique:clients,client_name',
            'img_path' => 'required|image|mimes:jpg,png,jpeg|max:2048',
            'country'=> 'required|exists:countries,id',
            'type_client'=> 'required|exists:type_clients,id',
         //   'associate'=> 'required|exists:associates,id',
            
          ]); 
          $profileImage = uniqid().date('YmdHis') . "." . Str::slug($request->name) . '.'. $request->file('img_path')->extension();

          $client = Client::create([
            'client_name'=>   $request->name ,
            'country_id' => $request->country ,
            'type_clients_id' => $request->type_client,
            'added_by'=>auth()->user()->id,
            'associate_id'=>2,
            'img_path' => $profileImage,
            'following'=>null
          ]);
          if ($client) {
            $request->img_path->move('public/clientimages', $profileImage);
            Log::info(json_encode($request->all()).'/'.auth()->user()->name);

            return redirect()->route('clients.index')->with('success','Client created successfully');
          }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $countries  = DB::select("SELECT countries.id , countries.country_name 
            FROM countries WHERE countries.deleted_at IS NULL;");
        $type_clients  = DB::select("SELECT type_clients.id , type_clients.type_client_name 
            FROM type_clients WHERE type_clients.deleted_at IS NULL;");
        $client = DB::select("SELECT * 
            FROM clients where clients.id = $id AND clients.deleted_at IS NULL;");
        
        if (empty($client)) {
            return redirect()->route('clients.index')->with('error', 'Client not found or has been deleted.');
        }
        
        $associates = DB::select("SELECT associates.id , associates.associate_name, associates.code FROM associates WHERE associates.deleted_at IS NULL;");
        return view('clients.show', compact('countries','type_clients','client','associates'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $countries  = DB::select("SELECT countries.id , countries.country_name 
        FROM countries WHERE countries.deleted_at IS NULL;");
        $type_clients  = DB::select("SELECT type_clients.id , type_clients.type_client_name 
        FROM type_clients WHERE type_clients.deleted_at IS NULL;");
        $client = DB::select("SELECT * 
        FROM clients where clients.id = $id AND clients.deleted_at IS NULL;");
        
        if (empty($client)) {
            return redirect()->route('clients.index')->with('error', 'Client not found or has been deleted.');
        }
        
        $associates = DB::select("SELECT associates.id , associates.associate_name, associates.code FROM associates WHERE associates.deleted_at IS NULL;");
        return view('clients.edit', compact('countries','type_clients','client','associates'));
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
        $request->validate([
            'name'=>   IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT) ? 'required' : 'nullable',
            'code' => 'nullable|string|max:32|unique:clients,code,' . $id,
            'img_path' => 'image|mimes:jpg,png,jpeg|max:2048',
            'country'=> 'required|exists:countries,id',
            'type_client'=> 'required|exists:type_clients,id',
          //  'associate'=> 'required|exists:associates,id',
          ]); 
        //  $profileImage = uniqid().date('YmdHis') . "." . $request->name  . '.'. $request->file('img_path')->getClientOriginalExtension();
          $user = DB::select("SELECT * FROM clients where clients.id = ?;", [$id]);
       ///  dd($request);
          if(is_null($request->file('image'))){
            $profileImage = $user[0]->img_path;
          }else{
            $profileImage = uniqid().date('YmdHis') . "." . Str::slug($request->name) . '.'. $request->file('image')->extension();

          }
        //  dd($request);
        $update = [
            'country_id' =>$request->country,
            'type_clients_id' =>$request->type_client,
            'added_by'=>auth()->user()->id,
            'associate_id'=>1,
            'img_path' =>$profileImage,
            'following'=>null
        ];
        if (IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT) && $request->filled('name')) {
            $update['client_name'] = $request->name;
        }
        if ($request->filled('code')) {
            $update['code'] = strtoupper(trim($request->code));
        }
        DB::table('clients')->where('id', $id)->update($update);
        Log::info(json_encode($request->all()).'/'.auth()->user()->name);

        return redirect()->route('clients.index')->with('success','Client updated successfully');

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        // Use Eloquent model for soft delete
        $client = Client::find($id);
        
        if (!$client) {
            return redirect()->route('clients.index')->with('error', 'Client not found.');
        }
        
        // Soft delete the client
        $client->delete();
        
        Log::info("Client soft deleted: ID $id by user: " . auth()->user()->name);
        
        return redirect()->route('clients.index')->with('success', 'Client deleted successfully');
    }

    /**
     * Show the client consolidation form
     *
     * @return \Illuminate\Http\Response
     */
    public function showConsolidationForm()
    {
        $clients = DB::table('clients')
            ->select('id', 'client_name', 'code', 'country_id', 'type_clients_id', 'associate_id')
            ->whereNull('deleted_at')
            ->orderBy('client_name')
            ->get();

        return view('clients.consolidate', compact('clients'));
    }

    /**
     * Consolidate clients by updating foreign keys to point to target client
     * Source clients are preserved and not deleted
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function consolidateClients(Request $request)
    {
        $request->validate([
            'target_client_id' => 'required|exists:clients,id',
            'source_client_ids' => 'required|array|min:1',
            'source_client_ids.*' => 'exists:clients,id'
        ]);

        $targetClientId = $request->target_client_id;
        $sourceClientIds = $request->source_client_ids;

        // Prevent self-consolidation
        if (in_array($targetClientId, $sourceClientIds)) {
            return redirect()->back()->with('error', 'Target client cannot be in the source list');
        }

        try {
            DB::beginTransaction();

            // Get client names for logging
            $targetClient = DB::table('clients')->where('id', $targetClientId)->first();
            $sourceClients = DB::table('clients')->whereIn('id', $sourceClientIds)->get();

            // Update foreign keys in trade_mark_tickets table
            $updatedTickets = $this->updateTrademarkTickets($targetClientId, $sourceClientIds);

            // Update foreign keys in patent_tickets table if it exists
       //     $updatedPatents = $this->updatePatentTickets($targetClientId, $sourceClientIds);

            // Count source clients (for logging purposes only - no deletion)
            $sourceClientsCount = count($sourceClientIds);

            DB::commit();

            // Log the consolidation
            Log::info('Client consolidation completed', [
                'user' => auth()->user()->name,
                'target_client' => $targetClient->client_name,
                'source_clients' => $sourceClients->pluck('client_name'),
                'updated_tickets' => $updatedTickets,
               // 'updated_patents' => $updatedPatents,
                'source_clients_count' => $sourceClientsCount
            ]);

            $targetLabel = IdentityMasker::client($targetClient->client_name, $targetClient->code ?? null, $targetClient->id);

            return redirect()->route('clients.index')->with('success', 
                "Successfully consolidated {$sourceClientsCount} clients into '{$targetLabel}'. " .
                "Updated {$updatedTickets} trademark tickets. Source clients were preserved."
            );

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Client consolidation failed', [
                'error' => $e->getMessage(),
                'user' => auth()->user()->name
            ]);

            return redirect()->back()->with('error', 'Consolidation failed: ' . $e->getMessage());
        }
    }

    /**
     * Update foreign keys in trade_mark_tickets table
     *
     * @param int $targetClientId
     * @param array $sourceClientIds
     * @return int
     */
    private function updateTrademarkTickets($targetClientId, $sourceClientIds)
    {
        return DB::table('trade_mark_tickets')
            ->whereIn('client_id', $sourceClientIds)
            ->update(['client_id' => $targetClientId]);
    }

    /**
     * Update foreign keys in patent_tickets table
     *
     * @param int $targetClientId
     * @param array $sourceClientIds
     * @return int
     */
    private function updatePatentTickets($targetClientId, $sourceClientIds)
    {
        if (Schema::hasTable('patent_tickets')) {
            return DB::table('patent_tickets')
                ->whereIn('client_id', $sourceClientIds)
                ->update(['client_id' => $targetClientId]);
        }
        return 0;
    }
    
    function sendtoclient($id) {

         $client = DB::select("SELECT * FROM clients where clients.id = ? AND clients.deleted_at IS NULL;", [$id]);
         $countries  = DB::table('countries')->whereNull('deleted_at')->get(['id','country_name']);
         $clients  = DB::table('clients')->whereNull('deleted_at')->get(['id','client_name','code']);
         $associates  = DB::table('associates')->whereNull('deleted_at')->get(['id','associate_name','code']);
         $methodes  = DB::table('methodes')->whereNull('deleted_at')->get(['id','_methode_name']);
         $procedures  = DB::table('procedures')->whereNull('deleted_at')->get(['id','procedure_name']);
         $users  = DB::table('users')->whereNull('deleted_at')->get(['id','username']);
         
         $applicants  = DB::select("SELECT applicants.id , applicants.name, applicants.code FROM applicants WHERE applicants.deleted_at IS NULL");
     
       Log::info(json_encode($id).'/'.auth()->user()->name);

     return view('clients.send-report', compact('countries','clients','associates','methodes','procedures','users','applicants','client'));
    }

        function sendtoclientaction(Request $request) {
            
            $query = TradeMarkTicket::query();
            $query->where('client_id', (int)$request->input('name'));
            
            if ((int)$request->procedures != null) {
              $query->where('procedure_id', (int)$request->input('procedures'));
            }
            if ((int)$request->countries != null) {
              $query->where('country_id', (int)$request->input('countries'));
            }
            if ((int)$request->methodes != null) {
              $query->where('methode_id', (int)$request->input('methodes'));
            }
            if ((int)$request->associates != null) {
              $query->where('associate_id', (int)$request->input('associates'));
            }
            if ((int)$request->users != null) {
              $query->where('assigned_to', (int)$request->input('users'));
            }
            if ((int)$request->applicant != null) {
              $query->where('applicant_id', (int)$request->input('applicant'));
            }
            if ((int)$request->starts_at != null && (int)$request->ends_at != null) {
              $query->whereBetween('filing_date', [$request->starts_at, $request->ends_at]);
            }
            if ((int)$request->starts_create_at != null && (int)$request->ends_create_at != null) {
              $query->whereBetween('created_at', [$request->starts_create_at, $request->ends_create_at]);
            }
            $trademarkstktsQuery = $query->get();
              //dd($trademarkstktsQuery);
            if($request->input('countries')!=0){
               $countriesvalue  = DB::table('countries')
                 ->where('id', $request->input('countries'))
                 ->get(['country_name']);  
                 $countries = $countriesvalue[0]->country_name;
            }else{
                $countries =  'no country' ;
            }
               $client = $request->name;
            $client_name = DB::table('clients')->where('clients.id','=',(int) $client)->get();
                 
             // dd($request->name);
          
             $from = $request->starts_from;
             $to = $request->ends_to;
            
             $data = []; // Array to store processed data

             $chunkSize = 100; // Adjust based on your needs
             // Fetch the data using chunking
             $query->chunk($chunkSize, function ($records) use (&$data) {
                foreach ($records as $record) {
                    $data[] = $record->toArray(); // Store each record as an array
                }
             });
          
                 return  $this->exportPdf($data,$client_name,$from,$to,$countries);
          // Pass the processed data to the view
       //   return view('clients.print-report', compact('data','client_name','from','to','countries'));
             return redirect()->route('clients.index')->with('success','Client report downloaded successfully');
          Log::info(json_encode($request->all()).'/'.auth()->user()->name);
      //dd($trademarkstktsQuery)
        }


        private function exportPdf(array $records, $clientName, $from, $to, $countries)
        {
        if (empty($records)) {
        abort(404, 'No trademark tickets found');
        }
        
        $ticketIds = array_column($records, 'id');
        $trademarkstkts = TradeMarkTicket::whereIn('id', $ticketIds)->get();
        
        // Get comprehensive client data
        $client = DB::table('clients')
            ->leftJoin('countries', 'clients.country_id', '=', 'countries.id')
            ->leftJoin('type_clients', 'clients.type_clients_id', '=', 'type_clients.id')
            ->where('clients.id', $clientName[0]->id)
            ->select('clients.*', 'countries.country_name', 'type_clients.type_client_name')
            ->first();
        
        // Calculate statistics
        $totalCount = $trademarkstkts->count();
        $activeCount = 0;
        $pendingCount = 0;
        $expiredCount = 0;
        
        foreach ($trademarkstkts as $trademark) {
            $methode = DB::table('methodes')->where('id', $trademark->methode_id)->first();
            if ($methode) {
                $statusName = strtolower($methode->_methode_name);
                if (strpos($statusName, 'active') !== false || strpos($statusName, 'registered') !== false) {
                    $activeCount++;
                } elseif (strpos($statusName, 'pending') !== false || strpos($statusName, 'application') !== false) {
                    $pendingCount++;
                } elseif (strpos($statusName, 'expired') !== false || strpos($statusName, 'cancelled') !== false) {
                    $expiredCount++;
                }
            }
        }
        
        $data = [
        'countries' => $countries,
        'count' => $totalCount,
        'active_count' => $activeCount,
        'pending_count' => $pendingCount,
        'expired_count' => $expiredCount,
        'client_name' => $clientName,
        'client_country' => $client->country_name ?? 'N/A',
        'client_type' => $client->type_client_name ?? 'N/A',
        'trademarkstkts' => $trademarkstkts,
        'generated_at' => now()->format('Y-m-d H:i:s'),
        'generated_by' => auth()->user()->name ?? 'System',
        'from' => $from,
        'to' => $to,
        ];
        
        // Log the action
        Log::info('Professional Report Generated: ' . json_encode([
        'user' => auth()->user()->name ?? 'System',
        'client' => $clientName[0]->client_name ?? 'Unknown',
        'records_count' => $totalCount,
        'active_count' => $activeCount,
        'pending_count' => $pendingCount,
        'expired_count' => $expiredCount,
        'from' => $from,
        'to' => $to
        ]));
        
        return view('clients.professional-report', $data);
        }

    /**
     * Generate professional client report
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function generateProfessionalReport($id)
    {
        $clientId = $id;

        // Get client information
        $client = DB::table('clients')
            ->leftJoin('countries', 'clients.country_id', '=', 'countries.id')
            ->leftJoin('type_clients', 'clients.type_clients_id', '=', 'type_clients.id')
            ->where('clients.id', $clientId)
            ->select('clients.*', 'countries.country_name', 'type_clients.type_client_name')
            ->first();

        if (!$client) {
            return redirect()->back()->with('error', 'Client not found');
        }

        // Build query for trademark tickets
        $trademarkstkts = TradeMarkTicket::where('client_id', $clientId)->get();

        // Calculate statistics
        $totalCount = $trademarkstkts->count();
        $activeCount = 0;
        $pendingCount = 0;
        $expiredCount = 0;

        foreach ($trademarkstkts as $trademark) {
            $methode = DB::table('methodes')->where('id', $trademark->methode_id)->first();
            if ($methode) {
                $statusName = strtolower($methode->_methode_name);
                if (strpos($statusName, 'active') !== false || strpos($statusName, 'registered') !== false) {
                    $activeCount++;
                } elseif (strpos($statusName, 'pending') !== false || strpos($statusName, 'application') !== false) {
                    $pendingCount++;
                } elseif (strpos($statusName, 'expired') !== false || strpos($statusName, 'cancelled') !== false) {
                    $expiredCount++;
                }
            }
        }

        $data = [
            'count' => $totalCount,
            'active_count' => $activeCount,
            'pending_count' => $pendingCount,
            'expired_count' => $expiredCount,
            'client_name' => [(object)['client_name' => $client->client_name, 'id' => $client->id, 'code' => $client->code ?? null]],
            'client_country' => $client->country_name ?? 'N/A',
            'client_type' => $client->type_client_name ?? 'N/A',
            'trademarkstkts' => $trademarkstkts,
            'generated_at' => now()->format('Y-m-d H:i:s'),
            'generated_by' => auth()->user()->name ?? 'System',
            'from' => null,
            'to' => null,
        ];

        // Log the action
        Log::info('Professional Report Generated: ' . json_encode([
            'user' => auth()->user()->name ?? 'System',
            'client' => $client->client_name,
            'records_count' => $totalCount,
            'active_count' => $activeCount,
            'pending_count' => $pendingCount,
            'expired_count' => $expiredCount
        ]));

        return view('clients.professional-report', $data);
    }

    /**
     * Show comprehensive statistics dashboard
     *
     * @return \Illuminate\Http\Response
     */
    public function statistics(Request $request)
    {
        // Get search parameters
        $search = $request->get('search');
        $country_filter = $request->get('country');
        $type_filter = $request->get('type');
        
        // Get total counts
        $total_clients = DB::table('clients')->count();
        $total_trademarks = DB::table('trade_mark_tickets')->count();

        // Get new clients this month
        $new_clients_this_month = DB::table('clients')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        // Get new trademarks this month
        $new_trademarks_this_month = DB::table('trade_mark_tickets')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        // Get actual trademark status distribution from methodes table
        $status_distribution = DB::table('trade_mark_tickets')
            ->join('methodes', 'trade_mark_tickets.methode_id', '=', 'methodes.id')
            ->select('methodes._methode_name', 'methodes.color', DB::raw('COUNT(*) as count'))
            ->groupBy('methodes.id', 'methodes._methode_name', 'methodes.color')
            ->orderBy('count', 'desc')
            ->get();

        // Calculate summary counts for cards (keeping the old logic for summary)
        $active_trademarks = 0;
        $pending_trademarks = 0;
        $expired_trademarks = 0;

        foreach ($status_distribution as $status) {
            $statusName = strtolower($status->_methode_name);
            if (strpos($statusName, 'registered') !== false || strpos($statusName, 'done') !== false || strpos($statusName, 'renewed') !== false) {
                $active_trademarks += $status->count;
            } elseif (strpos($statusName, 'application') !== false || strpos($statusName, 'filed') !== false || strpos($statusName, 'published') !== false || strpos($statusName, 'examination') !== false || strpos($statusName, 'waiting') !== false || strpos($statusName, 'acceptance') !== false) {
                $pending_trademarks += $status->count;
            } elseif (strpos($statusName, 'cancelled') !== false || strpos($statusName, 'rejected') !== false || strpos($statusName, 'abandon') !== false || strpos($statusName, 'closed') !== false || strpos($statusName, 'give up') !== false) {
                $expired_trademarks += $status->count;
            }
        }

        // Get top countries by trademark count
        $top_countries = DB::table('trade_mark_tickets')
            ->join('countries', 'trade_mark_tickets.country_id', '=', 'countries.id')
            ->select('countries.country_name', DB::raw('COUNT(*) as trademark_count'))
            ->groupBy('countries.id', 'countries.country_name')
            ->orderBy('trademark_count', 'desc')
            ->limit(10)
            ->get();

        // Get top clients by trademark count
        $top_clients = DB::table('trade_mark_tickets')
            ->join('clients', 'trade_mark_tickets.client_id', '=', 'clients.id')
            ->leftJoin('countries', 'clients.country_id', '=', 'countries.id')
            ->select('clients.id', 'clients.client_name', 'clients.code', 'countries.country_name', DB::raw('COUNT(*) as trademark_count'))
            ->groupBy('clients.id', 'clients.client_name', 'clients.code', 'countries.country_name')
            ->orderBy('trademark_count', 'desc')
            ->limit(10)
            ->get();

        // Get monthly trademark registrations for the last 12 months
        $monthly_data = [];
        $monthly_labels = [];
        
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $monthly_labels[] = $date->format('M Y');
            
            $count = DB::table('trade_mark_tickets')
                ->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->count();
            
            $monthly_data[] = $count;
        }

        // Get all clients with their trademark statistics (paginated with search)
        $all_clients_query = DB::table('clients')
            ->leftJoin('countries', 'clients.country_id', '=', 'countries.id')
            ->leftJoin('type_clients', 'clients.type_clients_id', '=', 'type_clients.id')
            ->leftJoin('trade_mark_tickets', 'clients.id', '=', 'trade_mark_tickets.client_id')
            ->leftJoin('methodes', 'trade_mark_tickets.methode_id', '=', 'methodes.id')
            ->select(
                'clients.id as client_id',
                'clients.client_name',
                'clients.code',
                'countries.country_name',
                'type_clients.type_client_name',
                DB::raw('COUNT(trade_mark_tickets.id) as total_trademarks'),
                DB::raw('SUM(CASE WHEN LOWER(methodes._methode_name) LIKE "%registered%" OR LOWER(methodes._methode_name) LIKE "%done%" OR LOWER(methodes._methode_name) LIKE "%renewed%" THEN 1 ELSE 0 END) as active_trademarks'),
                DB::raw('SUM(CASE WHEN LOWER(methodes._methode_name) LIKE "%application%" OR LOWER(methodes._methode_name) LIKE "%filed%" OR LOWER(methodes._methode_name) LIKE "%published%" OR LOWER(methodes._methode_name) LIKE "%examination%" OR LOWER(methodes._methode_name) LIKE "%waiting%" OR LOWER(methodes._methode_name) LIKE "%acceptance%" THEN 1 ELSE 0 END) as pending_trademarks'),
                DB::raw('SUM(CASE WHEN LOWER(methodes._methode_name) LIKE "%cancelled%" OR LOWER(methodes._methode_name) LIKE "%rejected%" OR LOWER(methodes._methode_name) LIKE "%abandon%" OR LOWER(methodes._methode_name) LIKE "%closed%" OR LOWER(methodes._methode_name) LIKE "%give up%" THEN 1 ELSE 0 END) as expired_trademarks')
            );
        
        // Apply search filters
        if ($search) {
            $all_clients_query->where(function($query) use ($search) {
                if (IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT)) {
                    $query->where('clients.client_name', 'LIKE', "%{$search}%")
                          ->orWhere('clients.code', 'LIKE', "%{$search}%");
                } else {
                    $query->where('clients.code', 'LIKE', "%{$search}%");
                }
                $query->orWhere('countries.country_name', 'LIKE', "%{$search}%")
                      ->orWhere('type_clients.type_client_name', 'LIKE', "%{$search}%");
            });
        }
        
        if ($country_filter) {
            $all_clients_query->where('countries.country_name', $country_filter);
        }
        
        if ($type_filter) {
            $all_clients_query->where('type_clients.type_client_name', $type_filter);
        }
        
        $all_clients = $all_clients_query
            ->groupBy('clients.id', 'clients.client_name', 'clients.code', 'countries.country_name', 'type_clients.type_client_name')
            ->orderBy('total_trademarks', 'desc')
            ->paginate(25)
            ->appends($request->query());

        // Get filter data for dropdowns
        $countries = DB::table('countries')->whereNull('deleted_at')->orderBy('country_name')->get();
        $client_types = DB::table('type_clients')->whereNull('deleted_at')->orderBy('type_client_name')->get();

        $data = [
            'total_clients' => $total_clients,
            'total_trademarks' => $total_trademarks,
            'new_clients_this_month' => $new_clients_this_month,
            'new_trademarks_this_month' => $new_trademarks_this_month,
            'active_trademarks' => $active_trademarks,
            'pending_trademarks' => $pending_trademarks,
            'expired_trademarks' => $expired_trademarks,
            'status_distribution' => $status_distribution,
            'top_countries' => $top_countries,
            'top_clients' => $top_clients,
            'all_clients' => $all_clients,
            'monthly_data' => $monthly_data,
            'monthly_labels' => $monthly_labels,
            'countries' => $countries,
            'client_types' => $client_types
        ];

        // Log the action
        Log::info('Statistics Dashboard Accessed: ' . json_encode([
            'user' => auth()->user()->name ?? 'System',
            'total_clients' => $total_clients,
            'total_trademarks' => $total_trademarks
        ]));

        return view('clients.statistics', $data);
        }

    /**
     * Show soft deleted clients
     *
     * @return \Illuminate\Http\Response
     */
    public function trashed()
    {
        $clients = DB::select("SELECT clients.id , clients.client_name , clients.img_path , countries.country_name ,clients.code , type_clients.type_client_name  ,associates.associate_name, associates.code as associate_code, associates.id as associate_id, clients.deleted_at
            FROM clients 
            INNER JOIN countries
            ON countries.id = clients.country_id
            INNER JOIN type_clients
            ON type_clients.id = clients.type_clients_id
            INNER JOIN associates
            ON associates.id = clients.associate_id
            WHERE clients.deleted_at IS NOT NULL
            ORDER BY clients.deleted_at DESC;");
          
        return view('clients.trashed', compact('clients'));
    }

    /**
     * Restore a soft deleted client
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function restore($id)
    {
        $client = Client::withTrashed()->find($id);
        
        if (!$client) {
            return redirect()->route('clients.trashed')->with('error', 'Client not found.');
        }
        
        if (!$client->trashed()) {
            return redirect()->route('clients.trashed')->with('error', 'Client is not deleted.');
        }
        
        $client->restore();
        
        Log::info("Client restored: ID $id by user: " . auth()->user()->name);
        
        return redirect()->route('clients.trashed')->with('success', 'Client restored successfully');
    }

    /**
     * Permanently delete a client
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function forceDelete($id)
    {
        $client = Client::withTrashed()->find($id);
        
        if (!$client) {
            return redirect()->route('clients.trashed')->with('error', 'Client not found.');
        }
        
        if (!$client->trashed()) {
            return redirect()->route('clients.trashed')->with('error', 'Client is not deleted.');
        }
        
        $client->forceDelete();
        
        Log::info("Client permanently deleted: ID $id by user: " . auth()->user()->name);
        
        return redirect()->route('clients.trashed')->with('success', 'Client permanently deleted');
    }

    /**
     * Display country analysis page
     */
    public function countryAnalysis()
    {
        // Get countries from database
        $countries = DB::select("SELECT id, country_name, code FROM countries WHERE (deleted_at IS NULL OR deleted_at = '0000-00-00 00:00:00') ORDER BY country_name");
        
        // If no countries found, create some sample data for testing
        if (empty($countries)) {
            $countries = [
                (object)['id' => 1, 'country_name' => 'Saudi Arabia', 'code' => 'SA'],
                (object)['id' => 2, 'country_name' => 'United Arab Emirates', 'code' => 'AE'],
                (object)['id' => 3, 'country_name' => 'United States', 'code' => 'US'],
                (object)['id' => 4, 'country_name' => 'United Kingdom', 'code' => 'UK'],
                (object)['id' => 5, 'country_name' => 'Germany', 'code' => 'DE'],
            ];
        }
        
        return view('clients.country-analysis', compact('countries'));
    }

    /**
     * Get country analysis data via AJAX
     */
    public function countryAnalysisData(Request $request)
    {
        $countryId = $request->get('country_id');
        $clientId = $request->get('client_id');
        $page = $request->get('page', 1);
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search');
        
        // If client_id is provided, return per-client breakdown
        if ($clientId) {
            return $this->getClientCountryBreakdown($clientId);
        }
        
        // Base query for clients
        $baseQuery = "
            SELECT 
                c.id,
                c.client_name,
                c.code as client_code,
                c.img_path,
                c.country_id,
                co.country_name,
                co.code as country_code,
                COUNT(tmt.id) as total_trademarks,
                COUNT(CASE WHEN tmt_country.code IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') THEN tmt.id END) as gcc_trademarks,
                COUNT(CASE WHEN tmt_country.code NOT IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') OR tmt_country.code IS NULL THEN tmt.id END) as other_trademarks
            FROM clients c
            INNER JOIN countries co ON co.id = c.country_id
            LEFT JOIN trade_mark_tickets tmt ON tmt.client_id = c.id AND (tmt.deleted_at IS NULL OR tmt.deleted_at = '0000-00-00 00:00:00')
            LEFT JOIN countries tmt_country ON tmt_country.id = tmt.country_id
            WHERE (c.deleted_at IS NULL OR c.deleted_at = '0000-00-00 00:00:00')
        ";
        
        $params = [];
        
        if ($countryId) {
            $baseQuery .= " AND c.country_id = ?";
            $params[] = $countryId;
        }
        
        if ($search) {
            IdentityMasker::appendCodeOrNameSearch($baseQuery, $params, $search, IdentityMasker::TYPE_CLIENT, 'c.client_name', 'c.code');
        }
        
        $baseQuery .= " GROUP BY c.id, c.client_name, c.code, c.img_path, c.country_id, co.country_name, co.code
                       ORDER BY total_trademarks DESC, c.client_name";
        
        // Get total count for pagination
        $countQuery = "SELECT COUNT(*) as total FROM (" . $baseQuery . ") as count_table";
        $totalCount = DB::select($countQuery, $params)[0]->total;
        
        // Calculate pagination
        $offset = ($page - 1) * $perPage;
        $totalPages = ceil($totalCount / $perPage);
        
        // Add pagination to the query
        $clientQuery = $baseQuery . " LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        
        $clients = DB::select($clientQuery, $params);
        IdentityMasker::mask($clients);
        
        // Calculate totals (for all clients, not just current page)
        $totalQuery = "
            SELECT 
                COUNT(DISTINCT c.id) as total_clients,
                COUNT(tmt.id) as total_trademarks,
                COUNT(CASE WHEN tmt_country.code IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') THEN tmt.id END) as gcc_trademarks,
                COUNT(CASE WHEN tmt_country.code NOT IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') OR tmt_country.code IS NULL THEN tmt.id END) as other_trademarks
            FROM clients c
            INNER JOIN countries co ON co.id = c.country_id
            LEFT JOIN trade_mark_tickets tmt ON tmt.client_id = c.id AND (tmt.deleted_at IS NULL OR tmt.deleted_at = '0000-00-00 00:00:00')
            LEFT JOIN countries tmt_country ON tmt_country.id = tmt.country_id
            WHERE (c.deleted_at IS NULL OR c.deleted_at = '0000-00-00 00:00:00')
        ";
        
        $totalParams = [];
        
        if ($countryId) {
            $totalQuery .= " AND c.country_id = ?";
            $totalParams[] = $countryId;
        }
        
        if ($search) {
            IdentityMasker::appendCodeOrNameSearch($totalQuery, $totalParams, $search, IdentityMasker::TYPE_CLIENT, 'c.client_name', 'c.code');
        }
        
        $totals = DB::select($totalQuery, $totalParams)[0];
        
        // Get country breakdown data
        $countryBreakdownQuery = "
            SELECT 
                tmt_country.country_name,
                tmt_country.code as country_code,
                COUNT(tmt.id) as trademark_count,
                CASE 
                    WHEN tmt_country.code IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') THEN 'GCC'
                    ELSE 'Other'
                END as category
            FROM clients c
            INNER JOIN countries co ON co.id = c.country_id
            LEFT JOIN trade_mark_tickets tmt ON tmt.client_id = c.id AND (tmt.deleted_at IS NULL OR tmt.deleted_at = '0000-00-00 00:00:00')
            LEFT JOIN countries tmt_country ON tmt_country.id = tmt.country_id
            WHERE (c.deleted_at IS NULL OR c.deleted_at = '0000-00-00 00:00:00')
        ";
        
        $breakdownParams = [];
        
        if ($countryId) {
            $countryBreakdownQuery .= " AND c.country_id = ?";
            $breakdownParams[] = $countryId;
        }
        
        if ($search) {
            IdentityMasker::appendCodeOrNameSearch($countryBreakdownQuery, $breakdownParams, $search, IdentityMasker::TYPE_CLIENT, 'c.client_name', 'c.code');
        }
        
        $countryBreakdownQuery .= " GROUP BY tmt_country.id, tmt_country.country_name, tmt_country.code
                                   ORDER BY trademark_count DESC";
        
        $countryBreakdown = DB::select($countryBreakdownQuery, $breakdownParams);
        
        // Calculate percentages
        $totalTrademarks = (int)$totals->total_trademarks;
        foreach ($countryBreakdown as $country) {
            $country->percentage = $totalTrademarks > 0 ? round(($country->trademark_count / $totalTrademarks) * 100, 2) : 0;
        }
        
        return response()->json([
            'success' => true,
            'clients' => $clients,
            'pagination' => [
                'current_page' => (int)$page,
                'per_page' => (int)$perPage,
                'total' => (int)$totalCount,
                'total_pages' => (int)$totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ],
            'total_clients' => (int)$totals->total_clients,
            'total_trademarks' => (int)$totals->total_trademarks,
            'gcc_trademarks' => (int)$totals->gcc_trademarks,
            'other_trademarks' => (int)$totals->other_trademarks,
            'country_breakdown' => $countryBreakdown
        ]);
    }
    
    /**
     * Get country breakdown for a specific client
     */
    private function getClientCountryBreakdown($clientId)
    {
        // Get client info
        $client = DB::select("
            SELECT c.id, c.client_name, c.code, co.country_name, co.code as country_code
            FROM clients c
            INNER JOIN countries co ON co.id = c.country_id
            WHERE c.id = ? AND (c.deleted_at IS NULL OR c.deleted_at = '0000-00-00 00:00:00')
        ", [$clientId]);
        
        if (empty($client)) {
            return response()->json([
                'success' => false,
                'message' => 'Client not found'
            ]);
        }
        
        // Get country breakdown for this specific client
        $countryBreakdownQuery = "
            SELECT 
                tmt_country.country_name,
                tmt_country.code as country_code,
                COUNT(tmt.id) as trademark_count,
                CASE 
                    WHEN tmt_country.code IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') THEN 'GCC'
                    ELSE 'Other'
                END as category
            FROM trade_mark_tickets tmt
            LEFT JOIN countries tmt_country ON tmt_country.id = tmt.country_id
            WHERE tmt.client_id = ? 
            AND (tmt.deleted_at IS NULL OR tmt.deleted_at = '0000-00-00 00:00:00')
            GROUP BY tmt_country.id, tmt_country.country_name, tmt_country.code
            ORDER BY trademark_count DESC
        ";
        
        $countryBreakdown = DB::select($countryBreakdownQuery, [$clientId]);
        
        // Calculate total trademarks for percentage calculation
        $totalTrademarks = array_sum(array_column($countryBreakdown, 'trademark_count'));
        
        // Calculate percentages
        foreach ($countryBreakdown as $country) {
            $country->percentage = $totalTrademarks > 0 ? round(($country->trademark_count / $totalTrademarks) * 100, 2) : 0;
        }
        
        IdentityMasker::mask($client);
        
        return response()->json([
            'success' => true,
            'client_breakdown' => $countryBreakdown,
            'client_info' => $client[0]
        ]);
    }
    
}
