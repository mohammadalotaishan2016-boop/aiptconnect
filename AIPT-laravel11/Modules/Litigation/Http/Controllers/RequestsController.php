<?php

namespace Modules\Litigation\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Litigation\Entities\LiRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RequestsController extends Controller 
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
     
     function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-requests-list|litigation-requests-view', ['only' => ['index','show']]);
        $this->middleware('permission:litigation-requests-create', ['only' => ['create','store']]);
        $this->middleware('permission:litigation-requests-edit', ['only' => ['edit','update','storeMessage','linkTicket']]);
        $this->middleware('permission:litigation-requests-non-respond-index', ['only' => ['nonRespondIndex']]);
    }
    
    public function index()
    {
     //   dd(12);
        $requests = DB::table('li_requests')
      //  ->leftJoin('pt_patent_tkts', 'pt_patent_tkts.id', '=', 'li_requests.related_TKT')
        //->leftJoin('users', 'users.id', '=', 'li_requests.handeled_by')
        ->leftJoin('users', 'users.id', '=', 'li_requests.handeled_by')
        ->select('li_requests.id','li_requests.type',
        'li_requests.name','li_requests.email',
        'li_requests.phone','li_requests.subject','li_requests.response',
        'li_requests.handeled_by','li_requests.created_at',
        /*addedby*/'users.name as added_by')
        ->orderBy ('li_requests.id', 'asc')
        ->get();
        //dd($requests);
        return view('litigation::tickets.index', compact('requests'));

       // return view('patents::index');
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */


    function nonRespondIndex(){
        $requests = DB::table('li_requests')
        ->leftJoin('pt_patent_tkts', 'pt_patent_tkts.id', '=', 'li_requests.related_TKT')
        ->leftJoin('users', 'users.id', '=', 'li_requests.added_by')
        // response is NOT NULL in the table, so a request without an answer holds ''.
        ->where(function ($q) {
            $q->whereNull('li_requests.response')->orWhere('li_requests.response', '');
        })
        ->select('li_requests.id','li_requests.type',
        'li_requests.name','li_requests.email',
        'li_requests.phone','li_requests.subject', 'li_requests.response',
        'li_requests.handeled_by','li_requests.related_TKT','li_requests.created_at',
        /*addedby*/'users.name as added_by')
        ->orderBy ('li_requests.id', 'asc')
        ->get();
        //dd($requests);
        $nonResponded = true;

        return view('litigation::tickets.index', compact('requests', 'nonResponded'));
    } 
    public function create()
    {

        
        $users = User::withTrashed()->litigationAttorneys()->get(['id', 'name']);
        $tkts  = DB::table('li_cases')->whereNull('deleted_at')->select(['id', 'aiptref'])->get();
       
        return view('litigation::tickets.create', compact('users','tkts'));
        
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
       
            $request->validate([
            'type'=>   'required||in:complain,inquiry',
            'name'=>   'required',       
            'email'=>   'required|email', 
            'phone'=>   'required|regex:/^([0-9\s\-\+\(\)]*)$/|min:10', 
            'subject'=>   'required|max:50', 
            'message'=>   'required|string',
            ]);

            if (!is_null($request->related)) {
                $request->validate([
                    'related'=>   'required|exists:li_cases,id',
                    ]);
            }

            if (!is_null($request->Assign)) {
                $request->validate([
                    'Assign'=>   'required|exists:users,id',
                    ]);
            }

            $req = LiRequests::insertGetId([
            'type'=>   $request->type ,
            'name'=>   $request->name ,
            'email'=>   $request->email ,
            'phone'=>   $request->phone ,
            'subject'=>   $request->subject ,
            'message'=>   $request->message ,
            'related_TKT'=>   $request->related ,
            'handeled_by'=>   $request->Assign ,
            'added_by' => auth()->user()->id,
            'created_at'=> now()
            ]);
            //dd($req);
            if (!is_null($request->related)) {
            DB::table('li_requests')->where('id', $req)->update(['related_TKT'=> (int) $request->related]);
            }
            if (!is_null($request->Assign)) {
                DB::table('li_requests')->where('id', $req)->update(['handeled_by'=>$request->Assign]);
                }
            Log::info(json_encode($request->all()).'/'.auth()->user()->name);
            return redirect()->route('litigation.requests.index')->with('success','request created successfully');
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        $ticket = DB::table('li_requests as r')
            ->leftJoin('li_cases', 'li_cases.id', '=', 'r.related_TKT')
            ->leftJoin('users as creator', 'creator.id', '=', 'r.added_by')
            ->leftJoin('users as handler', 'handler.id', '=', 'r.handeled_by')
            ->where('r.id', '=', $id)
            ->select(
                'r.*',
                'li_cases.aiptref as related_case_ref',
                'li_cases.title as related_case_title',
                'creator.name as added_by_name',
                'handler.name as handler_name'
            )
            ->first();

        if (!$ticket) {
            abort(404);
        }

        $users = User::withTrashed()->litigationAttorneys()->get(['id', 'name']);
        $tkts = DB::table('li_cases')->whereNull('deleted_at')->select(['id', 'aiptref'])->get();

        $messages = DB::table('li_request_messages')
            ->leftJoin('users', 'users.id', '=', 'li_request_messages.sender_id')
            ->where('request_id', $id)
            ->orderBy('li_request_messages.created_at')
            ->get([
                'li_request_messages.id',
                'li_request_messages.sender_type',
                'li_request_messages.sender_id',
                'li_request_messages.message',
                'li_request_messages.created_at',
                'users.name as sender_name',
            ]);

        $conversation = collect();

        if (!empty($ticket->message)) {
            $conversation->push([
                'sender_type' => 'client',
                'sender_name' => $ticket->name,
                'message' => $ticket->message,
                'timestamp' => Carbon::parse($ticket->created_at),
            ]);
        }

        if (!empty($ticket->response)) {
            $conversation->push([
                'sender_type' => 'staff',
                'sender_name' => $ticket->handler_name ?? 'Staff',
                'message' => $ticket->response,
                'timestamp' => $ticket->updated_at ? Carbon::parse($ticket->updated_at) : Carbon::parse($ticket->created_at),
            ]);
        }

        foreach ($messages as $message) {
            $conversation->push([
                'sender_type' => $message->sender_type,
                'sender_name' => $message->sender_type === 'staff'
                    ? ($message->sender_name ?? 'Staff')
                    : $ticket->name,
                'message' => $message->message,
                'timestamp' => Carbon::parse($message->created_at),
            ]);
        }

        $conversation = $conversation->sortBy('timestamp')->values();

        return view('litigation::tickets.edit', [
            'users' => $users,
            'tkts' => $tkts,
            'ticket' => $ticket,
            'conversation' => $conversation,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        // The show page is the request's edit form.
        return redirect()->route('litigation.requests.show', $id);
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'type' => 'required|in:complain,inquiry',
            'Assign' => 'nullable|exists:users,id',
            'name' => 'required',
            'email' => 'required|email',
            'phone' => 'required|regex:/^([0-9\s\-\+\(\)]*)$/|min:10',
            'subject' => 'required|max:50',
            'message' => 'nullable|string',
        ]);

        if (!is_null($request->related)) {
            $request->validate(['related' => 'exists:li_cases,id']);
        }

        $updateData = [
            'type' => $request->type,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'subject' => $request->subject,
            'handeled_by' => $request->Assign,
           
            'updated_at' => now(),
        ];

        if ($request->filled('message')) {
            $updateData['message'] = $request->message;
        }

        if (!is_null($request->related)) {
            $updateData['related_TKT'] = $request->related;
        }

        DB::table('li_requests')->where('id', $id)->update($updateData);

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
        return redirect()->route('litigation.requests.show', $id)->with('success', 'Request updated successfully');
    }

    public function storeMessage(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string',
        ]);

        $ticket = DB::table('li_requests')->where('id', $id)->first();
        if (!$ticket) {
            abort(404);
        }

        DB::table('li_request_messages')->insert([
            'request_id' => $id,
            'sender_type' => 'staff',
            'sender_id' => auth()->id(),
            'message' => $request->message,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (is_null($ticket->handeled_by)) {
            DB::table('li_requests')->where('id', $id)->update([
                'handeled_by' => auth()->id(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->back()->with('success', 'Message sent successfully');
    }

    public function linkTicket(Request $request, $id)
    {
        $request->validate([
            'linked_ticket_id' => 'required|exists:li_requests,id',
            'notes' => 'nullable|string',
        ]);

        $exists = DB::table('li_request_links')
            ->where('request_id', $id)
            ->where('linked_request_id', $request->linked_ticket_id)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'This ticket is already linked.');
        }

        DB::table('li_request_links')->insert([
            'request_id' => $id,
            'linked_request_id' => $request->linked_ticket_id,
            'notes' => $request->notes,
            'added_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('li_request_links')->insert([
            'request_id' => $request->linked_ticket_id,
            'linked_request_id' => $id,
            'notes' => $request->notes,
            'added_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Log::info('Ticket linked: ' . $id . ' <-> ' . $request->linked_ticket_id . ' by ' . auth()->user()->name);

        return redirect()->back()->with('success', 'Ticket linked successfully');
    }


}
