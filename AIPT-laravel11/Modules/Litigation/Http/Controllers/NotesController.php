<?php

namespace Modules\Litigation\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
class NotesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-notes-list|litigation-notes-view', ['only' => ['index','show']]);
        $this->middleware('permission:litigation-notes-create', ['only' => ['create','store']]);
        $this->middleware('permission:litigation-notes-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:litigation-notes-delete', ['only' => ['destroy']]);
        $this->middleware('permission:litigation-notes-restore', ['only' => ['restore']]);
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index($id)
    {
        
        $case_notes =   DB::table('li_case_note') 
        ->leftJoin('li_cases', 'li_cases.id', '=', 'li_case_note.case_id') 
        ->leftJoin('users', 'users.id', '=', 'li_case_note.added_by') 
        ->where('li_case_note.case_id', $id) 
        ->whereNull('li_case_note.deleted_at') 
        ->whereNull('li_cases.deleted_at')
        ->get(['li_case_note.id', 'users.name','li_case_note.note','li_case_note.created_at']); 

        $deleted_notes = collect();
        if (auth()->user()->can('litigation-notes-deleted-list')) {
            $deleted_notes = DB::table('li_case_note')
            ->leftJoin('users', 'users.id', '=', 'li_case_note.added_by')
            ->leftJoin('users as deleter', 'deleter.id', '=', 'li_case_note.deleted_by')
            ->where('li_case_note.case_id', $id)
            ->whereNotNull('li_case_note.deleted_at')
            ->orderBy('li_case_note.deleted_at', 'desc')
            ->get(['li_case_note.id', 'users.name','li_case_note.note','li_case_note.created_at','li_case_note.deleted_at','deleter.name as deleted_by_name']);
        }
        
        return view('litigation::notes.index',compact('case_notes','deleted_notes','id')); 
        
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create($id)
    {
        return view('litigation::notes.add',compact('id'));
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        $case = DB::table('li_cases')->where('id', $request->id)->get(['attorney_id']);
      
        DB::table('li_case_note')->insert([
        'case_id'=>   $request->id,
        'added_by'=>    auth()->user()->id,
        'note'=>  $request->comment,
        'created_at'=>  Carbon::now(),
        ]);

        Log::info(json_encode($request->all()).'/'.auth()->user()->name); 
        return redirect()->route('litigation.notes.index', ['id' => $request->id]);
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
     
        return view('litigation::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Restore a soft-deleted note.
     * @param int $id
     * @return Renderable
     */
    public function restore($id)
    {
        DB::table('li_case_note')->where('id', (int) $id)->whereNotNull('deleted_at')->update([
        'deleted_at' => null,
        'deleted_by' => null,
        ]);
        Log::info('restore note '.$id.'/'.auth()->user()->name);
        return redirect()->back()->with('success','note restored successfully');
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        DB::table('li_case_note')->where('id', (int) $id)->whereNull('deleted_at')->update([
        'deleted_at' => Carbon::now(),
        'deleted_by' => auth()->user()->id,
        ]);
        Log::info('delete note '.$id.'/'.auth()->user()->name);
        return redirect()->back()->with('success','action done successfully and note deleted');
    }
}
