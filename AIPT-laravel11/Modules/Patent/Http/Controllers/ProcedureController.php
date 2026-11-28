<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Services\ProcedureService;

class ProcedureController extends Controller
{
    public function __construct(protected ProcedureService $procedureService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-procedure-edit', ['only' => ['showConsolidationForm', 'consolidateprocedures']]);
        $this->middleware('permission:patents-procedure-list', ['only' => ['getProcedures']]);

        $this->middleware('permission:patents-procedure-list', ['only' => ['index', 'data']]);
        $this->middleware('permission:patents-procedure-create', ['only' => ['store']]);
        $this->middleware('permission:patents-procedure-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:patents-procedure-delete', ['only' => ['destroy']]);
    }

    /* =========================
        INDEX
    ========================== */
    public function index()
    {
        $tableTypes = $this->procedureService->tableTypes();
        $methods = $this->procedureService->methodOptions();

        return view('patent::procedures.index', compact('tableTypes', 'methods'));
    }

    /* =========================
        DATATABLE DATA
    ========================== */
    public function data(Request $request)
    {
        return response()->json($this->procedureService->all($request->input('table_type')));
    }

    /* =========================
        STORE
    ========================== */
    public function store(Request $request)
    {
        $data = $request->validate([
            'procedure_name' => 'required|string|max:255|unique:pt_procedures,procedure_name',
            'method_id'      => 'nullable|integer|exists:pt_methodes,id',
            'table_type'     => 'required|string',
        ]);

        $this->procedureService->create($data, $request->user());

        return response()->json(['message' => 'Procedure created successfully']);
    }

    /* =========================
        EDIT
    ========================== */
    public function edit(int $id)
    {
        return response()->json($this->procedureService->find($id));
    }

    /* =========================
        UPDATE
    ========================== */
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'procedure_name' => 'required|string|max:255|unique:pt_procedures,procedure_name,' . $id,
            'method_id'      => 'nullable|integer|exists:pt_methodes,id',
            'table_type'     => 'required|string',
        ]);

        $this->procedureService->update($id, $data, $request->user());

        return response()->json(['message' => 'Procedure updated successfully']);
    }

    /* =========================
        DELETE
    ========================== */
    public function destroy(int $id)
    {
        $this->procedureService->delete($id);

        return response()->json(['message' => 'Procedure deleted successfully']);
    }

    /* =========================
        CONSOLIDATION FORM
    ========================== */
    public function showConsolidationForm()
    {
        $procedures = $this->procedureService->allByName();

        return view('patent::procedures.consolidate', compact('procedures'));
    }

    /* =========================
        CONSOLIDATE PROCEDURES
    ========================== */
    public function consolidateProcedures(Request $request)
    {
        $request->validate([
            'target_procedure_id'  => 'required|exists:pt_procedures,id',
            'source_procedure_ids' => 'required|array|min:1',
            'source_procedure_ids.*' => 'exists:pt_procedures,id',
        ]);

        $targetId = $request->target_procedure_id;
        $sourceIds = $request->source_procedure_ids;

        if (in_array($targetId, $sourceIds)) {
            return back()->with('error', 'Target procedure cannot be in source list');
        }

        // moves the patents to the target and deletes the sources — one transaction
        $result = $this->procedureService->consolidate($targetId, $sourceIds, auth()->user());

        if (! $result['success']) {
            return back()->with('error', $result['error']);
        }

        return redirect()
            ->route('patent.procedures.index')
            ->with('success', "Merged {$result['deleted']} procedures into {$result['target']->procedure_name}");
    }

    public function getProcedures(int $method_id)
    {
        return response()->json($this->procedureService->byMethod($method_id));
    }
}
