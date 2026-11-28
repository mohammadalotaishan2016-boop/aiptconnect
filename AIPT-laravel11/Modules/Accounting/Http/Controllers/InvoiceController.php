<?php

namespace Modules\Accounting\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Modules\Accounting\Entities\Client;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\Attachment;
use Modules\Accounting\Enums\InvoiceStatus;
use Modules\Accounting\Entities\InvoiceItem;
use Modules\Accounting\Entities\InvoiceAdder;
use Modules\Accounting\Entities\StatementLine;
use Illuminate\Validation\Rule; // For unique validation
use Illuminate\Validation\Rules\Enum; // For enum validation

class InvoiceController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.invoices.view|accounting.invoices.show', ['only' => [
            'index', 'show', 'getClient', 'getInvoiceItems', 'getAdders', 'getPayments', 'getStatementLines',
            'getAttachments', 'fetchCurrencies',
        ]]);
        $this->middleware('permission:accounting.invoices.create', ['only' => ['create', 'createWithItems', 'store', 'storeWithItems']]);
        $this->middleware('permission:accounting.invoices.edit', ['only' => ['edit', 'update', 'updateWithItems', 'attachAttachment']]);
        $this->middleware('permission:accounting.invoices.delete', ['only' => ['destroy']]);
        $this->middleware('permission:accounting.invoices.restore', ['only' => ['restore']]);
        $this->middleware('permission:accounting.invoices.status.manage', ['only' => [
            'updateStatus', 'markAsIssued', 'markAsPaid', 'markAsCancelled',
        ]]);
    }

    private function canUseAccountingMemo(?\App\Models\User $user): bool
    {
        if (!$user) {
            return false;
        }

        $accountingDepartments = [1, 2, 3, 4, 5, 6, 8];

        if (in_array((int) ($user->department_id ?? 0), $accountingDepartments, true)) {
            return true;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole(['accounting-manager', 'accounting-employee', 'admin', 'super-admin'])) {
            return true;
        }

        if (method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('accounting-access')) {
            return true;
        }

        return false;
    }

    /**
     * Display a listing of the invoices with optional search.
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));

        $query = Invoice::with(['client', 'items', 'adders', 'payments', 'statementLines']);

     if ($search !== '') {
    $like = '%' . $search . '%';

$query->where(function ($q) use ($like, $search) {

    $q->where('invoice_number', 'like', $like)
      ->orWhere('client_ref', 'like', $like)
      ->orWhere('aipt_ref', 'like', $like)

      ->orWhereHas('client', function ($cq) use ($like) {
          $cq->where('name', 'like', $like)
             ->orWhere('reference', 'like', $like);
      })

      ->orWhereHas('statementLines', function ($slq) use ($like) {
          $slq->where('filing_no', 'like', $like)
              ->orWhere('particulars', 'like', $like);
      });

});
}

        $invoices = $query
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('accounting::invoices.index', compact('invoices', 'search'));
    }

    /**
     * Show the form for creating a new invoice.
     *
     * This endpoint is kept for backward compatibility, but we now use the
     * unified "create with items & adders" UI.
     */
    public function create(Request $request): View
    {
        $clients = Client::all();
        $sections = \Modules\Accounting\Entities\Section::all();
        $services = \Modules\Accounting\Entities\Service::all();
        $issuerBranches = \Modules\Accounting\Entities\IssuerBranch::orderBy('name')->get();

        return view('accounting::invoices.create_with_items', compact(
            'clients',
            'sections',
            'services',
            'issuerBranches'
        ));
    }

    /**
     * Show the form for creating a new invoice with items and adders.
     * @return View
     */
    public function createWithItems(): View
    {
        $clients = Client::all();
        $sections = \Modules\Accounting\Entities\Section::all();
        $services = \Modules\Accounting\Entities\Service::all();
        $issuerBranches = \Modules\Accounting\Entities\IssuerBranch::orderBy('name')->get();
        return view('accounting::invoices.create_with_items', compact('clients', 'sections', 'services', 'issuerBranches'));
    }

    /**
     * Store a newly created invoice with items and adders in one action.
     * @param Request $request
     * @return RedirectResponse
     */
    public function storeWithItems(Request $request): RedirectResponse
    {
        $validatedData = $request->validate([
            // Invoice data
            'client_id' => ['required', 'exists:acc_clients,id'],
            'client_ref' => ['nullable', 'string', 'max:255'],
            'aipt_ref' => ['nullable', 'string', 'max:255'],
            'issuer_branch_id' => ['nullable', 'exists:acc_issuer_branches,id'],
            'invoice_number' => ['required', 'string', 'unique:acc_invoices,invoice_number'],
            'invoice_date' => ['required', 'date'],
            'status' => ['required', 'string', 'in:draft,issued,paid,cancelled,paid_partial,non_paid'],
            'notes' => ['nullable', 'string'],
            'accounting_memo' => ['nullable', 'string'],
            
            // Items array
            'items' => ['required', 'array', 'min:1'],
            'items.*.acc_sections_id' => ['nullable', 'exists:acc_sections,id'],
            'items.*.acc_services_id' => ['nullable', 'exists:acc_services,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.fees' => ['required', 'numeric', 'min:0'],
            'items.*.attorney_fees' => ['required', 'numeric', 'min:0'],
            'items.*.currency' => ['required', 'string', 'size:3'],
            'items.*.exchange_rate' => ['required', 'numeric', 'min:0'],
            'items.*.value_usd' => ['nullable', 'numeric', 'min:0'],
            'items.*.line_net' => ['required', 'numeric', 'min:0'],
            'items.*.tax_percentage' => ['required', 'numeric', 'min:0'],
            'items.*.tax_amount' => ['required', 'numeric', 'min:0'],
            'items.*.total_per_item' => ['required', 'numeric', 'min:0'],
            'items.*.total_usd' => ['required', 'numeric', 'min:0'],
            'items.*.note' => ['nullable', 'string'],
            
            // Adders array (optional)
            'adders' => ['nullable', 'array'],
            'adders.*.name' => ['required', 'string', 'max:255'],
            'adders.*.description' => ['nullable', 'string'],
            'adders.*.type' => ['required', 'in:charge,discount'],
            'adders.*.amount' => ['required', 'numeric', 'min:0'],
            'adders.*.currency' => ['required', 'string', 'size:3'],
            'adders.*.percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'adders.*.is_percentage' => ['nullable', 'boolean'],
            'adders.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'adders.*.usd_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            DB::beginTransaction();

            // Validate that we have the required data
            if (empty($validatedData['items']) || !is_array($validatedData['items'])) {
                throw new \Exception('Invoice items are required');
            }

            // Create the invoice
            $user = auth()->user();
            $canUseAccountingMemo = $this->canUseAccountingMemo($user);

            $invoiceData = [
                'client_id' => $validatedData['client_id'],
                'client_ref' => $validatedData['client_ref'] ?? null,
                'aipt_ref' => $validatedData['aipt_ref'] ?? null,
                'issuer_branch_id' => $validatedData['issuer_branch_id'] ?? null,
                'invoice_number' => $validatedData['invoice_number'],
                'invoice_date' => $validatedData['invoice_date'],
                'status' => $validatedData['status'],
                'discount_amount' => 0, // Will be calculated
                'gross_amount' => 0, // Will be calculated
                'notes' => $validatedData['notes'] ?? '',
                'accounting_memo' => $canUseAccountingMemo ? ($validatedData['accounting_memo'] ?? null) : null,
                'added_by' => auth()->id(),
            ];

            $invoice = Invoice::create($invoiceData);

            // Create invoice items
            $subtotal = 0;
            foreach ($validatedData['items'] as $itemData) {
                // Map the simplified form data to the database structure
                $itemData['from_amount'] = $itemData['fees'] + $itemData['attorney_fees'];
                $itemData['from_currency'] = $itemData['currency'];
                $itemData['exchange_rate'] = $itemData['exchange_rate'];
                
                // Calculate value_usd if not provided
                if (empty($itemData['value_usd'])) {
                    $lineNet = $itemData['line_net'];
                    $exchangeRate = $itemData['exchange_rate'];
                    $itemData['value_usd'] = $lineNet / $exchangeRate;
                }
                
                $itemData['to_amount'] = $itemData['value_usd'];
                $itemData['to_currency'] = 'USD';
                $itemData['tax_value'] = $itemData['tax_amount'];
                $itemData['line_gross'] = $itemData['total_per_item'];
                
                $invoice->items()->create($itemData);
                $subtotal += $itemData['total_usd']; // Use USD total for invoice total
            }

            // Create invoice adders
            $totalAdders = 0;
            if (isset($validatedData['adders']) && is_array($validatedData['adders'])) {
                foreach ($validatedData['adders'] as $adderData) {
                    // Ensure all required fields have default values
                    $adderData['is_percentage'] = $adderData['is_percentage'] ?? false;
                    $adderData['sort_order'] = $adderData['sort_order'] ?? 0;
                    $adderData['description'] = $adderData['description'] ?? '';
                    
                    // Set percentage based on is_percentage flag
                    if ($adderData['is_percentage']) {
                        $adderData['percentage'] = $adderData['amount'];
                    } else {
                        $adderData['percentage'] = null;
                    }
                    
                    try {
                        $adder = $invoice->adders()->create($adderData);
                        
                        // Calculate adder impact on total
                        $adderAmount = $adderData['usd_value'] ?? $adderData['amount'];
                        if ($adderData['type'] === 'charge') {
                            $totalAdders += $adderAmount;
                        } else {
                            $totalAdders -= $adderAmount;
                        }
                    } catch (\Exception $e) {
                        // Log the error but continue with other adders
                        \Log::error('Failed to create invoice adder: ' . $e->getMessage(), [
                            'adder_data' => $adderData,
                            'invoice_id' => $invoice->id
                        ]);
                    }
                }
            }

            // Calculate totals
            $grossAmount = $subtotal + $totalAdders;

            // Update invoice with calculated totals
            $invoice->update([
                'discount_amount' => $totalAdders < 0 ? abs($totalAdders) : 0,
                'gross_amount' => $grossAmount,
            ]);

            DB::commit();

            return redirect()->route('accounting.invoices.show', $invoice)
                             ->with('success', 'Invoice created successfully with items and adders.');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Invoice creation failed: ' . $e->getMessage(), [
                'request_data' => $request->all(),
                'user_id' => auth()->id()
            ]);
            return back()->withInput()->withErrors(['error' => 'Failed to create invoice: ' . $e->getMessage()]);
        }
    }

    /**
     * Store a newly created invoice in storage.
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $validatedData = $request->validate([
            'client_id' => ['required', 'exists:acc_clients,id'],
            'client_ref' => ['nullable', 'string', 'max:255'],
            'aipt_ref' => ['nullable', 'string', 'max:255'],
            'issuer_branch_id' => ['nullable', 'exists:acc_issuer_branches,id'],
            'invoice_number' => ['required', 'string', 'unique:acc_invoices,invoice_number'],
            'invoice_date' => ['required', 'date'],
            'status' => ['required', 'string', 'in:draft,issued,paid,cancelled,paid_partial,non_paid'],
            'tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'gross_amount' => ['nullable', 'numeric', 'min:0'],
            'net_amount' => ['nullable', 'numeric', 'min:0'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'accounting_memo' => ['nullable', 'string'],
            'added_by' => ['nullable', 'exists:users,id']
        ]);

        // Set default values for nullable fields
        $validatedData['tax_percentage'] = $validatedData['tax_percentage'] ?? 0;
        $validatedData['tax_amount'] = $validatedData['tax_amount'] ?? 0;
        $validatedData['discount_amount'] = $validatedData['discount_amount'] ?? 0;
        $validatedData['gross_amount'] = $validatedData['gross_amount'] ?? 0;
        $validatedData['net_amount'] = $validatedData['net_amount'] ?? 0;
        $validatedData['subtotal'] = $validatedData['subtotal'] ?? 0;
        
        // Set the added_by field to current user if not provided
        $validatedData['added_by'] = $validatedData['added_by'] ?? auth()->id();

        $user = auth()->user();
        $canUseAccountingMemo = $this->canUseAccountingMemo($user);
        if (!$canUseAccountingMemo) {
            unset($validatedData['accounting_memo']);
        }

        $invoice = Invoice::create($validatedData);
        return redirect()->route('accounting.invoices.show', $invoice)
                         ->with('success', 'Invoice created successfully.');
    }

    /**
     * Show the specified invoice.
     * @param Invoice $invoice
     * @return View
     */
public function show(Invoice $invoice): View
{
    $addedByName = User::where('id', $invoice->added_by)->value('name');
    $invoice->added_by_name = $addedByName;

    $invoice->load(['client', 'issuerBranch', 'invoiceItems', 'adders', 'payments', 'attachments', 'statementLines.statement']);

    // If invoice amounts are zero but statement line(s) exist (e.g. from import with old mapping), sync from statement
    if ((float) $invoice->gross_amount == 0) {
        $lines = StatementLine::where('invoice_id', $invoice->id)->get();
        if ($lines->isNotEmpty()) {
            $totalFees = (float) $lines->sum('total_fees');
            $totalVat = (float) $lines->sum('vat_amount');
            if ($totalFees > 0) {
                $invoice->gross_amount = $totalFees;
                $invoice->saveQuietly();
                $firstItem = $invoice->invoiceItems->first();
                if ($firstItem && (float) $firstItem->line_gross == 0) {
                    $lineNet = $totalFees - $totalVat;
                    $taxPct = $lineNet > 0 && $totalVat > 0 ? round(100 * $totalVat / $lineNet, 2) : 0;
                    $firstItem->update([
                        'from_amount'    => $totalFees,
                        'line_net'       => $lineNet,
                        'tax_value'      => $totalVat,
                        'tax_percentage' => $taxPct,
                        'line_gross'     => $totalFees,
                        'to_amount'      => $totalFees,
                    ]);
                    $invoice->load(['invoiceItems']);
                }
            }
        }
    }

    return view('accounting::invoices.show', compact('invoice'));
}

    /**
     * Show the form for editing the specified invoice (with items and adders, same UI as create-with-items).
     * @param Invoice $invoice
     * @return View
     */
    public function edit(Invoice $invoice): View
    {
        $invoice->load(['invoiceItems', 'adders']);
        $clients = Client::all();
        $sections = \Modules\Accounting\Entities\Section::all();
        $services = \Modules\Accounting\Entities\Service::all();
        $issuerBranches = \Modules\Accounting\Entities\IssuerBranch::orderBy('name')->get();
        return view('accounting::invoices.edit_with_items', compact('invoice', 'clients', 'sections', 'services', 'issuerBranches'));
    }

    /**
     * Update the specified invoice with items and adders (same structure as storeWithItems).
     * @param Request $request
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function updateWithItems(Request $request, Invoice $invoice): RedirectResponse
    {
        $validatedData = $request->validate([
            'client_id' => ['required', 'exists:acc_clients,id'],
            'client_ref' => ['nullable', 'string', 'max:255'],
            'aipt_ref' => ['nullable', 'string', 'max:255'],
            'issuer_branch_id' => ['nullable', 'exists:acc_issuer_branches,id'],
            'invoice_number' => ['required', 'string', Rule::unique('acc_invoices', 'invoice_number')->ignore($invoice->id)],
            'invoice_date' => ['required', 'date'],
            'status' => ['required', 'string', 'in:draft,issued,paid,cancelled,paid_partial,non_paid'],
            'notes' => ['nullable', 'string'],
            'accounting_memo' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.acc_sections_id' => ['nullable', 'exists:acc_sections,id'],
            'items.*.acc_services_id' => ['nullable', 'exists:acc_services,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.fees' => ['required', 'numeric', 'min:0'],
            'items.*.attorney_fees' => ['required', 'numeric', 'min:0'],
            'items.*.currency' => ['required', 'string', 'size:3'],
            'items.*.exchange_rate' => ['required', 'numeric', 'min:0'],
            'items.*.value_usd' => ['nullable', 'numeric', 'min:0'],
            'items.*.line_net' => ['required', 'numeric', 'min:0'],
            'items.*.tax_percentage' => ['required', 'numeric', 'min:0'],
            'items.*.tax_amount' => ['required', 'numeric', 'min:0'],
            'items.*.total_per_item' => ['required', 'numeric', 'min:0'],
            'items.*.total_usd' => ['required', 'numeric', 'min:0'],
            'items.*.note' => ['nullable', 'string'],
            'adders' => ['nullable', 'array'],
            'adders.*.name' => ['required', 'string', 'max:255'],
            'adders.*.description' => ['nullable', 'string'],
            'adders.*.type' => ['required', 'in:charge,discount'],
            'adders.*.amount' => ['required', 'numeric', 'min:0'],
            'adders.*.currency' => ['required', 'string', 'size:3'],
            'adders.*.percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'adders.*.is_percentage' => ['nullable', 'boolean'],
            'adders.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'adders.*.usd_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            DB::beginTransaction();

            $user = auth()->user();
            $canUseAccountingMemo = $this->canUseAccountingMemo($user);

            $invoice->update([
                'client_id' => $validatedData['client_id'],
                'client_ref' => $validatedData['client_ref'] ?? null,
                'aipt_ref' => $validatedData['aipt_ref'] ?? null,
                'issuer_branch_id' => $validatedData['issuer_branch_id'] ?? null,
                'invoice_date' => $validatedData['invoice_date'],
                'status' => $validatedData['status'],
                'notes' => $validatedData['notes'] ?? '',
                'accounting_memo' => $canUseAccountingMemo ? ($validatedData['accounting_memo'] ?? null) : null,
            ]);

            // Replace invoice items: delete existing, create from request
            $invoice->items()->delete();
            $subtotal = 0;
            foreach ($validatedData['items'] as $itemData) {
                $itemData['from_amount'] = $itemData['fees'] + $itemData['attorney_fees'];
                $itemData['from_currency'] = $itemData['currency'];
                $itemData['exchange_rate'] = $itemData['exchange_rate'];
                if (empty($itemData['value_usd'])) {
                    $itemData['value_usd'] = $itemData['line_net'] / ($itemData['exchange_rate'] ?: 1);
                }
                $itemData['to_amount'] = $itemData['value_usd'];
                $itemData['to_currency'] = 'USD';
                $itemData['tax_value'] = $itemData['tax_amount'];
                $itemData['line_gross'] = $itemData['total_per_item'];
                $invoice->items()->create($itemData);
                $subtotal += $itemData['total_usd'];
            }

            // Replace adders
            $invoice->adders()->delete();
            $totalAdders = 0;
            if (!empty($validatedData['adders'])) {
                foreach ($validatedData['adders'] as $adderData) {
                    $adderData['is_percentage'] = $adderData['is_percentage'] ?? false;
                    $adderData['sort_order'] = $adderData['sort_order'] ?? 0;
                    $adderData['description'] = $adderData['description'] ?? '';
                    if ($adderData['is_percentage']) {
                        $adderData['percentage'] = $adderData['amount'];
                    } else {
                        $adderData['percentage'] = null;
                    }
                    $adder = $invoice->adders()->create($adderData);
                    $adderAmount = $adderData['usd_value'] ?? $adderData['amount'];
                    if ($adderData['type'] === 'charge') {
                        $totalAdders += $adderAmount;
                    } else {
                        $totalAdders -= $adderAmount;
                    }
                }
            }

            $grossAmount = $subtotal + $totalAdders;
            $invoice->update([
                'discount_amount' => $totalAdders < 0 ? abs($totalAdders) : 0,
                'gross_amount' => $grossAmount,
            ]);

            DB::commit();
            return redirect()->route('accounting.invoices.show', $invoice)
                ->with('success', 'Invoice updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Invoice update failed: ' . $e->getMessage(), ['invoice_id' => $invoice->id]);
            return back()->withInput()->withErrors(['error' => 'Failed to update invoice: ' . $e->getMessage()]);
        }
    }

    /**
     * Update the specified invoice in storage.
     * @param Request $request
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $validatedData = $request->validate([
            'client_id' => ['required', 'exists:acc_clients,id'],
          //  'invoice_number' => ['required', 'string', Rule::unique('acc_invoices')->ignore($invoice->id)],
            'aipt_ref' => ['nullable', 'string', 'max:255'],
            'issuer_branch_id' => ['nullable', 'exists:acc_issuer_branches,id'],
            'invoice_date' => ['required', 'date'],
            'status' => ['required', 'string', 'in:draft,issued,paid,cancelled,paid_partial,non_paid'],
            'tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'gross_amount' => ['nullable', 'numeric', 'min:0'],
            'net_amount' => ['nullable', 'numeric', 'min:0'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'accounting_memo' => ['nullable', 'string'],
            'added_by' => ['nullable', 'exists:users,id']
        ]);

        // Set default values for nullable fields
        $validatedData['tax_percentage'] = $validatedData['tax_percentage'] ?? 0;
        $validatedData['tax_amount'] = $validatedData['tax_amount'] ?? 0;
        $validatedData['discount_amount'] = $validatedData['discount_amount'] ?? 0;
        $validatedData['gross_amount'] = $validatedData['gross_amount'] ?? 0;
        $validatedData['net_amount'] = $validatedData['net_amount'] ?? 0;
        $validatedData['subtotal'] = $validatedData['subtotal'] ?? 0;

        $user = auth()->user();
        $canUseAccountingMemo = $this->canUseAccountingMemo($user);
        if (!$canUseAccountingMemo) {
            unset($validatedData['accounting_memo']);
        }

        $invoice->update($validatedData);
        return redirect()->route('accounting.invoices.show', $invoice)
                         ->with('success', 'Invoice updated successfully.');
    }

    /**
     * Remove the specified invoice from storage.
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function destroy(Invoice $invoice): RedirectResponse
    {
        $invoice->delete();
        return redirect()->route('accounting.invoices.index')
                         ->with('success', 'Invoice deleted successfully.');
    }

    /**
     * Restore the specified invoice from storage.
     * @param int $id
     * @return RedirectResponse
     */
    public function restore(int $id): RedirectResponse
    {
        $invoice = Invoice::withTrashed()->findOrFail($id);
        $invoice->restore();
        return redirect()->route('accounting.invoices.show', $invoice)
                         ->with('success', 'Invoice restored successfully.');
    }

    /**
     * Get the client for the specified invoice.
     * @param Invoice $invoice
     * @return View
     */
    public function getClient(Invoice $invoice): View
    {
        $invoice->load('client');
        return view('accounting::invoices.client', compact('invoice'));
    }

    /**
     * Get the invoice items for the specified invoice.
     * @param Invoice $invoice
     * @return View
     */
    public function getInvoiceItems(Invoice $invoice): View
    {
        try {
            $invoice->load(['invoiceItems.section', 'invoiceItems.service']);
            return view('accounting::invoices.items', compact('invoice'));
        } catch (\Exception $e) {
            \Log::error('Failed to load invoice items: ' . $e->getMessage(), [
                'invoice_id' => $invoice->id,
                'user_id' => auth()->id()
            ]);
            return back()->with('error', 'Failed to load invoice items. Please try again.');
        }
    }

    /**
     * Get the adders for the specified invoice.
     * @param Invoice $invoice
     * @return View
     */
    public function getAdders(Invoice $invoice): View
    {
        $invoice->load('adders');
        return view('accounting::invoices.adders', compact('invoice'));
    }

    /**
     * Get the payments for the specified invoice.
     * @param Invoice $invoice
     * @return View
     */
    public function getPayments(Invoice $invoice): View
    {
        $invoice->load('payments');
        return view('accounting::invoices.payments', compact('invoice'));
    }

    /**
     * Get the statement lines for the specified invoice.
     * @param Invoice $invoice
     * @return View
     */
    public function getStatementLines(Invoice $invoice): View
    {
        $invoice->load('statementLines.statement');
        return view('accounting::invoices.statement_lines', compact('invoice'));
    }

    /**
     * Update the status of the specified invoice.
     * @param Request $request
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function updateStatus(Request $request, Invoice $invoice): RedirectResponse
    {
        $validatedData = $request->validate([
            'status' => ['required', 'string', 'in:draft,issued,paid,cancelled,paid_partial,non_paid']
        ]);

        $invoice->update($validatedData);
        return redirect()->route('accounting.invoices.show', $invoice)
                         ->with('success', 'Invoice status updated successfully.');
    }

    /**
     * Mark the specified invoice as issued.
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function markAsIssued(Invoice $invoice): RedirectResponse
    {
        $invoice->update(['status' => Invoice::STATUS_ISSUED]);
        return redirect()->route('accounting.invoices.show', $invoice)
                         ->with('success', 'Invoice marked as issued.');
    }

    /**
     * Mark the specified invoice as paid.
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function markAsPaid(Invoice $invoice): RedirectResponse
    {
        $invoice->update(['status' => Invoice::STATUS_PAID]);
        return redirect()->route('accounting.invoices.show', $invoice)
                         ->with('success', 'Invoice marked as paid.');
    }

    /**
     * Mark the specified invoice as cancelled.
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function markAsCancelled(Invoice $invoice): RedirectResponse
    {
        $invoice->update(['status' => Invoice::STATUS_CANCELLED]);
        return redirect()->route('accounting.invoices.show', $invoice)
                         ->with('success', 'Invoice marked as cancelled.');
    }

    /**
     * Attach a file to the specified invoice.
     * @param Request $request
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function attachAttachment(Request $request, Invoice $invoice): RedirectResponse
    {
        $validatedData = $request->validate([
            'file' => ['required', 'file', 'max:10240'] // 10MB max
        ]);

        $file = $request->file('file');
        $path = $file->store('invoices/' . $invoice->id, 'public');

        $invoice->attachments()->create([
            'filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'path' => $path
        ]);

        return redirect()->route('accounting.invoices.show', $invoice)
                         ->with('success', 'File attached successfully.');
    }

    /**
     * Get the attachments for the specified invoice.
     * @param Invoice $invoice
     * @return View
     */
    public function getAttachments(Invoice $invoice): View
    {
        $invoice->load('attachments');
        return view('accounting::invoices.attachments', compact('invoice'));
    }

    /**
     * Fetch currencies from an external API.
     * @return \Illuminate\Http\JsonResponse
     */
    public function fetchCurrencies()
    {
        try {
            \Log::info('Fetching currencies from API...');
            $response = Http::get('https://open.er-api.com/v6/latest/USD');
            \Log::info('API Response status: ' . $response->status());

            if ($response->successful()) {
                $json = $response->json();
                \Log::info('API Response data: ' . json_encode($json));

                if (isset($json['rates'])) {
                    return response()->json([
                        'success' => true,
                        'base' => 'USD',
                        'rates' => $json['rates']
                    ]);
                }
            }

            \Log::error('Failed to fetch rates. Response: ' . $response->body());
            return response()->json([
                'error' => 'Failed to fetch rates',
                'details' => $response->body()
            ], 500);
        } catch (\Exception $e) {
            \Log::error('Exception in fetchCurrencies: ' . $e->getMessage());
            return response()->json([
                'error' => 'Server error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}