<?php

namespace Modules\Accounting\Http\Controllers;

use App\Models\Associate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Accounting\Entities\AssociateBill;
use Modules\Accounting\Entities\AssociateBillLine;
use Modules\Accounting\Entities\Attachment;
use Modules\Accounting\Entities\Client;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\IssuerBranch;
use Modules\Accounting\Services\AssociateApPaymentService;

class AssociateBillController extends Controller
{
    public function __construct(
        protected AssociateApPaymentService $apPaymentService
    ) {
        $this->middleware('permission:accounting.associate-bills.view', ['only' => ['index', 'show']]);
        $this->middleware('permission:accounting.associate-bills.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.associate-bills.edit', ['only' => ['edit', 'update', 'attachAttachment']]);
        $this->middleware('permission:accounting.associate-bills.delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $q = AssociateBill::with(['associate', 'issuerBranch'])
            ->orderByDesc('bill_date')
            ->orderByDesc('id');

        if ($request->filled('associate_id')) {
            $q->where('associate_id', (int) $request->associate_id);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        $bills = $q->paginate(20)->withQueryString();
        $associates = Associate::orderBy('associate_name')->get();

        return view('accounting::associate_bills.index', compact('bills', 'associates'));
    }

    public function create(): View
    {
        $associates = Associate::orderBy('associate_name')->get();
        $clients = Client::orderBy('name')->get();
        $invoices = Invoice::with('client')->orderByDesc('id')->limit(500)->get();
        $branches = IssuerBranch::orderBy('name')->get();

        return view('accounting::associate_bills.create', compact('associates', 'clients', 'invoices', 'branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'associate_id' => 'required|exists:associates,id',
            'reference_number' => 'nullable|string|max:128',
            'bill_date' => 'required|date',
            'due_date' => 'nullable|date',
            'currency' => 'required|string|size:3',
            'status' => 'required|in:'.implode(',', AssociateBill::statuses()),
            'notes' => 'nullable|string',
            'issuer_branch_id' => 'nullable|exists:acc_issuer_branches,id',
            'lines' => 'required|array|min:1',
            'lines.*.description' => 'required|string|max:512',
            'lines.*.quantity' => 'nullable|numeric|min:0',
            'lines.*.unit_amount' => 'nullable|numeric|min:0',
            'lines.*.line_total' => 'required|numeric|min:0',
            'lines.*.acc_client_id' => 'nullable|exists:acc_clients,id',
            'lines.*.acc_invoice_id' => 'nullable|exists:acc_invoices,id',
        ]);

        $bill = new AssociateBill($data);
        $bill->created_by = auth()->id();
        $bill->save();

        foreach (array_values($data['lines']) as $i => $row) {
            AssociateBillLine::create([
                'associate_bill_id' => $bill->id,
                'sort_order' => $i,
                'description' => $row['description'],
                'quantity' => $row['quantity'] ?? 1,
                'unit_amount' => $row['unit_amount'] ?? null,
                'line_total' => $row['line_total'],
                'acc_client_id' => $row['acc_client_id'] ?? null,
                'acc_invoice_id' => $row['acc_invoice_id'] ?? null,
            ]);
        }

        $bill->recalculateTotalFromLines();
        $this->apPaymentService->syncBillStatus($bill->fresh(['lines']));

        return redirect()->route('accounting.associate-bills.show', $bill)->with('success', 'Associate bill saved.');
    }

    public function show(AssociateBill $associateBill): View
    {
        $associateBill->load([
            'associate',
            'issuerBranch',
            'attachments',
            'lines.accClient',
            'lines.invoice',
            'lines.allocations.payment',
        ]);

        return view('accounting::associate_bills.show', compact('associateBill'));
    }

    public function edit(AssociateBill $associateBill): View
    {
        if ($associateBill->lines()->whereHas('allocations')->exists()) {
            return redirect()->route('accounting.associate-bills.show', $associateBill)
                ->with('error', 'Cannot edit lines after payments have been allocated. Reverse payments first if changes are required.');
        }

        $associateBill->load('lines');
        $associates = Associate::orderBy('associate_name')->get();
        $clients = Client::orderBy('name')->get();
        $invoices = Invoice::with('client')->orderByDesc('id')->limit(500)->get();
        $branches = IssuerBranch::orderBy('name')->get();

        return view('accounting::associate_bills.edit', compact('associateBill', 'associates', 'clients', 'invoices', 'branches'));
    }

    public function update(Request $request, AssociateBill $associateBill): RedirectResponse
    {
        if ($associateBill->lines()->whereHas('allocations')->exists()) {
            return redirect()->route('accounting.associate-bills.show', $associateBill)
                ->with('error', 'Cannot change lines after payments have been allocated.');
        }

        $data = $request->validate([
            'associate_id' => 'required|exists:associates,id',
            'reference_number' => 'nullable|string|max:128',
            'bill_date' => 'required|date',
            'due_date' => 'nullable|date',
            'currency' => 'required|string|size:3',
            'status' => 'required|in:'.implode(',', AssociateBill::statuses()),
            'notes' => 'nullable|string',
            'issuer_branch_id' => 'nullable|exists:acc_issuer_branches,id',
            'lines' => 'required|array|min:1',
            'lines.*.description' => 'required|string|max:512',
            'lines.*.quantity' => 'nullable|numeric|min:0',
            'lines.*.unit_amount' => 'nullable|numeric|min:0',
            'lines.*.line_total' => 'required|numeric|min:0',
            'lines.*.acc_client_id' => 'nullable|exists:acc_clients,id',
            'lines.*.acc_invoice_id' => 'nullable|exists:acc_invoices,id',
        ]);

        $associateBill->update(collect($data)->except('lines')->all());

        $associateBill->lines()->delete();
        foreach (array_values($data['lines']) as $i => $row) {
            AssociateBillLine::create([
                'associate_bill_id' => $associateBill->id,
                'sort_order' => $i,
                'description' => $row['description'],
                'quantity' => $row['quantity'] ?? 1,
                'unit_amount' => $row['unit_amount'] ?? null,
                'line_total' => $row['line_total'],
                'acc_client_id' => $row['acc_client_id'] ?? null,
                'acc_invoice_id' => $row['acc_invoice_id'] ?? null,
            ]);
        }

        $associateBill->recalculateTotalFromLines();
        $this->apPaymentService->syncBillStatus($associateBill->fresh(['lines']));

        return redirect()->route('accounting.associate-bills.show', $associateBill)->with('success', 'Bill updated.');
    }

    public function attachAttachment(Request $request, AssociateBill $associateBill): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|max:10240|mimes:pdf,jpeg,png,jpg,doc,docx,xls,xlsx',
        ]);

        $file = $request->file('file');
        $filename = time().'_'.$file->getClientOriginalName();
        $path = $file->storeAs('attachments/associate_bills', $filename, 'public');

        Attachment::create([
            'filename' => $file->getClientOriginalName(),
            'path' => $path,
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'attachable_type' => AssociateBill::class,
            'attachable_id' => $associateBill->id,
        ]);

        return redirect()->back()->with('success', 'File uploaded.');
    }
}
