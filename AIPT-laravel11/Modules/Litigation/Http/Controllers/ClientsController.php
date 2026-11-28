<?php

namespace Modules\Litigation\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use Modules\Litigation\Entities\LiClient;
use Illuminate\Support\Facades\Log;
use Modules\Litigation\Services\RecordUsageService;
use Illuminate\Routing\Controller;
class ClientsController extends Controller
{

      /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response`
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-clients-list|litigation-clients-view', ['only' => ['index','show','trashed']]);
        $this->middleware('permission:litigation-clients-create', ['only' => ['create','store']]);
        $this->middleware('permission:litigation-clients-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:litigation-clients-delete', ['only' => ['destroy','restore','forceDestroy']]);
    }

    /**
     * Display a listing of active resources.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $clients = LiClient::with(['country', 'clientType', 'addedBy'])
            ->select('li_clients.*')
            ->get()
            ->map(function($client) {
                return (object)[
                    'id' => $client->id,
                    'client_name' => $client->client_name,
                    'email' => $client->email,
                    'name' => $client->country ? $client->country->name : 'Unknown',
                    'type_client_name' => $client->clientType ? $client->clientType->type_client_name : 'Unknown',
                    'created_at' => $client->created_at
                ];
            });
          
        $showTrashed = false;
        return view('litigation::clients.index', compact('clients', 'showTrashed'));
    }
    
    /**
     * Display a listing of trashed resources.
     *
     * @return \Illuminate\Http\Response
     */
    public function trashed()
    {
        $clients = LiClient::onlyTrashed()
            ->with(['country', 'clientType', 'addedBy'])
            ->select('li_clients.*')
            ->get()
            ->map(function($client) {
                return (object)[
                    'id' => $client->id,
                    'client_name' => $client->client_name,
                    'email' => $client->email,
                    'name' => $client->country ? $client->country->name : 'Unknown',
                    'type_client_name' => $client->clientType ? $client->clientType->type_client_name : 'Unknown',
                    'deleted_at' => $client->deleted_at
                ];
            });
          
        $showTrashed = true;
        return view('litigation::clients.index', compact('clients', 'showTrashed'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
            $countries  = DB::select("SELECT li_countries.id , li_countries.name 
            FROM li_countries ;");
            $type_clients  = DB::select("SELECT li_client_types.id , li_client_types.type_client_name
            FROM li_client_types ;");
            return view('litigation::clients.add', compact('countries','type_clients'));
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
            'name'=>   'required|unique:li_clients,client_name',
            'country'=> 'required|exists:li_countries,id',
            'type_client'=> 'required|exists:li_client_types,id',
          ]); 
         
          $client = LiClient::create([
            'client_name'=>   $request->name ,
            'country_id' => $request->country ,
            'type_clients_id' => $request->type_client,
            'email' => $request->email,
            'added_by'=>auth()->user()->id,
          ]);
          if ($client) {
            Log::info(json_encode($request->all()).'/'.auth()->user()->name);
            return redirect()->route('litigation.clients.index')->with('success','Client created successfully');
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
            $countries  = DB::select("SELECT li_countries.id , li_countries.name 
            FROM li_countries ;");
            $type_clients  = DB::select("SELECT li_client_types.id , li_client_types.type_client_name
            FROM li_client_types ;");
            // the id is a bound parameter (?), never part of the SQL text (no SQL injection)
            try {
                $client = DB::select("SELECT * FROM li_clients where li_clients.id = ? ;", [$id]);
            } catch (\Exception $e) {
                Log::error('Litigation client show failed', ['id' => $id, 'error' => $e->getMessage()]);
                return redirect()->route('litigation.clients.index')->with('error', 'Could not load the client.');
            }
            if (! ctype_digit((string) $id) || empty($client)) {
                Log::warning('Litigation client show: not found', ['id' => $id, 'user' => auth()->id()]);
                abort(404);
            }
            return view('litigation::clients.show', compact('countries','type_clients','client'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $countries  = DB::select("SELECT li_countries.id , li_countries.name 
        FROM li_countries ;");
        $type_clients  = DB::select("SELECT li_client_types.id , li_client_types.type_client_name
        FROM li_client_types ;");
        // the id is a bound parameter (?), never part of the SQL text (no SQL injection)
        try {
            $client = DB::select("SELECT * FROM li_clients where li_clients.id = ? ;", [$id]);
        } catch (\Exception $e) {
            Log::error('Litigation client edit failed', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->route('litigation.clients.index')->with('error', 'Could not load the client.');
        }
        if (! ctype_digit((string) $id) || empty($client)) {
            Log::warning('Litigation client edit: not found', ['id' => $id, 'user' => auth()->id()]);
            abort(404);
        }
        return view('litigation::clients.edit', compact('countries','type_clients','client'));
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
        // a wrong id is a 404 before the form is validated (bound parameter, no SQL injection)
        try {
            $client = DB::select("SELECT li_clients.id FROM li_clients where li_clients.id = ? ;", [$id]);
        } catch (\Exception $e) {
            Log::error('Litigation client update failed', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->route('litigation.clients.index')->with('error', 'Could not update the client.');
        }
        if (! ctype_digit((string) $id) || empty($client)) {
            Log::warning('Litigation client update: not found', ['id' => $id, 'user' => auth()->id()]);
            abort(404);
        }

        $request->validate([
            'name'=>   'required',
            'country'=> 'required|exists:li_countries,id',
            'type_client'=> 'required|exists:li_client_types,id',
          ]);
        //  dd($request->email);
        DB::update("UPDATE li_clients SET client_name = ? , country_id = ? , type_clients_id = ? , email = ? , updated_at = ?
        where li_clients.id = ? ;", [
            $request->name,
            $request->country,
            $request->type_client,
            $request->email,
            now(),
            $id,
        ]);

        Log::info(json_encode($request->all()).'/'.auth()->user()->name);

        return redirect()->route('litigation.clients.index')->with('success','Client updated successfully');

    }

    /**
     * Soft delete the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $client = LiClient::findOrFail($id);
            $client->delete();
            
            Log::info('Soft deleted client: ' . $client->client_name . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.clients.index')
                ->with('success', 'Client "' . $client->client_name . '" moved to trash successfully');
        } catch (\Exception $e) {
            Log::error('Error soft deleting client: ' . $e->getMessage());
            return redirect()->route('litigation.clients.index')
                ->with('error', 'Failed to delete client');
        }
    }
    
    /**
     * Restore a soft deleted resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function restore($id)
    {
        try {
            $client = LiClient::onlyTrashed()->findOrFail($id);
            $client->restore();
            
            Log::info('Restored client: ' . $client->client_name . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.clients.trashed')
                ->with('success', 'Client "' . $client->client_name . '" restored successfully');
        } catch (\Exception $e) {
            Log::error('Error restoring client: ' . $e->getMessage());
            return redirect()->route('litigation.clients.trashed')
                ->with('error', 'Failed to restore client');
        }
    }
    
    /**
     * Permanently delete the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function forceDestroy($id)
    {
        try {
            $client = LiClient::onlyTrashed()->findOrFail($id);
            $clientName = $client->client_name;
            $usage = RecordUsageService::usage('li_clients', $client->id);
            if ($usage) {
                return redirect()->route('litigation.clients.trashed')
                    ->with('error', 'Client "' . $clientName . '" is used by ' . RecordUsageService::describe($usage) . ' and cannot be permanently deleted');
            }
            $client->forceDelete();
            
            Log::info('Permanently deleted client: ' . $clientName . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.clients.trashed')
                ->with('success', 'Client "' . $clientName . '" permanently deleted');
        } catch (\Exception $e) {
            Log::error('Error permanently deleting client: ' . $e->getMessage());
            return redirect()->route('litigation.clients.trashed')
                ->with('error', 'Failed to permanently delete client');
        }
    }
}
