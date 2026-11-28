<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;
use Modules\Patent\import\DesignTicketsImport;
use Modules\Patent\Services\DesignService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DesignController extends Controller
{
    private const CREATE_FIELDS = [
        'client_ref', 'aipt_ref', 'design_title', 'filing_no', 'filing_date', 'registration_no', 'registration_date',
        'application_status', 'methode_id', 'procedure_id', 'route',
        'clients_fk', 'assigneds_fk', 'applicants_fk', 'associate_fk', 'countries_fk', 'services_fk',
    ];

    private const UPDATE_FIELDS = [
        'application_status', 'client_ref', 'aipt_ref', 'application_title', 'design_title', 'filing_no', 'filing_date',
        'registration_no', 'registration_date', 'methode_id', 'procedure_id', 'route',
        'associates_fks', 'clients_fk', 'applicants_fk', 'countries_fk', 'associate_fk', 'assigneds_fk',
    ];

    private const COUNTRY_DETAIL_FIELDS = [
        'route', 'aipt_ref', 'client_ref', 'filing_date', 'filing_no', 'Periority_no', 'Periority_date', 'methode_id',
        'attachment', 'associates_fks', 'assigneds_fk', 'date_type', 'manual_date', 'deadlines',
    ];

    private const TRANSACTION_FIELDS = [
        'transaction_type_id', 'amount', 'currency', 'exchange_rate', 'transaction_date', 'deadline',
        'country', 'description', 'target_type', 'target_id',
    ];

    public function __construct(protected DesignService $designService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-design-list', ['only' => ['index', 'ajax', 'show', 'transactions']]);
        $this->middleware('permission:patents-design-edit', ['only' => ['editCountryDetails', 'updateCountryDetails', 'edit', 'syncToTransactions', 'update']]);
        $this->middleware('permission:patents-design-create', ['only' => ['create', 'store', 'createTransaction']]);
        $this->middleware('permission:patents-design-delete', ['only' => ['destroy']]);
        $this->middleware('permission:patents-design-export', ['only' => ['importExcel', 'downloadTemplate']]);

    }

    public function index()
    {
        // data, clients, countries
        return view('patent::design.index', $this->designService->indexData());
    }

    public function ajax()
    {
        return DataTables::of($this->designService->listQuery())
            ->addColumn('actions', function ($row) {
                return '
            <a href="' . route('patent.designs.show', $row->id) . '" class="btn btn-info btn-sm">View</a>
            <a href="' . route('patent.designs.edit', $row->id) . '" class="btn btn-primary btn-sm">Edit</a>
        ';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function create()
    {
        // clients, applicants, associates, countries, methods, service_types, procedures, users
        return view('patent::design.create', $this->designService->createFormData());
    }


    public function store(Request $request)
    {
        $this->designService->create($request->only(self::CREATE_FIELDS), $request->user());

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name . 'store');

        return redirect()->route('patent.design.index')->with('success', 'تم الحفظ');
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        $path = public_path('templates/design_import_template.xlsx');

        return response()->download($path, 'design_import_template.xlsx');
    }

    public function edit(int $id)
    {
        return view('patent::design.edit', $this->designService->editData($id));
    }

    public function editCountryDetails(int $country_id)
    {
        // countryDetails, countries, methods, associates, users, assigneds_ids, has_deadline, histories, application
        return view('patent::design.countryDeails', $this->designService->countryDetailsPageData($country_id));
    }

    public function updateCountryDetails(Request $request, $id)
    {
        $countryDetails = $this->designService->findCountryDetails($id);

        if (!$countryDetails) {
            return back()->with('error', 'Country details not found.');
        }

        // fields, associates, assignees, history, deadlines and the note — one transaction
        $result = $this->designService->updateCountryDetails(
            $countryDetails,
            $request->only(self::COUNTRY_DETAIL_FIELDS),
            $request->user(),
            // رفع الملفات أو الكومنت إن وُجد (called inside the transaction, at the same point as before)
            fn () => $this->noteFromRequest($request, $countryDetails->id)
        );

        if (! $result['success']) {
            return redirect()->route('patent.design.country-details.edit', $id)->with('error', 'Error: ' . $result['error']);
        }

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name);

        return redirect()
            ->route('patent.design.country-details.edit', $id)
            ->with('success', 'Details updated successfully.');
    }

    public function show(int $id)
    {
        // data, results
        return view('patent::design.show', $this->designService->showData($id));
    }

    public function update(Request $request, $id)
    {
        // the design, its links, countries, history and the note — one transaction
        $result = $this->designService->update(
            $id,
            $request->only(self::UPDATE_FIELDS),
            $request->user(),
            // called inside the transaction, at the same point as before
            fn () => $this->noteFromRequest($request, $id)
        );

        if (! $result['success']) {
            return back()->with('error', 'Error: ' . $result['error']);
        }

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name);

        return redirect()->route('patent.design.edit', $id)->with('success', 'Application updated successfully.');
    }

    public function destroy(int $id)
    {
        $this->designService->delete($id);

        return response()->json(['status' => 'success', 'message' => 'deleted']);
    }

    /**
     * Display transactions for a design.
     */
    public function transactions(int $id)
    {
        $design = $this->designService->find($id);

        if (!$design) {
            return redirect()->route('patent.design.index')->with('error', 'Design not found.');
        }

        // + transactions, transactionTypes, clients, countries
        return view('patent::design.transactions', compact('design') + $this->designService->transactionsPageData($id));
    }

    /**
     * Create a transaction for a design.
     */
    public function createTransaction(Request $request, int $id)
    {
        $design = $this->designService->find($id);

        if (!$design) {
            return redirect()->route('patent.design.index')->with('error', 'Design not found.');
        }

        $request->validate([
            'transaction_type_id' => 'required|exists:actions_type_transactions,id',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'transaction_date' => 'nullable|date',
            'country' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        $this->designService->createTransaction($id, $request->only(self::TRANSACTION_FIELDS), $request->user());

        return redirect()->route('patent.design.transactions', $id)
            ->with('success', 'Transaction created successfully.');
    }

    /**
     * Sync design data to transactions (create transactions from design data).
     */
    public function syncToTransactions(Request $request, int $id)
    {
        $design = $this->designService->find($id);

        if (!$design) {
            return redirect()->route('patent.design.index')->with('error', 'Design not found.');
        }

        $transactionsCreated = $this->designService->syncToTransactions($id, $request->user());

        return redirect()->route('patent.design.transactions', $id)
            ->with('success', "Successfully synced {$transactionsCreated} transactions.");
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv'
        ]);

        Excel::import(new DesignTicketsImport, $request->file('file'));

        return redirect()->back()->with('success', 'تم استيراد الإكسل بنجاح');
    }

    /**
     * The request part of the old fileUploadPost(): validates the note (and stores the attachment in public/PT_files)
     * when the form sent a file or a comment. The service calls it inside its transaction, so a ValidationException
     * rolls the update back and shows "Error: …" like before; the service then saves the "Notes" row and logs.
     *
     * @return array{comment: string, file_path: string|null, log: string}|null
     */
    private function noteFromRequest(Request $request, $id): ?array
    {
        if (! $request->hasFile('attach') && is_null($request->patent_comment)) {
            return null;
        }

        if ($request->hasFile('attach')) {
            $request->validate([
                'patent_comment' => 'required|max:250',
                'attach' => 'required',
            ]);
            $fileName = uniqid() . '_' . $id . '_' . auth()->user()->id . '.' . $request->attach->extension();

            $request->attach->move(public_path('PT_files'), $fileName);
        } else {
            $request->validate([
                'patent_comment' => 'required|max:50',
            ]);
            $fileName = null;
        }

        return [
            'comment' => $request->patent_comment,
            'file_path' => $fileName,
            'log' => json_encode($request->all()) . '/' . auth()->user()->name,
        ];
    }
}
