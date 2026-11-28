<?php

namespace Modules\Litigation\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Support\HtmlSanitizer;
use Modules\Litigation\Entities\LiRequirment;

class RequirmentsController extends Controller
{
     /**
    * Display a listing of the resource.
    *
    * @return \Illuminate\Http\Response
    */

    function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-requirements-list|litigation-requirements-view', ['only' => ['index','show','trashed']]);
        $this->middleware('permission:litigation-requirements-create', ['only' => ['create','store']]);
        $this->middleware('permission:litigation-requirements-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:litigation-requirements-delete', ['only' => ['destroy','restore','forceDestroy']]);
        $this->middleware('permission:litigation-requirements-select', ['only' => ['select']]);
        $this->middleware('permission:litigation-requirements-result', ['only' => ['result']]);
        $this->middleware('permission:litigation-requirements-approve', ['only' => ['approve','disapprove']]);
    }
    
    /**
     * Display a listing of active resources.
     * @return Renderable
     */
    public function index()
    {
        $requirments = LiRequirment::with(['country', 'procedure', 'approvedByUser'])
            ->select('li_requirments.*')
            ->paginate(10);
        
        $showTrashed = false;
        return view('litigation::requirments.index',compact('requirments', 'showTrashed'));
    }
    
    /**
     * Display a listing of trashed resources.
     * @return Renderable
     */
    public function trashed()
    {
        $requirments = LiRequirment::onlyTrashed()
            ->with(['country', 'procedure', 'approvedByUser'])
            ->select('li_requirments.*')
            ->paginate(10);
        
        $showTrashed = true;
        return view('litigation::requirments.index',compact('requirments', 'showTrashed'));
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        $countries  = DB::table('li_countries')->get(['id','name']);
        $procedures  = DB::table('li_procedures')->get(['id','procedure_name']);
        return view('litigation::requirments.create',compact('countries','procedures'));
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'procedure_id'=> 'required|exists:li_procedures,id',
            'country_id'=> 'required|exists:li_countries,id',
            'Requirements'=> 'required']);
               
            DB::table('li_requirments')
            ->insert([
              'Requirements'=> HtmlSanitizer::clean($request->Requirements),
              'country_id'=> $request->country_id ? (int) $request->country_id : null,
              'procedure_id'=> $request->procedure_id ? (int) $request->procedure_id : null
            ]);
       
        return redirect()->route('litigation.requirments.index')->with('success','action done successfully');
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        $requirments = DB::table('li_requirments')
        ->leftJoin('users', 'users.id', '=', 'li_requirments.approved_by')
        ->select('li_requirments.*', 'users.name as approver_name')
        ->where('li_requirments.id',$id)
        ->first();
        return view('litigation::requirments.show',compact('requirments'));
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        $countries  = DB::table('li_countries')->get(['id','name']);
        $procedures  = DB::table('li_procedures')
        ->get(['id','procedure_name']);
        $requirments = DB::table('li_requirments')->select('li_requirments.id','li_requirments.country_id','li_requirments.procedure_id','li_requirments.Requirements')
        ->where('li_requirments.id',$id)
        ->first();
        return view('litigation::requirments.edit',compact('requirments','countries','procedures'));
      //  return view('patents::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        
        $validatedData = $request->validate([
            'procedure_id'=> 'required|exists:li_procedures,id',
            'country_id'=> 'required|exists:li_countries,id',
            'Requirements'=> 'required']); 
        $requirments =DB::table('li_requirments')->find($id);
        if ($requirments) {
            DB::table('li_requirments')
            ->where('id', $id)
            ->update([
              'Requirements'=> HtmlSanitizer::clean($request->Requirements),
              'country_id'=> $request->country_id ? (int) $request->country_id : null,
              'procedure_id'=> $request->procedure_id ? (int) $request->procedure_id : null,
              'approval_status' => 'pending',
              'approved_by' => null,
              'disapproval_reason' => null,
              'approved_at' => null
            ]);
        }
        return redirect()->route('litigation.requirments.index')->with('success','action done successfully');
    }

    /**
     * Soft delete the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        try {
            $requirment = LiRequirment::findOrFail($id);
            $requirment->delete();
            
            \Log::info('Soft deleted requirement ID: ' . $id . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.requirments.index')
                ->with('success', 'Requirement moved to trash successfully');
        } catch (\Exception $e) {
            \Log::error('Error soft deleting requirement: ' . $e->getMessage());
            return redirect()->route('litigation.requirments.index')
                ->with('error', 'Failed to delete requirement');
        }
    }
    
    /**
     * Restore a soft deleted resource.
     * @param int $id
     * @return Renderable
     */
    public function restore($id)
    {
        try {
            $requirment = LiRequirment::onlyTrashed()->findOrFail($id);
            $requirment->restore();
            
            \Log::info('Restored requirement ID: ' . $id . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.requirments.trashed')
                ->with('success', 'Requirement restored successfully');
        } catch (\Exception $e) {
            \Log::error('Error restoring requirement: ' . $e->getMessage());
            return redirect()->route('litigation.requirments.trashed')
                ->with('error', 'Failed to restore requirement');
        }
    }
    
    /**
     * Permanently delete the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function forceDestroy($id)
    {
        try {
            $requirment = LiRequirment::onlyTrashed()->findOrFail($id);
            $requirment->forceDelete();
            
            \Log::info('Permanently deleted requirement ID: ' . $id . ' by ' . auth()->user()->name);
            
            return redirect()->route('litigation.requirments.trashed')
                ->with('success', 'Requirement permanently deleted');
        } catch (\Exception $e) {
            \Log::error('Error permanently deleting requirement: ' . $e->getMessage());
            return redirect()->route('litigation.requirments.trashed')
                ->with('error', 'Failed to permanently delete requirement');
        }
    }

    function select(Request $request) {
        $countries  = DB::table('li_countries')->get(['id','name']);
        $procedures  = DB::table('li_procedures')->get(['id','procedure_name']);
           return view('litigation::requirments.select',compact('countries','procedures'));
        //dd($request);
    }
    function result(Request $request) {
     //    dd($request);
        $requirment = LiRequirment::where('li_requirments.procedure_id',$request->procedures)
        ->where('li_requirments.country_id',$request->countries)
        ->first();
       //  dd($requirment->id);
        $requirments = LiRequirment::leftJoin('li_procedures', 'li_procedures.id', '=', 'li_requirments.procedure_id')
        ->leftJoin('li_countries', 'li_countries.id', '=', 'li_requirments.country_id')
        ->leftJoin('users', 'users.id', '=', 'li_requirments.approved_by')
        ->select('li_requirments.*', 'li_procedures.procedure_name', 'li_countries.name', 'users.name as approver_name')
        ->where('li_requirments.id',$requirment->id)
        ->first();
      
        return view('litigation::requirments.show',compact('requirments'));
    }

    public function approve(Request $request, $id)
    {
        $requirement = LiRequirment::findOrFail($id);
        $requirement->update([
            'approval_status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'disapproval_reason' => null
        ]);

        return redirect()->back()->with('success', 'Requirement approved successfully');
    }

    public function disapprove(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:1000'
        ]);

        $requirement = LiRequirment::findOrFail($id);
        $requirement->update([
            'approval_status' => 'disapproved',
            'approved_by' => auth()->id(),
            'disapproval_reason' => $request->reason,
            'approved_at' => now()
        ]);

        return redirect()->back()->with('success', 'Requirement disapproved successfully');
    }

}
