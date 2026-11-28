<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Services\ServiceTypeService;

class ServiceTypeController extends Controller
{
    private const FIELDS = ['service_name', 'description', 'table_type'];

    public function __construct(protected ServiceTypeService $serviceTypeService)
    {
        // Permissions are still disabled (known issue P-04).
        $this->middleware('permission:patents-servicetype-list', ['only' => ['index', 'data']]);
        $this->middleware('permission:patents-servicetype-create', ['only' => ['store']]);
        $this->middleware('permission:patents-servicetype-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:patents-servicetype-delete', ['only' => ['destroy']]);
    }

    public function index()
    {
        $tableTypes = $this->serviceTypeService->tableTypes();

        return view('patent::service_types.index', compact('tableTypes'));
    }

    public function data(Request $request)
    {
        return response()->json($this->serviceTypeService->all($request->input('table_type')));
    }

    public function store(Request $request)
    {
        $this->serviceTypeService->create($request->only(self::FIELDS), $request->user());

        return response()->json(['status' => 'success']);
    }

    public function edit(int $id)
    {
        return response()->json($this->serviceTypeService->find($id));
    }

    public function update(Request $request, int $id)
    {
        $this->serviceTypeService->update($id, $request->only(self::FIELDS));

        return response()->json(['status' => 'updated']);
    }

    public function destroy(int $id)
    {
        $this->serviceTypeService->delete($id);

        return response()->json(['status' => 'deleted']);
    }
}
