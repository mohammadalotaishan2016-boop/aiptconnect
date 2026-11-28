<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use Datatables;
use App\Models\Message;

use App\Models\User;
use App\Models\TrademarkTicketHistory;

use Illuminate\Support\Facades\Notification;
use App\Notifications\TrademarksNotification;


class NotificationController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:notification-list', ['only' => ['index', 'viewnotification', 'notificationall', 'show', 'relatedNotification']]);
        $this->middleware('permission:notification-create', ['only' => ['create', 'addnotificationtotrademark', 'store']]);
        $this->middleware('permission:notification-delete', ['only' => ['destroy']]);
        $this->middleware('permission:notification-edit', ['only' => ['edit', 'extend', 'update']]);
    }

    public function viewnotification ()
    {
        return view('notification.index');
    }

    function notificationall() {
       
        $Messages = DB::table('deadline_dates_messages')
        ->where('deadline_dates_messages.date', '>=', Carbon::today())
        ->get();
       // $Messages =  Message::where('department_id', '=', auth()->user()->department_id)->get();
        return view('notification.index-all' , compact('Messages'));
    }

   
   /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create($id)
    {   
      
        $trade_mark_tickets =  DB::table('trade_mark_tickets')->select('id','trademark_name')->get();
       // dd($trade_mark_tickets);
        return view('notification.add',compact('trade_mark_tickets','id'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request  )
    {
       // dd($request);
       $trade_mark_tickets =  DB::table('trade_mark_tickets')->select('id','trademark_name')->get();

            $request->validate([
                "Title" => "required",
                "discription" => "required",
                "date" => "required|date"
            ]);

            Message::create([
            "title" => $request->id,
            "message" => $request->Title .'at this trademark with discrption ' . $request->discription,    
            "date" => $request->date,
            "department_id"=>2,
            ]);

            $notifiedUser =  User::where('department_id', '=', 2)->get();

            Notification::send($notifiedUser,new TrademarksNotification($request->Title,$request->discription,$request->date,$request->trademarks));
            
            TrademarkTicketHistory::create([
                'type'=> 'status update',
                'comment'=>' Notification created:'.$request->Title,
                'status'=> 'created successfully',
                'related_TKT'=> $request->id,
                'added_by' => auth()->user()->id,
                'created_at'=>now()
              ]);

            return redirect()->route('trademarkstkts.show', [$request->id])->with('success2','Notification created successfully');
            //return redirect()->back()->with('success','Notification created successfully');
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
        //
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
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
      
    }
    
    function addnotificationtotrademark($id) {
               // dd(1);
        return redirect()->back()->with('success2','Notification added successfully');
        //return redirect()->back()->with(['success','action done successfully']); 
      }
      function relatedNotification($id) {
        $Messages = Message::where('title',$id)->get();
        return view('notification.index-related',compact('Messages'));

      }
      
      function extend(Request $request){
        //dd($request);
        $id = $request->query('id');
        $date = $request->query('date');
        $message = DB::table('deadline_dates_messages')->where('id', $id)->first();
        if (
            $message
            && \Illuminate\Support\Facades\Schema::hasColumn('trade_mark_tickets', 'verified_at')
            && DB::table('trade_mark_tickets')
                ->where('id', $message->related_TKT)
                ->whereNull('deleted_at')
                ->whereNotNull('verified_at')
                ->exists()
        ) {
            return redirect()->back()->with('error', 'This trademark is verified and cannot be edited. Remove the verified label to make changes.');
        }
        $t = new \DateTime($date);
        //$p= (int)$request->methode;
        //$t->modify("+0day")->format('Y-m-d');
        $formattedDate = $t->format('Y-m-d');
        $dayTowBefore = (clone $t)->sub(new \DateInterval('P2D'));
        DB::table('deadline_dates_messages')->where('id',$id)
        ->update([
            "predate" => $dayTowBefore,
            "date" => $formattedDate,
        ]);
        return redirect()->back()->with('success2','Notification updated successfully');
        //dd($deadline_dates);
      }
      
       function markasread($id)  {
        //dd($id);
       //$notification =  DB::table('deadline_dates')->where('id',$id)->get();

       
          DB::table('deadline_dates_messages')
          ->where('id', $id)
          ->update([
            'seen_by' =>  json_encode([
              'current_status' => 1,
              ]),
          ]);
        return redirect()->back()->with('success2','Notification updated successfully');
        
      }
}
