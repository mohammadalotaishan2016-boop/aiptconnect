<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\Associate;
use DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Support\IdentityMasker;

class AssociatesController extends Controller
{

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response`
     */
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:associate-edit', ['only' => ['consolidateAssociates']]);

        $this->middleware('auth');
        $this->middleware('permission:associate-list|associate-create|associate-edit|associate-delete', ['only' => ['index','show']]);
        $this->middleware('permission:associate-create', ['only' => ['create','store']]);
        $this->middleware('permission:associate-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:associate-delete', ['only' => ['destroy', 'trashed', 'restore', 'forceDelete']]);
        $this->middleware('permission:associate-consolidate', ['only' => ['showConsolidationForm']]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $associates = DB::select("SELECT associates.id , associates.img_path , associates.associate_name, associates.code   , countries.country_name
        ,  users.username
        FROM associates 
        INNER JOIN countries
        ON countries.id = associates.country_id
        INNER JOIN users
        ON users.id = associates.added_by
        WHERE associates.deleted_at IS NULL
        ORDER BY associates.associate_name;");
        // dd($associates);
        return view('associates.index', compact('associates'));      
        //associates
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
        return view('associates.add', compact('countries'));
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
            'name'=>   'required|unique:associates,associate_name',
            'img_path' => 'image|mimes:jpg,png,jpeg|max:2048',      
            'country'=> 'required|exists:countries,id', 
            ]);
            //     dd($request);
            $profileImage = uniqid().date('YmdHis') . "." . Str::slug($request->name) . '.'. $request->file('img_path')->extension();
            $associate = Associate::create([
            'associate_name'=>   $request->name ,
            'img_path' => $profileImage ,
            'country_id' => $request->country,
            'added_by' => auth()->user()->id,
            ]);
            if ($associate) {
                $request->img_path->move('public/associateimage', $profileImage);
                Log::info(json_encode($request->all()).'/'.auth()->user()->name);

                return redirect()->route('associates.index')->with('success','Associate created successfully');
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

        $users  = DB::select("SELECT users.id , users.username 
        FROM users WHERE users.deleted_at IS NULL;");

        $associate = DB::select("SELECT * FROM associates Where associates.id = ? AND associates.deleted_at IS NULL;", [$id]);

        if (empty($associate)) {
            return redirect()->route('associates.index')->with('error', 'Associate not found or has been deleted.');
        }

        return view('associates.show', compact('countries','users','associate'));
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

        $users  = DB::select("SELECT users.id , users.username 
        FROM users WHERE users.deleted_at IS NULL;");

        $associate = DB::select("SELECT *
         FROM associates Where associates.id = $id AND associates.deleted_at IS NULL;");
        
        if (empty($associate)) {
            return redirect()->route('associates.index')->with('error', 'Associate not found or has been deleted.');
        }
        
        //   dd($associate[0]->country_id);
        return view('associates.edit', compact('countries','users','associate'));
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
        'name'=>   IdentityMasker::canSee(IdentityMasker::TYPE_ASSOCIATE) ? 'required' : 'nullable',
        'code' => 'nullable|string|max:32|unique:associates,code,' . $id,
        'img_path' => 'image|mimes:jpg,png,jpeg|max:2048',      
        'country'=> 'required|exists:countries,id', 
        ]); 
        //     dd($request);
        $associate = DB::select("SELECT * FROM associates where associates.id = ?;", [$id]);
        $payload = [
        'country_id' => $request->country,
        'added_by' => auth()->user()->id,  
        ];
        if (IdentityMasker::canSee(IdentityMasker::TYPE_ASSOCIATE) && $request->filled('name')) {
            $payload['associate_name'] = $request->name;
        }
        if ($request->filled('code')) {
            $payload['code'] = strtoupper(trim($request->code));
        }
        if($request->file('image')){
        $profileImage = uniqid().date('YmdHis') . "." . Str::slug($request->name) . '.'. $request->file('img_path')->extension();
        $payload['img_path'] = $profileImage;
        $associate = DB::table('associates')
        ->where('id', $id)
        ->update($payload);
        if ($associate) {
        $request->img_path->move('public/associateimage', $profileImage);
        Log::info($request->all().'/'.auth()->user()->name);
        return redirect()->route('associates.index')->with('success','Associate updated successfully');
        }

        }else{
        $payload['img_path'] = $associate[0]->img_path;
        $associate = DB::table('associates')
        ->where('id', $id)
        ->update($payload);
        Log::info(json_encode($request->all()).'/'.auth()->user()->name);
        if ($associate){  return redirect()->route('associates.index')->with('success','Associate updated successfully');
        }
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
        // Use Eloquent model for soft delete
        $associate = Associate::find($id);
        
        if (!$associate) {
            return redirect()->route('associates.index')->with('error', 'Associate not found.');
        }
        
        // Soft delete the associate
        $associate->delete();
        
        Log::info("Associate soft deleted: ID $id by user: " . auth()->user()->name);
        
        return redirect()->route('associates.index')->with('success', 'Associate deleted successfully');
    }

    /**
     * Show the associate consolidation form
     *
     * @return \Illuminate\Http\Response
     */
    public function showConsolidationForm()
    {
        $associates = DB::table('associates')
            ->select('id', 'associate_name', 'code', 'country_id')
            ->whereNull('deleted_at')
            ->orderBy('associate_name')
            ->get();

        return view('associates.consolidate', compact('associates'));
    }

    /**
     * Consolidate associates by updating foreign keys to point to target associate
     * Source associates are preserved and not deleted
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function consolidateAssociates(Request $request)
    {
        $request->validate([
            'target_associate_id' => 'required|exists:associates,id',
            'source_associate_ids' => 'required|array|min:1',
            'source_associate_ids.*' => 'exists:associates,id'
        ]);

        $targetAssociateId = $request->target_associate_id;
        $sourceAssociateIds = $request->source_associate_ids;

        // Prevent self-consolidation
        if (in_array($targetAssociateId, $sourceAssociateIds)) {
            return redirect()->back()->with('error', 'Target associate cannot be in the source list');
        }

        try {
            DB::beginTransaction();

            // Get associate names for logging
            $targetAssociate = DB::table('associates')->where('id', $targetAssociateId)->first();
            $sourceAssociates = DB::table('associates')->whereIn('id', $sourceAssociateIds)->get();

            // Update foreign keys in trade_mark_tickets table
            $updatedTickets = $this->updateTrademarkTickets($targetAssociateId, $sourceAssociateIds);

            // Update foreign keys in patent_tickets table if it exists
        //    $updatedPatents = $this->updatePatentTickets($targetAssociateId, $sourceAssociateIds);

            // Update foreign keys in clients table
            $updatedClients = $this->updateClients($targetAssociateId, $sourceAssociateIds);

            // Count source associates (for logging purposes only - no deletion)
            $sourceAssociatesCount = count($sourceAssociateIds);

            DB::commit();

            // Log the consolidation
            Log::info('Associate consolidation completed', [
                'user' => auth()->user()->name,
                'target_associate' => $targetAssociate->associate_name,
                'source_associates' => $sourceAssociates->pluck('associate_name'),
                'updated_tickets' => $updatedTickets,
             //   'updated_patents' => $updatedPatents,
                'updated_clients' => $updatedClients,
                'source_associates_count' => $sourceAssociatesCount
            ]);

            $targetLabel = IdentityMasker::associate($targetAssociate->associate_name, $targetAssociate->code ?? null, $targetAssociate->id);

            return redirect()->route('associates.index')->with('success', 
                "Successfully consolidated {$sourceAssociatesCount} associates into '{$targetLabel}'. " .
                "Updated {$updatedTickets} trademark tickets and {$updatedClients} clients. Source associates were preserved."
            );

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Associate consolidation failed', [
                'error' => $e->getMessage(),
                'user' => auth()->user()->name
            ]);

            return redirect()->back()->with('error', 'Consolidation failed: ' . $e->getMessage());
        }
    }

    /**
     * Update foreign keys in trade_mark_tickets table
     *
     * @param int $targetAssociateId
     * @param array $sourceAssociateIds
     * @return int
     */
    private function updateTrademarkTickets($targetAssociateId, $sourceAssociateIds)
    {
        return DB::table('trade_mark_tickets')
            ->whereIn('associate_id', $sourceAssociateIds)
            ->update(['associate_id' => $targetAssociateId]);
    }

    /**
     * Update foreign keys in patent_tickets table
     *
     * @param int $targetAssociateId
     * @param array $sourceAssociateIds
     * @return int
     */
    private function updatePatentTickets($targetAssociateId, $sourceAssociateIds)
    {
        if (Schema::hasTable('patent_tickets')) {
            return DB::table('patent_tickets')
                ->whereIn('associate_id', $sourceAssociateIds)
                ->update(['associate_id' => $targetAssociateId]);
        }
        return 0;
    }

    /**
     * Update foreign keys in clients table
     *
     * @param int $targetAssociateId
     * @param array $sourceAssociateIds
     * @return int
     */
    private function updateClients($targetAssociateId, $sourceAssociateIds)
    {
        return DB::table('clients')
            ->whereIn('associate_id', $sourceAssociateIds)
            ->update(['associate_id' => $targetAssociateId]);
    }

    /**
     * Show soft deleted associates
     *
     * @return \Illuminate\Http\Response
     */
    public function trashed()
    {
        $associates = DB::select("SELECT associates.id , associates.img_path , associates.associate_name, associates.code   , countries.country_name
        ,  users.username, associates.deleted_at
        FROM associates 
        INNER JOIN countries
        ON countries.id = associates.country_id
        INNER JOIN users
        ON users.id = associates.added_by
        WHERE associates.deleted_at IS NOT NULL
        ORDER BY associates.deleted_at DESC;");
          
        return view('associates.trashed', compact('associates'));
    }

    /**
     * Restore a soft deleted associate
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function restore($id)
    {
        $associate = Associate::withTrashed()->find($id);
        
        if (!$associate) {
            return redirect()->route('associates.trashed')->with('error', 'Associate not found.');
        }
        
        if (!$associate->trashed()) {
            return redirect()->route('associates.trashed')->with('error', 'Associate is not deleted.');
        }
        
        $associate->restore();
        
        Log::info("Associate restored: ID $id by user: " . auth()->user()->name);
        
        return redirect()->route('associates.trashed')->with('success', 'Associate restored successfully');
    }

    /**
     * Permanently delete an associate
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function forceDelete($id)
    {
        $associate = Associate::withTrashed()->find($id);
        
        if (!$associate) {
            return redirect()->route('associates.trashed')->with('error', 'Associate not found.');
        }
        
        if (!$associate->trashed()) {
            return redirect()->route('associates.trashed')->with('error', 'Associate is not deleted.');
        }
        
        $associate->forceDelete();
        
        Log::info("Associate permanently deleted: ID $id by user: " . auth()->user()->name);
        
        return redirect()->route('associates.trashed')->with('success', 'Associate permanently deleted');
    }
}
