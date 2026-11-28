<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Services\PatentRequestService;

class RequestController extends Controller
{
    private const FIELDS = ['type', 'answred', 'name', 'email', 'phone', 'subject', 'message', 'response'];

    public function __construct(protected PatentRequestService $requestService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-requirment-list', ['only' => ['index', 'show']]);
        $this->middleware('permission:patents-requirment-create', ['only' => ['store', 'create']]);
        $this->middleware('permission:patents-requirment-edit', ['only' => ['update', 'edit']]);
        $this->middleware('permission:patents-requirment-delete', ['only' => ['destroy']]);

    }

    public function index()
    {
        $applications = $this->requestService->applicationOptions();
        $requests = $this->requestService->all();

        return view('patent::requests.index', compact('requests', 'applications'));
    }

    public function create()
    {
        $applications = $this->requestService->applicationOptions();

        return view('patent::requests.create', compact('applications'));
    }

    public function store(Request $request)
    {
        $this->requestService->create($this->formData($request), $request->user());

        return redirect()->route('patent.requests.index')->with('success', 'Request added successfully.');
    }

    public function edit(int $id)
    {
        $requestItem = $this->requestService->find($id);

        return view('patent::requests.edit', compact('requestItem'));
    }

    public function update(Request $request, int $id)
    {
        $this->requestService->update($id, $this->formData($request), $request->user());

        return redirect()->route('patent.requests.index')->with('success', 'Request updated successfully.');
    }

    public function destroy(int $id)
    {
        $this->requestService->delete($id);

        return redirect()->route('patent.requests.index')->with('success', 'Request deleted successfully.');
    }

    private function formData(Request $request): array
    {
        // The form sends the linked application as "id_type".
        return $request->only(self::FIELDS) + ['table_id' => $request->input('id_type')];
    }
}
