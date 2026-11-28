<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Applicant;

use DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Support\IdentityMasker;

class ApplicantController extends Controller
{

        /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:applicant-list|applicant-create|applicant-edit|applicant-delete', ['only' => ['index','show']]);
        $this->middleware('permission:applicant-create', ['only' => ['create','store']]);
        $this->middleware('permission:applicant-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:applicant-delete', ['only' => ['destroy', 'restore', 'forceDelete']]);
        $this->middleware('permission:applicant-consolidate', ['only' => ['showConsolidationForm']]);
    }

     /**
    * Display a listing of the resource.
    *
    * @return \Illuminate\Http\Response
    */
    public function index()
    {
       // $applicants = Applicant::get();
        $applicants = DB::table('applicants')
                ->leftJoin('countries', 'countries.id', '=', 'applicants.country_id')
                ->leftJoin('users', 'users.id', '=', 'applicants.added_by')
                ->select('applicants.id', 'applicants.name', 'applicants.name_en', 'applicants.name_ar',
                'applicants.address_en', 'applicants.address_ar', 'applicants.code',
                'countries.country_name','users.username')
                ->whereNull('applicants.deleted_at')
                ->orderBy('applicants.name')
                ->get(); 

        return view('applicants.index', compact('applicants'));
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
       // dd(1);
        return view('applicants.create', compact('countries'));
    }

    /**
    * Store a newly created resource in storage.
    *
    * @param  \Illuminate\Http\Request  $request
    * @return \Illuminate\Http\Response
    */
    public function store(Request $request)
    {
      //  dd($request);
        $request->validate([
            'name_en' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'address_en' => 'nullable|string|max:1000',
            'address_ar' => 'nullable|string|max:1000',
            'country'=> 'required|exists:countries,id', 
        ]);
        
        Applicant::create([
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
            'address_en' => $request->address_en,
            'address_ar' => $request->address_ar,
            'country_id' => $request->country,
            'added_by'=>auth()->user()->id
            ]);
            Log::info(json_encode($request->all()).'/'.auth()->user()->name);
        return redirect()->route('applicants.index')->with('success','Applicant has been created successfully.');
    }

    /**
    * Display the specified resource.
    *
    * @param  \App\Applicant  $company
    * @return \Illuminate\Http\Response
    */
    public function show(Applicant $applicant)
    {
        // Check if applicant is soft deleted
        if ($applicant->trashed()) {
            return redirect()->route('applicants.index')->with('error', 'Applicant not found or has been deleted.');
        }
        
        return view('applicants.show',compact('applicant'));
    }

    /**
    * Show the form for editing the specified resource.
    *
    * @param  \App\Company  $company
    * @return \Illuminate\Http\Response
    */
    public function edit(Applicant $applicant)
    {
        // Check if applicant is soft deleted
        if ($applicant->trashed()) {
            return redirect()->route('applicants.index')->with('error', 'Applicant not found or has been deleted.');
        }
        
        $countries  = DB::select("SELECT countries.id , countries.country_name 
        FROM countries WHERE countries.deleted_at IS NULL;");
      //  dd($applicant);
        return view('applicants.edit',compact('applicant','countries'));
    }

    /**
    * Update the specified resource in storage.
    *
    * @param  \Illuminate\Http\Request  $request
    * @param  \App\company  $company
    * @return \Illuminate\Http\Response
    */
    public function update(Request $request, Applicant $applicant)
    {
        $rules = [
            'country_id'=> 'required|exists:countries,id',
            'code' => 'nullable|string|max:32|unique:applicants,code,' . $applicant->id,
        ];
        if (IdentityMasker::canSee(IdentityMasker::TYPE_APPLICANT)) {
            $rules['name_en'] = 'required|string|max:255';
            $rules['name_ar'] = 'nullable|string|max:255';
            $rules['address_en'] = 'nullable|string|max:1000';
            $rules['address_ar'] = 'nullable|string|max:1000';
        }
        $request->validate($rules);

        $payload = [
            'country_id' => $request->country_id,
        ];
        if ($request->filled('code')) {
            $payload['code'] = strtoupper(trim($request->code));
        }
        if (IdentityMasker::canSee(IdentityMasker::TYPE_APPLICANT)) {
            if ($request->filled('name_en')) {
                $payload['name_en'] = $request->name_en;
            }
            $payload['name_ar'] = $request->name_ar;
            $payload['address_en'] = $request->address_en;
            $payload['address_ar'] = $request->address_ar;
        }
        $applicant->fill($payload)->save();

        /*Applicant::where('id', $id)
        ->update([
            'name'=>   $request->name ,
            'country_id' => $request->country,
            'added_by'=>auth()->user()->id
        ]);*/
        Log::info(json_encode($request->all()).'/'.auth()->user()->name);
        return redirect()->route('applicants.index')->with('success','Applicant Has Been updated successfully');
    }

    /**
    * Remove the specified resource from storage.
    *
    * @param  \App\Company  $company
    * @return \Illuminate\Http\Response
    */
    public function destroy(Applicant $applicant)
    {
        // Check if applicant is already soft deleted
        if ($applicant->trashed()) {
            return redirect()->route('applicants.index')->with('error', 'Applicant is already deleted.');
        }
        
        Log::info("Applicant soft deleted: ID {$applicant->id} by user: " . auth()->user()->name);
        $applicant->delete();
        return redirect()->route('applicants.index')->with('success','Applicant has been deleted successfully');
    }

    /**
     * Show the applicant consolidation form
     *
     * @return \Illuminate\Http\Response
     */
    public function showConsolidationForm()
    {
        $applicants = DB::table('applicants')
            ->select('id', 'name', 'code', 'country_id')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();

        return view('applicants.consolidate', compact('applicants'));
    }

    /**
     * Consolidate applicants by updating foreign keys to point to target applicant
     * Source applicants are preserved and not deleted
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function consolidateApplicants(Request $request)
    {
        $request->validate([
            'target_applicant_id' => 'required|exists:applicants,id',
            'source_applicant_ids' => 'required|array|min:1',
            'source_applicant_ids.*' => 'exists:applicants,id'
        ]);

        $targetApplicantId = $request->target_applicant_id;
        $sourceApplicantIds = $request->source_applicant_ids;

        // Prevent self-consolidation
        if (in_array($targetApplicantId, $sourceApplicantIds)) {
            return redirect()->back()->with('error', 'Target applicant cannot be in the source list');
        }

        try {
            DB::beginTransaction();

            // Get applicant names for logging
            $targetApplicant = DB::table('applicants')->where('id', $targetApplicantId)->first();
            $sourceApplicants = DB::table('applicants')->whereIn('id', $sourceApplicantIds)->get();

            // Update foreign keys in trade_mark_tickets table
            $updatedTickets = $this->updateTrademarkTickets($targetApplicantId, $sourceApplicantIds);

            // Update foreign keys in patent_tickets table if it exists
        //    $updatedPatents = $this->updatePatentTickets($targetApplicantId, $sourceApplicantIds);

            // Count source applicants (for logging purposes only - no deletion)
            $sourceApplicantsCount = count($sourceApplicantIds);

            DB::commit();

            // Log the consolidation
            Log::info('Applicant consolidation completed', [
                'user' => auth()->user()->name,
                'target_applicant' => $targetApplicant->name,
                'source_applicants' => $sourceApplicants->pluck('name'),
                'updated_tickets' => $updatedTickets,
              //  'updated_patents' => $updatedPatents,
                'source_applicants_count' => $sourceApplicantsCount
            ]);

            $targetLabel = IdentityMasker::applicant($targetApplicant->name, $targetApplicant->code ?? null, $targetApplicant->id);

            return redirect()->route('applicants.index')->with('success', 
                "Successfully consolidated {$sourceApplicantsCount} applicants into '{$targetLabel}'. " .
                "Updated {$updatedTickets} trademark tickets. Source applicants were preserved."
            );

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Applicant consolidation failed', [
                'error' => $e->getMessage(),
                'user' => auth()->user()->name
            ]);

            return redirect()->back()->with('error', 'Consolidation failed: ' . $e->getMessage());
        }
    }

    /**
     * Update foreign keys in trade_mark_tickets table
     *
     * @param int $targetApplicantId
     * @param array $sourceApplicantIds
     * @return int
     */
    private function updateTrademarkTickets($targetApplicantId, $sourceApplicantIds)
    {
        return DB::table('trade_mark_tickets')
            ->whereIn('applicant_id', $sourceApplicantIds)
            ->update(['applicant_id' => $targetApplicantId]);
    }

    /**
     * Update foreign keys in patent_tickets table
     *
     * @param int $targetApplicantId
     * @param array $sourceApplicantIds
     * @return int
     */
    private function updatePatentTickets($targetApplicantId, $sourceApplicantIds)
    {
        if (Schema::hasTable('patent_tickets')) {
            return DB::table('patent_tickets')
                ->whereIn('applicant_id', $sourceApplicantIds)
                ->update(['applicant_id' => $targetApplicantId]);
        }
        return 0;
    }

    /**
     * Show soft deleted applicants
     *
     * @return \Illuminate\Http\Response
     */
    public function trashed()
    {
        $applicants = DB::table('applicants')
                ->leftJoin('countries', 'countries.id', '=', 'applicants.country_id')
                ->leftJoin('users', 'users.id', '=', 'applicants.added_by')
                ->select('applicants.id', 'applicants.name', 'applicants.name_en', 'applicants.name_ar',
                'applicants.address_en', 'applicants.address_ar', 'applicants.code',
                'countries.country_name','users.username', 'applicants.deleted_at')
                ->whereNotNull('applicants.deleted_at')
                ->orderBy('applicants.deleted_at', 'desc')
                ->get(); 

        return view('applicants.trashed', compact('applicants'));
    }

    /**
     * Restore a soft deleted applicant
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function restore($id)
    {
        $applicant = Applicant::withTrashed()->find($id);
        
        if (!$applicant) {
            return redirect()->route('applicants.trashed')->with('error', 'Applicant not found.');
        }
        
        if (!$applicant->trashed()) {
            return redirect()->route('applicants.trashed')->with('error', 'Applicant is not deleted.');
        }
        
        $applicant->restore();
        
        Log::info("Applicant restored: ID $id by user: " . auth()->user()->name);
        
        return redirect()->route('applicants.trashed')->with('success', 'Applicant restored successfully');
    }

    /**
     * Permanently delete an applicant
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function forceDelete($id)
    {
        $applicant = Applicant::withTrashed()->find($id);
        
        if (!$applicant) {
            return redirect()->route('applicants.trashed')->with('error', 'Applicant not found.');
        }
        
        if (!$applicant->trashed()) {
            return redirect()->route('applicants.trashed')->with('error', 'Applicant is not deleted.');
        }
        
        $applicant->forceDelete();
        
        Log::info("Applicant permanently deleted: ID $id by user: " . auth()->user()->name);
        
        return redirect()->route('applicants.trashed')->with('success', 'Applicant permanently deleted');
    }
}
