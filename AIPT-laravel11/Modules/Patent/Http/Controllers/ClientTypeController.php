<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Services\ClientTypeService;

class ClientTypeController extends Controller
{
    public function __construct(protected ClientTypeService $clientTypeService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-clientType-create', ['only' => ['create']]);
        $this->middleware('permission:patents-clientType-list', ['only' => ['show']]);
        $this->middleware('permission:patents-clientType-edit', ['only' => ['edit']]);

        // Permissions are still disabled (known issue P-04).
        $this->middleware('permission:patents-clientType-list', ['only' => ['index']]);
        $this->middleware('permission:patents-clientType-create', ['only' => ['store']]);
        $this->middleware('permission:patents-clientType-edit', ['only' => ['update']]);
        $this->middleware('permission:patents-clientType-delete', ['only' => ['destroy']]);
    }

    public function index()
    {
        $types = $this->clientTypeService->all();

        return view('patent::clients.client_types.index', compact('types'));
    }

    public function store(Request $request)
    {
        $this->clientTypeService->create($request->input('type_client_name'), $request->user());

        return response()->json(['message' => 'Saved successfully']);
    }

    public function update(Request $request, int $id)
    {
        $this->clientTypeService->update($id, $request->input('type_client_name'), $request->user());

        return response()->json(['message' => 'Updated successfully']);
    }

    public function destroy(Request $request, int $id)
    {
        $this->clientTypeService->delete($id, $request->user());

        return response()->json(['message' => 'Type deleted successfully']);
    }
}
