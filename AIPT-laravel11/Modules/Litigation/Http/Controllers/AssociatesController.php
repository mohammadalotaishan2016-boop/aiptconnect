<?php

namespace Modules\Litigation\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use DB;
use Modules\Litigation\Entities\LiAssociate;
use Illuminate\Support\Facades\Log;
use Modules\Litigation\Services\RecordUsageService;

class AssociatesController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response`
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-associates-list|litigation-associates-view', ['only' => ['index','show','trashed']]);
        $this->middleware('permission:litigation-associates-create', ['only' => ['create','store']]);
        $this->middleware('permission:litigation-associates-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:litigation-associates-delete', ['only' => ['destroy','restore','forceDestroy']]);
    }
    
    /**
     * Display a listing of active resources.
     * @return Renderable
     */
    public function index()
    {
        $associates = LiAssociate::with(['country', 'addedBy'])
            ->select('li_associates.*')
            ->get()
            ->map(function($associate) {
                return (object)[
                    'id' => $associate->id,
                    'associate_name' => $associate->associate_name,
                    'name' => $associate->country ? $associate->country->name : 'Unknown',
                    'username' => $associate->addedBy ? $associate->addedBy->username : 'Unknown',
                    'created_at' => $associate->created_at
                ];
            });
        
        $showTrashed = false;
        return view('litigation::associates.index', compact('associates', 'showTrashed'));
    }
    
    /**
     * Display a listing of trashed resources.
     * @return Renderable
     */
    public function trashed()
    {
        $associates = LiAssociate::onlyTrashed()
            ->with(['country', 'addedBy'])
            ->select('li_associates.*')
            ->get()
            ->map(function($associate) {
                return (object)[
                    'id' => $associate->id,
                    'associate_name' => $associate->associate_name,
                    'name' => $associate->country ? $associate->country->name : 'Unknown',
                    'username' => $associate->addedBy ? $associate->addedBy->username : 'Unknown',
                    'deleted_at' => $associate->deleted_at
                ];
            });
        
        $showTrashed = true;
        return view('litigation::associates.index', compact('associates', 'showTrashed'));
    }

     /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    { 
        $countries  = DB::select("SELECT li_countries.id , li_countries.name FROM li_countries ;");
        return view('litigation::associates.add', compact('countries'));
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
            'name'=>   'required|unique:li_associates,associate_name',
            'country'=> 'required|exists:li_countries,id', 
            ]);
            //     dd($request);
            $associate = LiAssociate::create([
            'associate_name'=>   $request->name ,
            'country_id' => $request->country,
            'added_by' => auth()->user()->id,
            ]);
                Log::info(json_encode($request->all()).'/'.auth()->user()->name);
                return redirect()->route('litigation.associates.index')->with('success','Associate created successfully');

//                return redirect()->route('associates.index')->with('success','Associate created successfully');
           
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

        $users  = DB::select("SELECT users.id , users.username 
        FROM users ;");

        // the id is a bound parameter (?), never part of the SQL text (no SQL injection)
        try {
            $associate = DB::select("SELECT * FROM li_associates Where li_associates.id = ? ;", [$id]);
        } catch (\Exception $e) {
            Log::error('Litigation associate show failed', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->route('litigation.associates.index')->with('error', 'Could not load the associate.');
        }
        if (! ctype_digit((string) $id) || empty($associate)) {
            Log::warning('Litigation associate show: not found', ['id' => $id, 'user' => auth()->id()]);
            abort(404);
        }
        return view('litigation::associates.show', compact('countries','users','associate'));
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
        $users  = DB::select("SELECT users.id , users.username 
        FROM users ;");
        // the id is a bound parameter (?), never part of the SQL text (no SQL injection)
        try {
            $associate = DB::select("SELECT * FROM li_associates Where li_associates.id = ? ;", [$id]);
        } catch (\Exception $e) {
            Log::error('Litigation associate edit failed', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->route('litigation.associates.index')->with('error', 'Could not load the associate.');
        }
        if (! ctype_digit((string) $id) || empty($associate)) {
            Log::warning('Litigation associate edit: not found', ['id' => $id, 'user' => auth()->id()]);
            abort(404);
        }
        return view('litigation::associates.edit', compact('countries','users','associate'));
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
            $associate = DB::select("SELECT * FROM li_associates where li_associates.id = ? ;", [$id]);
        } catch (\Exception $e) {
            Log::error('Litigation associate update failed', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->route('litigation.associates.index')->with('error', 'Could not update the associate.');
        }
        if (! ctype_digit((string) $id) || empty($associate)) {
            Log::warning('Litigation associate update: not found', ['id' => $id, 'user' => auth()->id()]);
            abort(404);
        }

        // Litigation tables (not the trademark `associates` / patent `pt_countries`); the name may stay the same
        $request->validate([
        'name'=>   ['required', Rule::unique('li_associates', 'associate_name')->ignore($id)],
        'country'=> 'required|exists:li_countries,id',
        ]);
        //    dd($request);
        if (! empty($associate)) {
             DB::update("UPDATE li_associates SET associate_name = ? , country_id = ? , updated_at  = ?
             where li_associates.id = ? ;", [
            $request->name,
            $request->country,
            now(),
            $id,
            ]);
        }
        //Log::info($request->all().'/'.auth()->user()->name);
        return redirect()->route('litigation.associates.index')->with('success','Associate updated successfully');
        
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
            $associate = LiAssociate::findOrFail($id);
            $associate->delete();
            
            Log::info('Soft deleted associate: ' . $associate->associate_name . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.associates.index')
                ->with('success', 'Associate "' . $associate->associate_name . '" moved to trash successfully');
        } catch (\Exception $e) {
            Log::error('Error soft deleting associate: ' . $e->getMessage());
            return redirect()->route('litigation.associates.index')
                ->with('error', 'Failed to delete associate');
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
            $associate = LiAssociate::onlyTrashed()->findOrFail($id);
            $associate->restore();
            
            Log::info('Restored associate: ' . $associate->associate_name . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.associates.trashed')
                ->with('success', 'Associate "' . $associate->associate_name . '" restored successfully');
        } catch (\Exception $e) {
            Log::error('Error restoring associate: ' . $e->getMessage());
            return redirect()->route('litigation.associates.trashed')
                ->with('error', 'Failed to restore associate');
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
            $associate = LiAssociate::onlyTrashed()->findOrFail($id);
            $associateName = $associate->associate_name;
            $usage = RecordUsageService::usage('li_associates', $associate->id);
            if ($usage) {
                return redirect()->route('litigation.associates.trashed')
                    ->with('error', 'Associate "' . $associateName . '" is used by ' . RecordUsageService::describe($usage) . ' and cannot be permanently deleted');
            }
            $associate->forceDelete();
            
            Log::info('Permanently deleted associate: ' . $associateName . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.associates.trashed')
                ->with('success', 'Associate "' . $associateName . '" permanently deleted');
        } catch (\Exception $e) {
            Log::error('Error permanently deleting associate: ' . $e->getMessage());
            return redirect()->route('litigation.associates.trashed')
                ->with('error', 'Failed to permanently delete associate');
        }
    }
}
