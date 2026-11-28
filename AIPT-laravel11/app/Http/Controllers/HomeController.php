<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\DeadlineDatesMessages;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {

        //dd(auth()->user());
        if(auth()->user()->department_id == 1){
           return redirect()->route('patent.patents');
        }
        
        // Redirect accounting department users to their module
        if(auth()->user()->department_id == 9){
           return redirect('/accounting');
        }
        
        // Redirect TMWatch department users to their module
        if(auth()->user()->department_id == 7){
           return redirect('/tmw');
        }
        
        // Redirect Litigation department users to their module
        if(auth()->user()->department_id == 8){
           return redirect('/litigation');
        }
        
        // Redirect HR department users to their module
        if(auth()->user()->department_id == 10){
           return redirect('/hr');
        }
        
        // Redirect Trademarks department users to their module
        if(auth()->user()->department_id == 2){
           return redirect('/trademarks');
        }
        
        if (auth()->user()->role->name !='manger') {
            $trademarkstkts = DB::table('trade_mark_tickets')
            ->where('trade_mark_tickets.assigned_to','=',auth()->user()->id)
            ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
            ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
            ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')  
            ->leftJoin('users', 'users.id', '=', 'trade_mark_tickets.assigned_to')  
            ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')  
            ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
             ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
             ->select('trade_mark_tickets.id' , 'trade_mark_tickets.TKT_Type' , 
            'trade_mark_tickets.clientref' , 'trade_mark_tickets.aiptref' ,
            'trade_mark_tickets.class' , 'trade_mark_tickets.register_no' , 
            'trade_mark_tickets.trademark_name' , 'trade_mark_tickets.renewal_date' , 
            'trade_mark_tickets.img_paths','trade_mark_tickets.filing_date' ,
            'associates.associate_name'   , 'countries.country_name' ,
            'procedures.procedure_name'   , 'trade_mark_tickets.filing_no',
            'methodes._methode_name'   , 'methodes.color' ,  'clients.client_name','applicants.name as apname',
            /*addedby*/'users.name','trade_mark_tickets.assigned_to')->orderBy ('trade_mark_tickets.filing_date', 'asc') 
            ->paginate(10); 
            $excceded_deadlines = DeadlineDatesMessages::where('deadline_dates_messages.noti_to','=',auth()->user()->id)
            ->where('deadline_dates_messages.date','<', Carbon::today())
             ->select('deadline_dates_messages.id','deadline_dates_messages.date','deadline_dates_messages.methode_id','deadline_dates_messages.related_TKT') // specify the columns you want
            ->get();
          
            $excceded_deadlinesArr = [];
            $Arr = [];
          foreach ($excceded_deadlines as $excceded_deadline) {
              $trademarkstktData = DB::table('trade_mark_tickets')          
                ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                ->where('trade_mark_tickets.methode_id', "=", $excceded_deadline->methode_id)
                ->where('trade_mark_tickets.id', "=", $excceded_deadline->related_TKT)
                ->select('trade_mark_tickets.id','trade_mark_tickets.aiptref',  'trade_mark_tickets.trademark_name', 'trade_mark_tickets.img_paths', 'trade_mark_tickets.methode_id', 'countries.country_name')
                ->orderBy('trade_mark_tickets.id', 'asc')
                ->first(); 
               
            if ($trademarkstktData) {
                 $Arr['info'] =   $trademarkstktData;  
                 $Arr['notification'] =   $excceded_deadline->date;  
              //$excceded_deadlinesArr = $trademarkstktData;
              //dd($Arr);
                array_push($excceded_deadlinesArr, $Arr);
          }
          
          }
          
            return view('homepages.employee', compact('trademarkstkts','excceded_deadlinesArr'));
        }
        Log::info(json_encode($request->all()).'/'.auth()->user()->name);
        return view('home');
    }

    public function draft()
    {
//        return HTTP::
        return view('draft');
    }

    /**
     * Mark a deadline as done
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function markDeadlineDone(Request $request)
    {
        try {
            $trademarkId = $request->input('trademark_id');
            
            if (!$trademarkId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Trademark ID is required'
                ], 400);
            }

            // Find and delete the deadline notification for this trademark and user
            $deleted = DeadlineDatesMessages::where('noti_to', auth()->user()->id)
                ->where('related_TKT', $trademarkId)
                ->where('date', '<', Carbon::today())
                ->delete();

            if ($deleted) {
                Log::info('Deadline marked as done', [
                    'user_id' => auth()->user()->id,
                    'trademark_id' => $trademarkId,
                    'deleted_count' => $deleted
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Deadline has been successfully marked as completed'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Deadline not found or already completed'
                ], 404);
            }

        } catch (\Exception $e) {
            Log::error('Error marking deadline as done: ' . $e->getMessage(), [
                'user_id' => auth()->user()->id,
                'trademark_id' => $request->input('trademark_id'),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while marking the deadline as done'
            ], 500);
        }
    }
    
}
