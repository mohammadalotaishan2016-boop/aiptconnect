<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\Patent\Services\StatusService;

class StatusController extends Controller
{
    public function __construct(protected StatusService $statusService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-status-create', ['only' => ['create']]);

        // Permissions are still disabled (known issue P-04).
        $this->middleware('permission:patents-status-list', ['only' => ['index', 'data']]);
        $this->middleware('permission:patents-status-create', ['only' => ['store']]);
        $this->middleware('permission:patents-status-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:patents-status-delete', ['only' => ['destroy']]);
    }

    public function index()
    {
        return view('patent::status.index');
    }

    public function data()
    {
        return response()->json($this->statusService->all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'methode_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('pt_methodes')
                    ->where(function ($query) use ($request) {
                        return $query->where('table_type', $request->table_type);
                    }),
            ],
            'color' => 'required|string',
            'table_type' => 'required|string',
            'has_deadline' => 'nullable|boolean',
        ]);

        // the status and its country deadline rows — one transaction
        $result = $this->statusService->create($data, auth()->id());

        if (! $result['success']) {
            return response()->json(['error' => 'Failed to create status', 'details' => $result['error']], 500);
        }

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name . ' store');

        return response()->json(['message' => 'Status created successfully']);
    }

    public function edit(int $id)
    {
        return response()->json($this->statusService->find($id));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'methode_name' => 'required|string|max:255|unique:pt_methodes,methode_name,' . $id,
            'color' => 'required|string',
            'table_type' => 'required|string',
            'has_deadline' => 'nullable|boolean',
        ]);

        // the status and its country deadline rows — one transaction
        $result = $this->statusService->update($id, $data);

        if (! $result['success']) {
            return response()->json(['error' => 'Update failed', 'details' => $result['error']], 500);
        }

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name . ' update');
        return response()->json(['message' => 'Status updated successfully']);
    }

    public function destroy($id)
    {
        $result = $this->statusService->delete($id);

        if (! $result['success']) {
            return response()->json(['error' => 'Delete failed', 'details' => $result['error']], 500);
        }

        Log::info('Deleted status: ' . json_encode($result['status']) . ' by ' . auth()->user()->name);
        return response()->json(['message' => 'Status deleted successfully']);
    }
}
