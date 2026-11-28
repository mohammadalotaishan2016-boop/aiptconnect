<?php

namespace Modules\Litigation\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use DB;
use Modules\Litigation\Entities\LiProcedure;
use Illuminate\Support\Facades\Log;
use Modules\Litigation\Services\RecordUsageService;

class ProceduresController extends Controller
{    /**
    * Display a listing of the resource.
    *
    * @return \Illuminate\Http\Response
    */

    function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-procedures-list|litigation-procedures-view', ['only' => ['index','show','trashed']]);
        $this->middleware('permission:litigation-procedures-create', ['only' => ['create','store']]);
        $this->middleware('permission:litigation-procedures-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:litigation-procedures-delete', ['only' => ['destroy','restore','forceDestroy']]);
    }
    
    /**
     * Display a listing of active resources.
     */
    public function index()
    {
        $Procedures = LiProcedure::with('addedBy')
            ->select('li_procedures.*')
            ->get()
            ->map(function($procedure) {
                return (object)[
                    'id' => $procedure->id,
                    'procedure_name' => $procedure->procedure_name,
                    'username' => $procedure->addedBy ? $procedure->addedBy->username : 'Unknown',
                    'created_at' => $procedure->created_at
                ];
            });
        
        $showTrashed = false;
        return view('litigation::procedures.index', compact('Procedures', 'showTrashed'));    
    }
    
    /**
     * Display a listing of trashed resources.
     */
    public function trashed()
    {
        $Procedures = LiProcedure::onlyTrashed()
            ->with('addedBy')
            ->select('li_procedures.*')
            ->get()
            ->map(function($procedure) {
                return (object)[
                    'id' => $procedure->id,
                    'procedure_name' => $procedure->procedure_name,
                    'username' => $procedure->addedBy ? $procedure->addedBy->username : 'Unknown',
                    'deleted_at' => $procedure->deleted_at
                ];
            });
        
        $showTrashed = true;
        return view('litigation::procedures.index', compact('Procedures', 'showTrashed'));
    }

   /**
    * Show the form for creating a new resource.
    *
    * @return \Illuminate\Http\Response
    */
   public function create()
   {
     
       return view('litigation::procedures.add');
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
           'name'=>   'required',
        ]); 
       
            $Procedure =    DB::insert("INSERT INTO li_procedures (procedure_name , added_by) VALUES (? , ?) ;", [
            $request->name ,
            auth()->user()->id
            ]);
          if($Procedure){
           Log::info(json_encode($request->all()).'/'.auth()->user()->name);
           return redirect()->route('litigation.procedures.index')->with('success','Procedure created successfully');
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
           $procedures = DB::select("SELECT li_procedures.id , li_procedures.procedure_name
           FROM li_procedures where li_procedures.id = ? ;", [$id]);
       } catch (\Exception $e) {
           Log::error('Litigation procedure edit failed', ['id' => $id, 'error' => $e->getMessage()]);
           return redirect()->route('litigation.procedures.index')->with('error', 'Could not load the procedure.');
       }
       if (! ctype_digit((string) $id) || empty($procedures)) {
           Log::warning('Litigation procedure edit: not found', ['id' => $id, 'user' => auth()->id()]);
           abort(404);
       }
       return view('litigation::procedures.edit', compact('procedures'));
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

         DB::update("UPDATE li_procedures SET procedure_name = ? where li_procedures.id = ? ;", [
           $request->name ,
           $id,
       ]);
       Log::info(json_encode($request->all()).'/'.auth()->user()->name);
       return redirect()->route('litigation.procedures.index')->with('success','procedure updated successfully ');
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
           $procedure = LiProcedure::findOrFail($id);
           $procedure->delete();
           
           Log::info('Soft deleted procedure: ' . $procedure->procedure_name . ' by ' . auth()->user()->name);
           
           return redirect()->route('litigation.procedures.index')
               ->with('success', 'Procedure "' . $procedure->procedure_name . '" moved to trash successfully');
       } catch (\Exception $e) {
           Log::error('Error soft deleting procedure: ' . $e->getMessage());
           return redirect()->route('litigation.procedures.index')
               ->with('error', 'Failed to delete procedure');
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
           $procedure = LiProcedure::onlyTrashed()->findOrFail($id);
           $procedure->restore();
           
           Log::info('Restored procedure: ' . $procedure->procedure_name . ' by ' . auth()->user()->name);
           
           return redirect()->route('litigation.procedures.trashed')
               ->with('success', 'Procedure "' . $procedure->procedure_name . '" restored successfully');
       } catch (\Exception $e) {
           Log::error('Error restoring procedure: ' . $e->getMessage());
           return redirect()->route('litigation.procedures.trashed')
               ->with('error', 'Failed to restore procedure');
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
           $procedure = LiProcedure::onlyTrashed()->findOrFail($id);
           $procedureName = $procedure->procedure_name;
           $usage = RecordUsageService::usage('li_procedures', $procedure->id);
           if ($usage) {
               return redirect()->route('litigation.procedures.trashed')
                   ->with('error', 'Procedure "' . $procedureName . '" is used by ' . RecordUsageService::describe($usage) . ' and cannot be permanently deleted');
           }
           $procedure->forceDelete();
           
           Log::info('Permanently deleted procedure: ' . $procedureName . ' by ' . auth()->user()->name);
           
           return redirect()->route('litigation.procedures.trashed')
               ->with('success', 'Procedure "' . $procedureName . '" permanently deleted');
       } catch (\Exception $e) {
           Log::error('Error permanently deleting procedure: ' . $e->getMessage());
           return redirect()->route('litigation.procedures.trashed')
               ->with('error', 'Failed to permanently delete procedure');
       }
   }
}
