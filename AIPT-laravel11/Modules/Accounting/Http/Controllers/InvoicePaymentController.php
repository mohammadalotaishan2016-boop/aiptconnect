<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Enum; // For enum validation
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Accounting\Entities\Bank;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\InvoicePayment;
use Modules\Accounting\Entities\StatementLine;
use Modules\Accounting\Enums\PaymentMethod;
use Modules\Accounting\Exports\InvoicePaymentsExport;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoicePaymentController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:accounting.payments.view', ['only' => ['searchClientsForBulk']]);

        $this->middleware('permission:accounting.payments.view', ['only' => ['index', 'show', 'getInvoice']]);
        $this->middleware('permission:accounting.payments.export', ['only' => ['export']]);
        $this->middleware('permission:accounting.payments.create', ['only' => [
            'createGeneral',
            'searchInvoicesForPayment',
            'storeGeneral',
            'create',
            'store',
            'createBulk',
            'storeBulk',
        ]]);
        $this->middleware('permission:accounting.payments.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:accounting.payments.delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of all invoice payments.
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $bankId = $request->input('bank_id'); // لو جاي من زرار بنك

        $query = InvoicePayment::query()
            ->with(['invoice.client'])
            ->join('acc_invoices', 'acc_invoices.id', '=', 'acc_invoice_payments.invoice_id')
            ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id');

        // فلترة حسب البنك لو محدد
        if ($bankId) {
            $query->where('acc_invoice_payments.bank_id', $bankId);
        }

        // فلترة البحث
        if ($search !== '') {
            $term = '%' . str_replace(' ', '%', $search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('acc_invoices.invoice_number', 'like', $term)
                    ->orWhere('acc_clients.name', 'like', $term)
                    ->orWhere('acc_clients.reference', 'like', $term);
            });
        }

        $payments = $query->select('acc_invoice_payments.*')
            ->orderByDesc('acc_invoice_payments.paid_on')
            ->orderByDesc('acc_invoice_payments.id')
            ->paginate(10)
            ->withQueryString();

        // لو فيه بنك محدد نجيبه علشان نعرض الاسم
        $bank = $bankId ? Bank::find($bankId) : null;

        return view('accounting::invoice_payments.index', compact('payments', 'search', 'bank'));
    }
    /**
     * Export invoice payments to Excel (optional search filter).
     * @param Request $request
     * @return BinaryFileResponse
     */
    public function export(Request $request): BinaryFileResponse
    {
        $search = trim((string) $request->input('search', ''));

        $query = InvoicePayment::query()
            ->with(['invoice.client'])
            ->join('acc_invoices', 'acc_invoices.id', '=', 'acc_invoice_payments.invoice_id')
            ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id');

        if ($search !== '') {
            $term = '%' . str_replace(' ', '%', $search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('acc_invoices.invoice_number', 'like', $term)
                    ->orWhere('acc_clients.name', 'like', $term)
                    ->orWhere('acc_clients.reference', 'like', $term);
            });
        }

        $payments = $query->select('acc_invoice_payments.*')
            ->orderByDesc('acc_invoice_payments.paid_on')
            ->get();

        return Excel::download(
            new InvoicePaymentsExport($payments),
            'invoice_payments_' . now()->format('Y-m-d_His') . '.xlsx'
        );
    }

    /**
     * Show the form for creating a new payment (general).
     * @return View
     */
    public function createGeneral(): View
    {
        $paymentMethods = PaymentMethod::values();
        $banks = Bank::query()
            ->with('country')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $selectedInvoiceData = null;
        if (old('invoice_id')) {
            $selectedInvoiceData = $this->invoiceToSelect2Data(
                Invoice::query()
                    ->with('client:id,name')
                    ->withSum('payments', 'amount')
                    ->find(old('invoice_id'))
            );
        }

        return view('accounting::invoice_payments.create', [
            'paymentMethods' => $paymentMethods,
            'banks' => $banks,
            'selectedInvoiceData' => $selectedInvoiceData,
            'invoiceSearchUrl' => route('accounting.invoice_payments.search_invoices'),
        ]);
    }

    /**
     * Select2 AJAX source: invoices matching query (limited), with balance from payments sum.
     */
    public function searchInvoicesForPayment(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (Str::length($q) < 2) {
            return response()->json(['results' => []]);
        }

        $like = '%' . addcslashes($q, '%_\\') . '%';

        $invoices = Invoice::query()
            ->select('acc_invoices.*')
            ->join('acc_clients', 'acc_clients.id', '=', 'acc_invoices.client_id')
            ->where('acc_invoices.status', '!=', Invoice::STATUS_CANCELLED)
            ->with('client:id,name')
            ->withSum('payments', 'amount')
            ->where(function ($query) use ($like) {
                $query->where('acc_invoices.invoice_number', 'like', $like)
                    ->orWhere('acc_invoices.aipt_ref', 'like', $like)
                    ->orWhere('acc_invoices.client_ref', 'like', $like)
                    ->orWhere('acc_clients.name', 'like', $like)
                    ->orWhere('acc_clients.reference', 'like', $like);
            })
            ->orderByDesc('acc_invoices.invoice_date')
            ->orderByDesc('acc_invoices.id')
            ->limit(40)
            ->get();

        $results = $invoices
            ->map(fn(Invoice $invoice) => $this->invoiceToSelect2Data($invoice))
            ->filter()
            ->values();

        return response()->json(['results' => $results]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function invoiceToSelect2Data(?Invoice $invoice): ?array
    {
        if (! $invoice) {
            return null;
        }

        $attrs = $invoice->getAttributes();
        $paid = array_key_exists('payments_sum', $attrs) && $attrs['payments_sum'] !== null
            ? (float) $attrs['payments_sum']
            : (float) $invoice->payments()->sum('amount');
        $balance = round((float) $invoice->gross_amount - $paid, 2);
        $clientName = optional($invoice->client)->name ?? '—';
        $currency = $invoice->currency;
        $invDate = $invoice->invoice_date?->format('Y-m-d') ?? '';

        return [
            'id' => $invoice->id,
            'text' => sprintf(
                '#%s — %s (%s %s due)',
                $invoice->invoice_number,
                $clientName,
                number_format($balance, 2),
                $currency
            ),
            'currency' => $currency,
            'balance' => $balance,
            'gross_amount' => (float) $invoice->gross_amount,
            'client_name' => $clientName,
            'invoice_date' => $invDate,
        ];
    }

    /**
     * Store a newly created payment (general).
     * @param Request $request
     * @return RedirectResponse
     */
    public function storeGeneral(Request $request): RedirectResponse
    {
        $validatedData = $request->validate([
            'invoice_id' => ['required', 'exists:acc_invoices,id'],
            'method' => ['required', 'string', 'in:' . implode(',', PaymentMethod::values())],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
            'paid_on' => ['required', 'date'],
            'transaction_ref' => ['nullable', 'string', 'max:255'],
            'bank_id' => ['nullable', 'exists:acc_banks,id']
        ]);

        $invoice = Invoice::findOrFail($validatedData['invoice_id']);
        $payment = $invoice->payments()->create($validatedData);
        $this->syncStatementLineCreditFromPayment($payment);

        return redirect()->route('accounting.invoice_payments.show', $payment)
            ->with('success', 'Payment recorded successfully.');
    }

    /**
     * Show the form for creating a new payment for a specific invoice.
     * @param Invoice $invoice
     * @return View
     */
    public function create(Invoice $invoice): View
    {
        $paymentMethods = PaymentMethod::values();
        $banks = \Modules\Accounting\Entities\Bank::where('is_active', true)
            ->orderBy('name')
            ->get();
        return view('accounting::invoices.payments.create', compact('invoice', 'paymentMethods', 'banks'));
    }

    /**
     * Store a newly created payment for a specific invoice.
     * @param Request $request
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        $validatedData = $request->validate([
            'method' => ['required', 'string', 'in:' . implode(',', PaymentMethod::values())],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
            'paid_on' => ['required', 'date'],
            'transaction_ref' => ['nullable', 'string', 'max:255'],
            'bank_id' => ['nullable', 'exists:acc_banks,id']
        ]);
        $payment = $invoice->payments()->create($validatedData);
        $this->syncStatementLineCreditFromPayment($payment);
        return redirect()->route('accounting.invoice_payments.show', $payment)
            ->with('success', 'Payment recorded successfully.');
    }

    /**
     * Show the specified invoice payment.
     * @param InvoicePayment $invoicePayment
     * @return View
     */
    public function show(InvoicePayment $invoicePayment): View
    {
        return view('accounting::invoice_payments.show', compact('invoicePayment'));
    }

    /**
     * Show the form for editing the specified invoice payment.
     * @param InvoicePayment $invoicePayment
     * @return View
     */
    public function edit(InvoicePayment $invoicePayment): View
    {
        $paymentMethods = PaymentMethod::values();
        $banks = \Modules\Accounting\Entities\Bank::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('accounting::invoice_payments.edit', compact('invoicePayment', 'paymentMethods', 'banks'));
    }

    /**
     * Update the specified invoice payment in storage.
     * @param Request $request
     * @param InvoicePayment $invoicePayment
     * @return RedirectResponse
     */
    public function update(Request $request, InvoicePayment $invoicePayment): RedirectResponse
    {
        $validatedData = $request->validate([
            'method' => ['required', 'string', 'in:' . implode(',', PaymentMethod::values())],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
            'paid_on' => ['required', 'date'],
            'transaction_ref' => ['nullable', 'string', 'max:255'],
            'bank_id' => ['nullable', 'exists:acc_banks,id']
        ]);

        $invoicePayment->update($validatedData);
        return redirect()->route('accounting.invoice_payments.show', $invoicePayment)
            ->with('success', 'Payment updated successfully.');
    }

    /**
     * Remove the specified invoice payment from storage.
     * @param InvoicePayment $invoicePayment
     * @return RedirectResponse
     */
    public function destroy(InvoicePayment $invoicePayment): RedirectResponse
    {
        $invoiceId = $invoicePayment->invoice_id;
        $invoicePayment->delete();
        return redirect()->route('accounting.invoices.show', $invoiceId)
            ->with('success', 'Payment deleted successfully.');
    }

    /**
     * Get the associated invoice for a specific payment.
     * @param InvoicePayment $invoicePayment
     * @return View
     */
    public function getInvoice(InvoicePayment $invoicePayment): View
    {
        $invoice = $invoicePayment->invoice;
        return view('accounting::invoice_payments.invoice.show', compact('invoicePayment', 'invoice'));
    }

    /**
     * Show the form for creating bulk payments for multiple invoices.
     * @return View
     */
  public function createBulk(Request $request): View
{
    $paymentMethods = PaymentMethod::values();

    $banks = Bank::where('is_active', true)
        ->orderBy('name')
        ->with('country')
        ->get();

    // Clients with invoices (not cancelled)
    $clientsWithInvoices = \Modules\Accounting\Entities\Client::whereHas('invoices', function ($query) {
        $query->where('status', '!=', 'cancelled');
    })->get();

    $selectedClientId = $request->input('client_id');

    // Base invoices query
    $invoicesQuery = Invoice::with(['client', 'payments', 'statementLines'])
        ->where('status', '!=', 'cancelled');

    // Filter by client if selected
    if ($selectedClientId) {
        $invoicesQuery->where('client_id', $selectedClientId);
    }

    // Only invoices that still have outstanding balance (NOT fully paid)
    $invoicesQuery->whereHas('statementLines', function ($q) {
        $q->whereRaw('id = (
            SELECT MAX(sub.id)
            FROM acc_statement_lines AS sub
            WHERE sub.invoice_id = acc_statement_lines.invoice_id
        )')
        ->where(function ($q2) {
            $q2->where('balance_usd', '!=', 0)
               ->orWhere('balance_sar', '!=', 0); // 👈 أي رصيد بأي عملة
        });
    });

    $invoices = $invoicesQuery->get()
        ->filter(function ($invoice) {
            // Final safety check: invoice still has balance
            return $invoice->balance > 0;
        });

    // Group by client
    $invoicesByClient = $invoices
        ->whereIn('status', ['issued', 'paid_partial', 'non_paid'])
        ->groupBy('client_id');

    // Load clients
    $clients = \Modules\Accounting\Entities\Client::whereIn('id', $invoicesByClient->keys())
        ->with(['invoices' => function ($query) {
            $query->where('status', '!=', 'cancelled');
        }])
        ->get()
        ->keyBy('id');

    // Totals per client
    $clientTotals = [];
    foreach ($invoicesByClient as $clientId => $clientInvoices) {
        $clientTotals[$clientId] = [
            'total_outstanding' => $clientInvoices->sum('balance'),
            'invoice_count' => $clientInvoices->count(),
            'oldest_invoice' => $clientInvoices->min('invoice_date'),
            'newest_invoice' => $clientInvoices->max('invoice_date'),
        ];
    }

    // Debug log
    \Log::info('Bulk Payment Debug', [
        'total_invoices' => Invoice::count(),
        'filtered_invoices' => $invoices->count(),
        'clients_count' => $invoicesByClient->count(),
        'payment_methods' => $paymentMethods,
        'selected_client_id' => $selectedClientId
    ]);

    return view('accounting::invoice_payments.create_bulk', compact(
        'paymentMethods',
        'banks',
        'invoices',
        'invoicesByClient',
        'clients',
        'clientTotals',
        'clientsWithInvoices',
        'selectedClientId'
    ));
}

    /**
     * Store bulk payments for multiple invoices.
     * @param Request $request
     * @return RedirectResponse
     */
    // public function storeBulk(Request $request): RedirectResponse
    // {
    //     // First, validate the basic payment information
    //     $basicValidation = $request->validate([
    //         'payment_method' => ['required', 'string', 'in:' . implode(',', PaymentMethod::values())],
    //         'currency' => ['required', 'string', 'size:3'],
    //         'exchange_rate' => ['required', 'numeric', 'min:0'],
    //         'paid_on' => ['required', 'date'],
    //         'transaction_ref' => ['nullable', 'string', 'max:255'],
    //         'total_received' => ['required', 'numeric', 'min:0'],
    //     ]);

    //     // Get the invoices data
    //     $invoicesData = $request->input('invoices', []);

    //     // Check if any invoices are selected
    //     if (empty($invoicesData)) {
    //         return back()->withInput()->withErrors(['error' => 'Please select at least one invoice for payment.']);
    //     }

    //     // Validate invoices data - only validate selected invoices
    //     $validatedData = $basicValidation;
    //     $validatedData['invoices'] = [];

    //     foreach ($invoicesData as $index => $invoiceData) {
    //         // Only validate if the invoice is actually selected and has data
    //         if (!empty($invoiceData['invoice_id']) && isset($invoiceData['amount'])) {
    //             $validatedData['invoices'][] = [
    //                 'invoice_id' => $invoiceData['invoice_id'],
    //                 'amount' => (float) $invoiceData['amount'],
    //                 'notes' => $invoiceData['notes'] ?? null
    //             ];
    //         }
    //     }

    //     try {
    //         \DB::beginTransaction();

    //         $totalReceived = $validatedData['total_received'];
    //         $totalDistributed = 0;
    //         $processedInvoices = [];
    //         $clientIds = [];

    //         foreach ($validatedData['invoices'] as $invoiceData) {
    //             $invoice = Invoice::findOrFail($invoiceData['invoice_id']);
    //             $amount = $invoiceData['amount'];

    //             // Skip invoices with zero or negative amounts
    //             if ($amount <= 0) {
    //                 continue;
    //             }

    //             // Check if payment amount doesn't exceed invoice balance
    //             if ($amount > $invoice->balance) {
    //                 return back()->withInput()->withErrors([
    //                     'error' => "Payment amount for invoice {$invoice->invoice_number} exceeds the remaining balance."
    //                 ]);
    //             }

    //             // Create payment
    //             $payment = $invoice->payments()->create([
    //                 'method' => $validatedData['payment_method'],
    //                 'amount' => $amount,
    //                 'currency' => $validatedData['currency'],
    //                 'exchange_rate' => $validatedData['exchange_rate'],
    //                 'paid_on' => $validatedData['paid_on'],
    //                 'transaction_ref' => $validatedData['transaction_ref'],
    //                 'notes' => $invoiceData['notes'] ?? null
    //             ]);

    //             $totalDistributed += $amount;
    //             $processedInvoices[] = $invoice->invoice_number;
    //             $clientIds[] = $invoice->client_id;
    //         }

    //         // Calculate remaining balance
    //         $remainingBalance = $totalReceived - $totalDistributed;

    //         // If there's remaining balance, create a client credit record
    //         if ($remainingBalance > 0 && !empty($clientIds)) {
    //             $uniqueClientIds = array_unique($clientIds);

    //             // Commented out for now to avoid potential issues
    //             // foreach ($uniqueClientIds as $clientId) {
    //             //     // Create a client credit record for the remaining balance
    //             //     // This can be used for future invoices or refunds
    //             //     \Modules\Accounting\Entities\ClientCredit::create([
    //             //         'client_id' => $clientId,
    //             //         'amount' => $remainingBalance,
    //             //         'currency' => $validatedData['currency'],
    //             //         'exchange_rate' => $validatedData['exchange_rate'],
    //             //         'credit_date' => $validatedData['paid_on'],
    //             //         'description' => 'Remaining balance from bulk payment',
    //             //         'reference' => $validatedData['transaction_ref'] ?? 'Bulk Payment Remaining',
    //             //         'status' => 'active'
    //             //     ]);
    //             // }
    //         }

    //         \DB::commit();

    //         $message = "Bulk payment processed successfully. ";
    //         $message .= "Total received: {$validatedData['currency']} " . number_format($totalReceived, 2) . ". ";
    //         $message .= "Distributed: " . number_format($totalDistributed, 2) . ". ";
    //         if ($remainingBalance > 0) {
    //             $message .= "Remaining balance: " . number_format($remainingBalance, 2) . " added to client account.";
    //         }

    //         return redirect()->route('accounting.invoice_payments.index')
    //             ->with('success', $message);
    //     } catch (\Exception $e) {
    //         \DB::rollBack();
    //         return back()->withInput()->withErrors(['error' => 'Failed to process bulk payment: ' . $e->getMessage()]);
    //     }
    // }.

    public function storeBulk(Request $request): RedirectResponse
    {
        $basicValidation = $request->validate([
            'payment_method'  => ['required', 'string', 'in:' . implode(',', PaymentMethod::values())],
            'currency'        => ['required', 'string', 'size:3'],
            'exchange_rate'   => ['required', 'numeric', 'min:0'],
            'paid_on'         => ['required', 'date'],
            'transaction_ref' => ['nullable', 'string', 'max:255'],
            'total_received'  => ['required', 'numeric', 'min:0'],
            'client_id'       => ['required', 'integer', 'exists:acc_clients,id'],
            'bank_id'         => ['nullable', 'integer', 'exists:acc_banks,id'],
        ]);

        $invoicesData = $request->input('invoices', []);

        $validatedData             = $basicValidation;
        $validatedData['invoices'] = [];

        foreach ($invoicesData as $invoiceData) {
            if (!empty($invoiceData['invoice_id']) && isset($invoiceData['amount'])) {
                $validatedData['invoices'][] = [
                    'invoice_id' => $invoiceData['invoice_id'],
                    'amount'     => (float) $invoiceData['amount'],
                    'notes'      => $invoiceData['notes'] ?? null,
                ];
            }
        }

        try {
            \DB::beginTransaction();

            $totalReceived     = (float) $validatedData['total_received'];
            $totalDistributed  = 0;
            $processedInvoices = [];

            // CASE A: No invoices selected → create credit invoice
            if (empty($validatedData['invoices'])) {

                $creditInvoice = Invoice::create([
                    'client_id'       => $validatedData['client_id'],
                    'invoice_number'  => 'CREDIT-' . strtoupper(uniqid()),
                    'invoice_date'    => $validatedData['paid_on'],
                    'status'          => 'paid',
                    'gross_amount'    => $totalReceived,
                    'discount_amount' => 0,
                    'notes'           => 'Account credit added - ' . ($validatedData['transaction_ref'] ?? ''),
                    'added_by'        => auth()->id(),
                ]);

                $creditInvoice->payments()->create([
                    'method'          => $validatedData['payment_method'],
                    'amount'          => $totalReceived,
                    'currency'        => $validatedData['currency'],
                    'exchange_rate'   => $validatedData['exchange_rate'],
                    'paid_on'         => $validatedData['paid_on'],
                    'transaction_ref' => $validatedData['transaction_ref'],
                    'bank_id'         => $validatedData['bank_id'] ?? null,
                    'notes'           => 'Account credit added',
                ]);

                \DB::commit();

                return redirect()->route('accounting.invoice_payments.index')
                    ->with('success', "Credit of {$validatedData['currency']} "
                        . number_format($totalReceived, 2)
                        . " added to account successfully (Invoice: {$creditInvoice->invoice_number}).");
            }

            // CASE B: Invoices selected → distribute normally
            foreach ($validatedData['invoices'] as $invoiceData) {
                $invoice = Invoice::findOrFail($invoiceData['invoice_id']);
                $amount  = $invoiceData['amount'];

                if ($amount <= 0) {
                    continue;
                }

                if ($amount > $invoice->balance) {
                    \DB::rollBack();
                    return back()->withInput()->withErrors([
                        'error' => "Payment amount for invoice {$invoice->invoice_number} exceeds the remaining balance.",
                    ]);
                }

                $payment = $invoice->payments()->create([
                    'method'          => $validatedData['payment_method'],
                    'amount'          => $amount,
                    'currency'        => $validatedData['currency'],
                    'exchange_rate'   => $validatedData['exchange_rate'],
                    'paid_on'         => $validatedData['paid_on'],
                    'transaction_ref' => $validatedData['transaction_ref'],
                    'bank_id'         => $validatedData['bank_id'] ?? null,
                    'notes'           => $invoiceData['notes'] ?? null,
                ]);
                $this->syncStatementLineCreditFromPayment($payment);

                $totalDistributed    += $amount;
                $processedInvoices[] = $invoice->invoice_number;
            }

            // Remaining balance → create credit invoice
            $remainingBalance = $totalReceived - $totalDistributed;

            if ($remainingBalance > 0) {
                $clientId = $validatedData['client_id']
                    ?? Invoice::find($validatedData['invoices'][0]['invoice_id'])?->client_id;

                if ($clientId) {
                    $creditInvoice = Invoice::create([
                        'client_id'       => $clientId,
                        'invoice_number'  => 'CREDIT-' . strtoupper(uniqid()),
                        'invoice_date'    => $validatedData['paid_on'],
                        'status'          => 'paid',
                        'gross_amount'    => $remainingBalance,
                        'discount_amount' => 0,
                        'notes'           => 'Remaining balance from bulk payment',
                        'added_by'        => auth()->id(),
                    ]);

                    $creditInvoice->payments()->create([
                        'method'          => $validatedData['payment_method'],
                        'amount'          => $remainingBalance,
                        'currency'        => $validatedData['currency'],
                        'exchange_rate'   => $validatedData['exchange_rate'],
                        'paid_on'         => $validatedData['paid_on'],
                        'transaction_ref' => $validatedData['transaction_ref'],
                        'bank_id'         => $validatedData['bank_id'] ?? null,
                        'notes'           => 'Remaining balance from bulk payment',
                    ]);
                }
            }

            \DB::commit();

            $message  = "Bulk payment processed successfully. ";
            $message .= "Total received: {$validatedData['currency']} " . number_format($totalReceived, 2) . ". ";
            $message .= "Distributed: " . number_format($totalDistributed, 2) . ". ";

            if ($remainingBalance > 0) {
                $message .= "Remaining balance: " . number_format($remainingBalance, 2) . " added as account credit.";
            }

            return redirect()->route('accounting.invoice_payments.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            \DB::rollBack();
            return back()->withInput()->withErrors([
                'error' => 'Failed to process bulk payment: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * If a payment is added to an invoice, apply it to the latest related statement line:
     * - Credit SAR increases (stored in payment_sar)
     * - Credit USD increases (stored in credit_usd)
     * - Balance becomes Debit - Credit (both SAR & USD)
     */
    private function syncStatementLineCreditFromPayment(InvoicePayment $payment): void
    {
        $invoiceId = (int) ($payment->invoice_id ?? 0);
        if ($invoiceId <= 0) {
            return;
        }

        $line = StatementLine::query()
            ->where('invoice_id', $invoiceId)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->first();

        if (! $line) {
            return;
        }

        $amount = (float) ($payment->amount ?? 0);
        if ($amount <= 0) {
            return;
        }

        $currency = strtoupper((string) ($payment->currency ?? ''));
        $rate = (float) ($payment->exchange_rate ?? 0);
        if ($rate <= 0) {
            $rate = (float) ($line->exchange_rate ?? 0);
        }
        if ($rate <= 0) {
            $rate = 1.0;
        }

        $creditSarAdd = $currency === 'SAR' ? $amount : $amount * $rate;
        $creditUsdAdd = $currency === 'USD' ? $amount : ($amount / $rate);

        $line->payment_sar = round(((float) ($line->payment_sar ?? 0)) + $creditSarAdd, 2);
        $line->credit_usd = round(((float) ($line->credit_usd ?? 0)) + $creditUsdAdd, 2);

        $debitSar = (float) ($line->total_fees ?? 0);
        $line->balance_sar = round($debitSar - (float) $line->payment_sar, 2);

        $debitUsd = (float) ($line->debit_usd ?? 0);
        $line->balance_usd = round($debitUsd - (float) $line->credit_usd, 2);

        $line->save();
    }
}
