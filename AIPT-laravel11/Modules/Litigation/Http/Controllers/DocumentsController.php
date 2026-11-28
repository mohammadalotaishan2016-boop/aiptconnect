<?php

namespace Modules\Litigation\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
class DocumentsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-documents-list|litigation-documents-view', ['only' => ['index','show']]);
        $this->middleware('permission:litigation-documents-create', ['only' => ['create','store']]);
        $this->middleware('permission:litigation-documents-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:litigation-documents-delete', ['only' => ['destroy']]);
        $this->middleware('permission:litigation-documents-download', ['only' => ['download']]);
        $this->middleware('permission:litigation-documents-restore', ['only' => ['restore']]);
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */

    public function index($id)
    {
        $case_documents =   DB::table('li_documents') 
        ->leftJoin('li_cases', 'li_cases.id', '=', 'li_documents.case_id') 
        ->leftJoin('users', 'users.id', '=', 'li_documents.added_by') 
        ->where('li_documents.case_id', (int) $id) 
        ->whereNull('li_documents.deleted_at') 
        ->whereNull('li_cases.deleted_at')
        ->get(['li_documents.id', 'users.name','li_documents.document_name','li_documents.file_path','li_documents.created_at']); 

        $deleted_documents = collect();
        if (auth()->user()->can('litigation-documents-deleted-list')) {
            $deleted_documents = DB::table('li_documents')
            ->leftJoin('users', 'users.id', '=', 'li_documents.added_by')
            ->leftJoin('users as deleter', 'deleter.id', '=', 'li_documents.deleted_by')
            ->where('li_documents.case_id', (int) $id)
            ->whereNotNull('li_documents.deleted_at')
            ->orderBy('li_documents.deleted_at', 'desc')
            ->get(['li_documents.id', 'users.name','li_documents.document_name','li_documents.file_path','li_documents.created_at','li_documents.deleted_at','deleter.name as deleted_by_name']);
        }
        return view('litigation::documents.index',compact('case_documents','deleted_documents','id')); 
    }
    

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create($id)
    {
        return view('litigation::documents.add',compact('id'));
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        
        // validate first: a document without a file is refused before anything else runs
        $request->validate([
            'comment' => 'required|max:250',
            'attach' => 'required|mimes:pdf,xlsx,csv,docx,doc',
        ]);

        $fileName = uniqid().'_'.$request->id.'_'.auth()->user()->id.'.'.$request->attach->extension();
        $filePath = $request->attach->move(public_path('/Public/Li_files'), $fileName);
        //   'case_id', 'attorney_id', 'document_name', 'document_type', 'file_path'
        $case = DB::table('li_cases')->where('id', $request->id)->get(['attorney_id']);
        DB::table('li_documents')->insert([
            'case_id'=>   $request->id,
            'attorney_id'=> null,
            'document_name'=>  $request->comment,
            'document_type'=>'attach',
            'file_path'=>  $fileName,
            'added_by'=>    auth()->user()->id,
            'created_at'=>  Carbon::now(),
        ]);
        Log::info(json_encode($request->all()).'/'.auth()->user()->name); 
        return redirect()->route('litigation.documents.index', ['id' => $request->id]);
    }


    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('litigation::show');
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
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        DB::table('li_documents')
        ->where('id', $id)
        ->whereNull('deleted_at')
        ->update([
            'deleted_at'=>  Carbon::now(),
            'deleted_by'=>  auth()->user()->id,
        ]);
        Log::info($id.'/'.auth()->user()->name); 
        return redirect()->back()->with('success','document deleted successfully');
    }

    /**
     * Restore a soft-deleted document.
     * @param int $id
     * @return Renderable
     */
    public function restore($id)
    {
        DB::table('li_documents')
        ->where('id', (int) $id)
        ->whereNotNull('deleted_at')
        ->update([
            'deleted_at'=>  null,
            'deleted_by'=>  null,
            'updated_at'=>  Carbon::now(),
        ]);
        Log::info('restore document '.$id.'/'.auth()->user()->name);
        return redirect()->back()->with('success','document restored successfully');
    }

    function download($id){
     //   dd(1);
        //$id = $request->query('id');
            $pathToFile = public_path('Public/Li_files/'.$id);
             // Check if the file exists
             if (file_exists($pathToFile)) {
               
                 return response()->download($pathToFile);
             }
         
             return response()->json(['error' => 'File not found'], 404);
     }
}
