<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Services\RequirementService;

class RequirmentController extends Controller
{
    private const RULES = [
        'requirements' => 'required',
        'country_id' => 'required',
        'procedure_id' => 'required',
    ];

    public function __construct(protected RequirementService $requirementService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-requirment-approve', ['only' => ['approve', 'disapprove']]);

        // Permissions are still disabled (known issue P-04).
        $this->middleware('permission:patents-requirment-list', ['only' => ['index', 'data']]);
        $this->middleware('permission:patents-requirment-create', ['only' => ['store']]);
        $this->middleware('permission:patents-requirment-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:patents-requirment-delete', ['only' => ['destroy']]);
    }

    public function index()
    {
        return view('patent::requirements.index', $this->requirementService->filterOptions());
    }

    public function data(Request $request)
    {
        $filters = $request->only(['country_id', 'procedure_id']);

        return response()->json($this->requirementService->all($filters));
    }

    public function store(Request $request)
    {
        $data = $request->validate(self::RULES);

        $this->requirementService->create($data, $request->user());

        return response()->json(['success' => true]);
    }

    public function edit(int $id)
    {
        return response()->json($this->requirementService->find($id));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate(self::RULES);

        $this->requirementService->update($id, $data);

        return response()->json(['success' => true]);
    }

    public function destroy(int $id)
    {
        $this->requirementService->delete($id);

        return response()->json(['success' => true]);
    }

    public function approve(Request $request, int $id)
    {
        $this->requirementService->approve($id, $request->user());

        return response()->json(['success' => true]);
    }

    public function disapprove(Request $request, int $id)
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $this->requirementService->disapprove($id, $request->input('reason'), $request->user());

        return response()->json(['success' => true]);
    }
}
