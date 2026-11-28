<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Services\PatentTicketService;

class PatentController extends Controller
{


    public function __construct(protected PatentTicketService $ticketService)
    {
    //    $this->middleware('permission:patents-patent-list', ['only' => ['index']]);
    //    $this->middleware('permission:patents-patent-create', ['only' => ['create', 'store']]);
    //    $this->middleware('permission:patents-patent-edit', ['only' => ['edit', 'update']]);
    //    $this->middleware('permission:patents-patent-delete', ['only' => ['destroy']]);
    }




    public function index()
    {
        $tkts = $this->ticketService->paginate();

        return view('patent::tkts.index', compact('tkts'));
    }

    public function create()
    {
        $associates = $this->ticketService->associates();
        $procedures = $this->ticketService->procedures();
        $methodes   = $this->ticketService->methodes();
        $services   = $this->ticketService->services();
        $users      = $this->ticketService->users();

        return view('patent::tkts.create', compact('associates', 'procedures', 'methodes', 'services', 'users'));
    }

    public function store(Request $request)
    {
        $data = $request->except('_token');
        $data['created_at'] = now();
        $this->ticketService->insert($data);

        return redirect()->route('patent.tkts.index')->with('success', 'تم الحفظ بنجاح');
    }

    public function edit($id)
    {
        $tkt = $this->ticketService->find($id);

        $associates = $this->ticketService->associates();
        $procedures = $this->ticketService->procedures();
        $methodes   = $this->ticketService->methodes();
        $services   = $this->ticketService->services();
        $users      = $this->ticketService->users();

        return view('patent::tkts.edit', compact('tkt', 'associates', 'procedures', 'methodes', 'services', 'users'));
    }

    public function update(Request $request, $id)
    {
        $data = $request->except('_token', '_method');
        $data['updated_at'] = now();
        $this->ticketService->update($id, $data);

        return redirect()->route('patent.tkts.index')->with('success', 'تم التحديث بنجاح');
    }

    public function destroy($id)
    {
        $this->ticketService->delete($id);

        return redirect()->back()->with('success', 'تم الحذف بنجاح');
    }
}
