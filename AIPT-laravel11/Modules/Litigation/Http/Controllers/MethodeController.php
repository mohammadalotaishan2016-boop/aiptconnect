<?php

namespace Modules\Litigation\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use DB;
use Modules\Litigation\Entities\LiMethode;
use Illuminate\Support\Facades\Log;
use Modules\Litigation\Services\RecordUsageService;

class MethodeController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
     
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-methods-list|litigation-methods-view', ['only' => ['index','show','trashed']]);
        $this->middleware('permission:litigation-methods-create', ['only' => ['create','store']]);
        $this->middleware('permission:litigation-methods-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:litigation-methods-delete', ['only' => ['destroy','restore','forceDestroy']]);
    }
    
    /**
     * Display a listing of active resources.
     */
    public function index()
    {
        $methodes = LiMethode::with('addedBy')
            ->select('li_methodes.id', 'li_methodes._methode_name', 'li_methodes.color', 'li_methodes.added_by', 'li_methodes.created_at')
            ->get()
            ->map(function($methode) {
                return (object)[
                    'id' => $methode->id,
                    '_methode_name' => $methode->_methode_name,
                    'color' => $methode->color,
                    'username' => $methode->addedBy ? $methode->addedBy->username : 'Unknown',
                    'created_at' => $methode->created_at
                ];
            });
        
        $showTrashed = false;
        return view('litigation::methodes.index', compact('methodes', 'showTrashed'));
    }
    
    /**
     * Display a listing of trashed resources.
     */
    public function trashed()
    {
        $methodes = LiMethode::onlyTrashed()
            ->with('addedBy')
            ->select('li_methodes.id', 'li_methodes._methode_name', 'li_methodes.color', 'li_methodes.added_by', 'li_methodes.deleted_at')
            ->get()
            ->map(function($methode) {
                return (object)[
                    'id' => $methode->id,
                    '_methode_name' => $methode->_methode_name,
                    'color' => $methode->color,
                    'username' => $methode->addedBy ? $methode->addedBy->username : 'Unknown',
                    'deleted_at' => $methode->deleted_at
                ];
            });
        
        $showTrashed = true;
        return view('litigation::methodes.index', compact('methodes', 'showTrashed'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('litigation::methodes.add');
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
            'name'=>   'required|unique:li_methodes,_methode_name',
            'color'=>   'required|unique:li_methodes,color',        
            ]); 

            LiMethode::create([
            '_methode_name'=>   $request->name ,
            'color' => $request->color ,
           
            'added_by' => auth()->user()->id,
            ]);
            Log::info(json_encode($request->all()).'/'.auth()->user()->name);
            return redirect()->route('litigation.methodes.index')->with('success','status created successfully');

    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        // the id is a bound parameter (?), never part of the SQL text (no SQL injection)
        try {
            $methode = DB::select("SELECT li_methodes.id , li_methodes._methode_name , li_methodes.color
            FROM li_methodes where li_methodes.id = ? ;", [$id]);
        } catch (\Exception $e) {
            Log::error('Litigation status edit failed', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->route('litigation.methodes.index')->with('error', 'Could not load the status.');
        }
        if (! ctype_digit((string) $id) || empty($methode)) {
            Log::warning('Litigation status edit: not found', ['id' => $id, 'user' => auth()->id()]);
            abort(404);
        }
        return view('litigation::methodes.edit', compact('methode'));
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
       // dd($request);
        $request->validate([
            'name'=>   'required',
          ]); 
          DB::update("UPDATE li_methodes SET _methode_name = ? , color = ? where li_methodes.id = ? ;", [
            $request->name ,
            $request->color ,
            $id,
        ]);
        Log::info(json_encode($request->all()).'/'.auth()->user()->name);
        return redirect()->route('litigation.methodes.index')->with('success','status updated successfully ');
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
            $methode = LiMethode::findOrFail($id);
            $methode->delete();
            
            Log::info('Soft deleted status: ' . $methode->_methode_name . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.methodes.index')
                ->with('success', 'Status "' . $methode->_methode_name . '" moved to trash successfully');
        } catch (\Exception $e) {
            Log::error('Error soft deleting status: ' . $e->getMessage());
            return redirect()->route('litigation.methodes.index')
                ->with('error', 'Failed to delete status');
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
            $methode = LiMethode::onlyTrashed()->findOrFail($id);
            $methode->restore();
            
            Log::info('Restored status: ' . $methode->_methode_name . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.methodes.trashed')
                ->with('success', 'Status "' . $methode->_methode_name . '" restored successfully');
        } catch (\Exception $e) {
            Log::error('Error restoring status: ' . $e->getMessage());
            return redirect()->route('litigation.methodes.trashed')
                ->with('error', 'Failed to restore status');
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
            $methode = LiMethode::onlyTrashed()->findOrFail($id);
            $methodeName = $methode->_methode_name;
            $usage = RecordUsageService::usage('li_methodes', $methode->id);
            if ($usage) {
                return redirect()->route('litigation.methodes.trashed')
                    ->with('error', 'Status "' . $methodeName . '" is used by ' . RecordUsageService::describe($usage) . ' and cannot be permanently deleted');
            }
            $methode->forceDelete();
            
            Log::info('Permanently deleted status: ' . $methodeName . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.methodes.trashed')
                ->with('success', 'Status "' . $methodeName . '" permanently deleted');
        } catch (\Exception $e) {
            Log::error('Error permanently deleting status: ' . $e->getMessage());
            return redirect()->route('litigation.methodes.trashed')
                ->with('error', 'Failed to permanently delete status');
        }
    }
}
