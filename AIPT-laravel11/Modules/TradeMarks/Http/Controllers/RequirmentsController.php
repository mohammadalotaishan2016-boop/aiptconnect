<?php

namespace Modules\TradeMarks\Http\Controllers;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\TradeMarks\Services\RequirementFeeScheduleService;
use Modules\TradeMarks\Services\RequirementManagementService;

class RequirmentsController extends Controller
{
    public function __construct(
        private RequirementManagementService $requirementService,
        private RequirementFeeScheduleService $feeScheduleService,
    )
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:requirment-edit', ['only' => ['approve', 'disapprove', 'forceDelete', 'restore']]);
        $this->middleware('permission:requirment-list', ['only' => ['result', 'trashed', 'pdf', 'show']]);

        $this->middleware('permission:requirment-list|requirment-create|requirment-edit|requirment-delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:requirment-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:requirment-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:requirment-delete', ['only' => ['destroy']]);
        $this->middleware('permission:requirment-select', ['only' => ['select']]);
    }

    public function index()
    {
        $requirments = $this->requirementService->getIndexRows();

        return view('trademarks::requirments.index', compact('requirments'));
    }

    public function create()
    {
        $options = $this->requirementService->getFormOptions();
        $countries = $options['countries'];
        $procedures = $options['procedures'];

        return view('trademarks::requirments.create', compact('countries', 'procedures'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'procedure_id' => 'required|exists:procedures,id',
            'country_id' => 'required|exists:countries,id',
            'Requirements' => 'required',
            'include_fee_table' => 'nullable|boolean',
            'include_vat' => 'nullable|boolean',
        ]);

        $this->requirementService->create($request->all());

        return redirect()->route('requirments.index')->with('success', 'action done successfully');
    }

    public function show($id)
    {
        $requirments = $this->requirementService->getById((int) $id);
        $feeSchedule = $requirments ? $this->feeScheduleService->forRequirement($requirments) : null;

        return view('trademarks::requirments.show', compact('requirments', 'feeSchedule'));
    }

    public function pdf($id)
    {
        $requirments = $this->requirementService->getById((int) $id);
        abort_unless($requirments, 404);

        $feeSchedule = $this->feeScheduleService->forRequirement($requirments);
        $before = $this->feeScheduleService->pdfHtml(
            $feeSchedule['before'] ?? (string) $requirments->Requirements
        );
        $after = $feeSchedule ? $this->feeScheduleService->pdfHtml($feeSchedule['after']) : '';

        $pdf = Pdf::loadView('trademarks::requirments.pdf', compact('requirments', 'feeSchedule', 'before', 'after'))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true);

        return $pdf->download('Requirement_Document_' . $requirments->id . '.pdf');
    }

    public function edit($id)
    {
        $data = $this->requirementService->getEditData((int) $id);
        $requirments = $data['requirments'];
        $countries = $data['countries'];
        $procedures = $data['procedures'];

        return view('trademarks::requirments.edit', compact('requirments', 'countries', 'procedures'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'procedure_id' => 'required|exists:procedures,id',
            'country_id' => 'required|exists:countries,id',
            'Requirements' => 'required',
            'include_fee_table' => 'nullable|boolean',
            'include_vat' => 'nullable|boolean',
        ]);

        $this->requirementService->update((int) $id, $request->all());

        return redirect()->route('requirments.index')->with('success', 'action done successfully');
    }

    public function destroy($id)
    {
        $this->requirementService->delete((int) $id);

        return redirect()->route('requirments.index')
            ->with('success', 'Requirment deleted successfully');
    }

    public function select(Request $request)
    {
        $options = $this->requirementService->getFormOptions();
        $countries = $options['countries'];
        $procedures = $options['procedures'];

        return view('trademarks::requirments.select', compact('countries', 'procedures'));
    }

    public function result(Request $request)
    {
        try {
            $result = $this->requirementService->filter(
                $request->input('procedures'),
                $request->input('countries')
            );

            if ($result['single']) {
                $requirments = $result['requirements'];
                if (!$requirments) {
                    return redirect()->back()->with('error', 'No requirement found for the selected procedure and country combination.');
                }

                $feeSchedule = $this->feeScheduleService->forRequirement($requirments);

                return view('trademarks::requirments.show', compact('requirments', 'feeSchedule'));
            }

            $requirments = $result['requirements'];

            return view('trademarks::requirments.index', compact('requirments'));
        } catch (\Exception $e) {
            Log::error('An error occurred in requirements filter: ' . $e->getMessage());

            return redirect()->back()->withErrors(['msg' => 'An error occurred while filtering requirements']);
        }
    }

    public function approve(Request $request, $id)
    {
        $this->requirementService->approve((int) $id, (int) $request->user()->id);

        return redirect()->back()->with('success', 'Requirement approved successfully');
    }

    public function disapprove(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $this->requirementService->disapprove((int) $id, $validated['reason'], (int) $request->user()->id);

        return redirect()->back()->with('success', 'Requirement disapproved successfully');
    }
}
