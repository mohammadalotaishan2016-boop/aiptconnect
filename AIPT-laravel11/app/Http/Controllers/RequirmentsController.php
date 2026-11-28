<?php
namespace App\Http\Controllers;
use App\Models\Requirments;
use Illuminate\Http\Request;
use DB;
use Illuminate\Support\Facades\Log;
class RequirmentsController extends Controller
{
        /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:requirment-list', ['only' => ['result', 'show']]);
        $this->middleware('permission:requirment-edit', ['only' => ['uploadImage']]);

         $this->middleware('permission:requirment-list|requirment-create|requirment-edit|requirment-delete', ['only' => ['index','store']]);
         $this->middleware('permission:requirment-create', ['only' => ['create','store']]);
         $this->middleware('permission:requirment-edit', ['only' => ['edit','update']]);
         $this->middleware('permission:requirment-delete', ['only' => ['destroy']]);
         $this->middleware('permission:requirment-select', ['only' => ['select']]);
         
    }
    
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
         $requirments = Requirments::leftJoin('procedures', 'procedures.id', '=', 'requirments.procedure_id')
         ->leftJoin('countries', 'countries.id', '=', 'requirments.country_id')
         ->select('requirments.id','procedures.procedure_name','countries.country_name','requirments.Requirements')
         ->paginate(10);
       
         return view('requirments.index',compact('requirments'));
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $countries  = DB::table('countries')->get(['id','country_name']);
        $procedures  = DB::table('procedures')->where('methode_id', 2646)->get(['id','procedure_name']);
        return view('requirments.create',compact('countries','procedures'));
    }
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'procedure_id'=> 'required|exists:procedures,id',
            'country_id'=> 'required|exists:countries,id',
            'Requirements'=> 'required']); 
        Requirments::create($request->all());
        return redirect()->route('requirments.index')->with('success','action done successfully');
    }
    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Requirments  $requirments
     * @return \Illuminate\Http\Response
     */
    public function show(Requirments $requirments , $id)
    {
        $requirments = Requirments::select('requirments.id','requirments.country_id','requirments.procedure_id','requirments.Requirements')
        ->where('requirments.id',$id)
        ->first();
        return view('requirments.show',compact('requirments'));
    }
    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Requirments  $requirments
     * @return \Illuminate\Http\Response
     */
    public function edit(Requirments $requirments,$id)
    {  
        $countries  = DB::table('countries')->get(['id','country_name']);
        $procedures  = DB::table('procedures')
         ->where('methode_id', 2646)
        ->get(['id','procedure_name']);
        $requirments = Requirments::select('requirments.id','requirments.country_id','requirments.procedure_id','requirments.Requirements')
        ->where('requirments.id',$id)
        ->first();
        return view('requirments.edit',compact('requirments','countries','procedures'));
    }
    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Requirments  $requirments
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Requirments $requirments,$id)
    {
      
        $validatedData = $request->validate([
            'procedure_id'=> 'required|exists:procedures,id',
            'country_id'=> 'required|exists:countries,id',
            'Requirements'=> 'required']); 
        $requirments = Requirments::findOrFail($id);
        $requirments->update($request->all());
        return redirect()->route('requirments.index')->with('success','action done successfully');
    }
    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Requirments  $requirments
     * @return \Illuminate\Http\Response
     */
    public function destroy(Requirments $requirments , $id)
    {
              //  if(auth()->user()->id != 1 || auth()->user()->id != 16 || auth()->user()->id != 10){
                  //  dd(auth()->user()->id);
              //  return abort(401);
              //  } 
        $requirments = Requirments::find($id);
        $requirments->delete();
        return redirect()->route('requirments.index')
          ->with('success', 'Requirment deleted successfully');
    }
    function select(Request $request) {
        $countries  = DB::table('countries')->get(['id','country_name']);
        $procedures  = DB::table('procedures')
          ->where('methode_id', 2646)
        ->get(['id','procedure_name']);
        return view('requirments.select',compact('countries','procedures'));
        //dd($request);
    }
    function result(Request $request) {
        try {
            $query = Requirments::leftJoin('procedures', 'procedures.id', '=', 'requirments.procedure_id')
                ->leftJoin('countries', 'countries.id', '=', 'requirments.country_id')
                ->select('requirments.id','procedures.procedure_name','countries.country_name','requirments.Requirements');
            
            // Apply filters based on what's selected
            if($request->procedures && $request->procedures != '0'){
                $query->where('requirments.procedure_id', (int) $request->procedures);
            }
            
            if($request->countries && $request->countries != '0'){
                $query->where('requirments.country_id', (int) $request->countries);
            }
            
            // If both procedure and country are selected, show single result
            if($request->procedures && $request->procedures != '0' && $request->countries && $request->countries != '0'){
                $requirment = $query->first();
                
                // Check if requirement exists
                if (!$requirment) {
                    return redirect()->back()->with('error', 'No requirement found for the selected procedure and country combination.');
                }
                
                return view('requirments.show', compact('requirment')); 
            } else {
                // Show paginated list for single filter or no filter
                $requirments = $query->paginate(10);
                return view('requirments.index', compact('requirments'));
            }
            
        } catch (\Exception $e) { 
            Log::error('An error occurred in requirements filter: ' . $e->getMessage());
            return redirect()->back()->withErrors(['msg' => 'An error occurred while filtering requirements']);
        }
    }
}