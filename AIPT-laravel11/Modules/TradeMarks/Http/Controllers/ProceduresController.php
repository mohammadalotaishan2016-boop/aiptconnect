<?php

namespace Modules\TradeMarks\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\TradeMarks\Services\ProcedureManagementService;

class ProceduresController extends Controller
{
    public function __construct(private ProcedureManagementService $procedureService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:procedure-list', ['only' => ['trashed']]);

        $this->middleware('auth');
        $this->middleware('permission:procedure-list|procedure-create|procedure-edit|procedure-delete', ['only' => ['index', 'show']]);
        $this->middleware('permission:procedure-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:procedure-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:procedure-delete', ['only' => ['destroy', 'restore', 'forceDelete']]);
        $this->middleware('permission:procedure-consolidate', ['only' => ['showConsolidationForm', 'consolidateProcedures']]);
    }

    public function index(Request $request)
    {
        $data = $this->procedureService->getListing($request->all());
        $Procedures = $data['procedures'];
        $methodes = $data['methodes'];

        return view('trademarks::procedures.index', compact('Procedures', 'methodes'));
    }

    public function create()
    {
        $methodes = $this->procedureService->getMethodes();

        return view('trademarks::procedures.add', compact('methodes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required',
            'methodes' => 'required|exists:methodes,id',
        ]);

        $procedure = $this->procedureService->create(
            $validated,
            (int) $request->user()->id,
            (string) $request->user()->name,
            $request->all()
        );

        if ($procedure) {
            return redirect()->route('procedures.index')
                ->with('success', 'Procedure created successfully');
        }

        return redirect()->back()->with('error', 'Failed to create procedure')->withInput();
    }

    public function show($id)
    {
        $procedure = $this->procedureService->findActive((int) $id);
        if (!$procedure) {
            return redirect()->route('procedures.index')->with('error', 'Procedure not found.');
        }
        if ($procedure->trashed()) {
            return redirect()->route('procedures.index')
                ->with('error', 'Procedure not found or has been deleted.');
        }

        return view('trademarks::procedures.show', compact('procedure'));
    }

    public function edit($id)
    {
        $procedure = $this->procedureService->findActive((int) $id);
        if (!$procedure) {
            return redirect()->route('procedures.index')->with('error', 'Procedure not found.');
        }
        if ($procedure->trashed()) {
            return redirect()->route('procedures.index')
                ->with('error', 'Procedure not found or has been deleted.');
        }

        $data = $this->procedureService->getEditData((int) $id);
        $procedures = $data['procedures'];
        $methode = $data['methode'];

        return view('trademarks::procedures.edit', compact('procedures', 'methode'));
    }

    public function update(Request $request, $id)
    {
        $procedure = $this->procedureService->findActive((int) $id);
        if (!$procedure) {
            return redirect()->route('procedures.index')->with('error', 'Procedure not found.');
        }

        $validated = $request->validate([
            'name' => 'required',
            'methodes' => 'required|exists:methodes,id',
        ]);

        $this->procedureService->update(
            $procedure,
            $validated,
            $request->all(),
            (string) $request->user()->name
        );

        return redirect()->route('procedures.index')->with('success', 'Procedure updated successfully');
    }

    public function destroy($id)
    {
        $result = $this->procedureService->delete((int) $id, (string) request()->user()->name);
        if ($result !== 'deleted') {
            $message = $result === 'not_found' ? 'Procedure not found.' : 'Procedure is already deleted.';

            return redirect()->route('procedures.index')->with('error', $message);
        }

        return redirect()->route('procedures.index')
            ->with('success', 'Procedure has been deleted successfully');
    }

    public function trashed(Request $request)
    {
        $data = $this->procedureService->getListing($request->all(), true);
        $Procedures = $data['procedures'];
        $methodes = $data['methodes'];

        return view('trademarks::procedures.trashed', compact('Procedures', 'methodes'));
    }

    public function restore($id)
    {
        $result = $this->procedureService->restore((int) $id, (string) request()->user()->name);
        if ($result !== 'restored') {
            $message = $result === 'not_found' ? 'Procedure not found.' : 'Procedure is not deleted.';

            return redirect()->route('procedures.trashed')->with('error', $message);
        }

        return redirect()->route('procedures.trashed')->with('success', 'Procedure restored successfully');
    }

    public function forceDelete($id)
    {
        $result = $this->procedureService->forceDelete((int) $id, (string) request()->user()->name);
        if ($result !== 'deleted') {
            $message = $result === 'not_found'
                ? 'Procedure not found.'
                : 'Procedure must be soft deleted first.';

            return redirect()->route('procedures.trashed')->with('error', $message);
        }

        return redirect()->route('procedures.trashed')->with('success', 'Procedure permanently deleted');
    }

    public function showConsolidationForm()
    {
        $procedures = $this->procedureService->getConsolidationOptions();

        return view('trademarks::procedures.consolidate', compact('procedures'));
    }

    public function consolidateProcedures(Request $request)
    {
        $validated = $request->validate([
            'target_procedure_id' => 'required|exists:procedures,id',
            'source_procedure_ids' => 'required|array|min:1',
            'source_procedure_ids.*' => 'exists:procedures,id',
        ]);

        try {
            $result = $this->procedureService->consolidate(
                (int) $validated['target_procedure_id'],
                $validated['source_procedure_ids'],
                (string) $request->user()->name
            );

            return redirect()->route('procedures.index')->with(
                'success',
                "Successfully consolidated {$result['source_count']} procedures into '{$result['target_name']}'. " .
                "Updated {$result['updated_tickets']} trademark tickets and {$result['updated_requirements']} requirements. Source procedures were preserved."
            );
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            Log::error('Procedure consolidation failed', [
                'error' => $e->getMessage(),
                'user' => $request->user()->name,
            ]);

            return redirect()->back()->with('error', 'Consolidation failed: ' . $e->getMessage());
        }
    }
}
