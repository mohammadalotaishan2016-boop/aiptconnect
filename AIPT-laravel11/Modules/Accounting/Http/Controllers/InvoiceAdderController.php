<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\InvoiceAdder;

class InvoiceAdderController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.invoice-adders.view', ['only' => ['index', 'show', 'getInvoice']]);
        $this->middleware('permission:accounting.invoice-adders.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.invoice-adders.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:accounting.invoice-adders.delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of all invoice adders.
     * @return View
     */
    public function index(): View
    {
        $invoiceAdders = InvoiceAdder::with(['invoice'])->paginate(10);
        return view('accounting::invoice_adders.index', compact('invoiceAdders'));
    }

    /**
     * Show the form for creating a new invoice adder for a specific invoice.
     * @param Invoice $invoice
     * @return View
     */
    public function create(Invoice $invoice): View
    {
        return view('accounting::invoice_adders.create', compact('invoice'));
    }

    /**
     * Store a newly created invoice adder for a specific invoice.
     * @param Request $request
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        $validatedData = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'string', 'in:charge,discount'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_percentage' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        // Set default values
        $validatedData['sort_order'] = $validatedData['sort_order'] ?? 0;
        $validatedData['amount'] = $validatedData['amount'] ?? 0;
        $validatedData['percentage'] = $validatedData['percentage'] ?? 0;

        $adder = $invoice->adders()->create($validatedData);

        // Recalculate invoice totals
        $this->recalculateInvoiceTotals($invoice);

        return redirect()->route('accounting.invoices.show', $invoice)
                         ->with('success', 'Invoice adder added successfully.');
    }

    /**
     * Show the specified invoice adder.
     * @param InvoiceAdder $invoiceAdder
     * @return View
     */
    public function show(InvoiceAdder $invoiceAdder): View
    {
        $invoiceAdder->load(['invoice']);
        return view('accounting::invoice_adders.show', compact('invoiceAdder'));
    }

    /**
     * Show the form for editing the specified invoice adder.
     * @param InvoiceAdder $invoiceAdder
     * @return View
     */
    public function edit(InvoiceAdder $invoiceAdder): View
    {
        return view('accounting::invoice_adders.edit', compact('invoiceAdder'));
    }

    /**
     * Update the specified invoice adder in storage.
     * @param Request $request
     * @param InvoiceAdder $invoiceAdder
     * @return RedirectResponse
     */
    public function update(Request $request, InvoiceAdder $invoiceAdder): RedirectResponse
    {
        $validatedData = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'string', 'in:charge,discount'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_percentage' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        // Set default values
        $validatedData['sort_order'] = $validatedData['sort_order'] ?? 0;
        $validatedData['amount'] = $validatedData['amount'] ?? 0;
        $validatedData['percentage'] = $validatedData['percentage'] ?? 0;

        $invoiceAdder->update($validatedData);

        // Recalculate invoice totals
        $this->recalculateInvoiceTotals($invoiceAdder->invoice);

        return redirect()->route('accounting.invoices.show', $invoiceAdder->invoice)
                         ->with('success', 'Invoice adder updated successfully.');
    }

    /**
     * Remove the specified invoice adder from storage.
     * @param InvoiceAdder $invoiceAdder
     * @return RedirectResponse
     */
    public function destroy(InvoiceAdder $invoiceAdder): RedirectResponse
    {
        $invoice = $invoiceAdder->invoice;
        $invoiceAdder->delete();

        // Recalculate invoice totals
        $this->recalculateInvoiceTotals($invoice);

        return redirect()->route('accounting.invoices.show', $invoice)
                         ->with('success', 'Invoice adder deleted successfully.');
    }

    /**
     * Get the invoice for the specified adder.
     * @param InvoiceAdder $invoiceAdder
     * @return View
     */
    public function getInvoice(InvoiceAdder $invoiceAdder): View
    {
        $invoiceAdder->load('invoice');
        return view('accounting::invoice_adders.invoice', compact('invoiceAdder'));
    }

    /**
     * Recalculate invoice totals based on items and adders.
     * @param Invoice $invoice
     * @return void
     */
    private function recalculateInvoiceTotals(Invoice $invoice): void
    {
        // Calculate subtotal from items
        $subtotal = $invoice->items->sum('line_gross');

        // Calculate total adders
        $totalAdders = 0;
        foreach ($invoice->adders as $adder) {
            if ($adder->is_percentage) {
                $adderAmount = $subtotal * ($adder->percentage / 100);
            } else {
                $adderAmount = $adder->amount;
            }
            
            if ($adder->type === InvoiceAdder::TYPE_CHARGE) {
                $totalAdders += $adderAmount;
            } else {
                $totalAdders -= $adderAmount;
            }
        }

        // Calculate tax
        $taxAmount = $subtotal * ($invoice->tax_percentage / 100);

        // Calculate gross amount
        $grossAmount = $subtotal + $taxAmount + $totalAdders;

        // Update invoice
        $invoice->update([
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'discount_amount' => $totalAdders < 0 ? abs($totalAdders) : 0,
            'gross_amount' => $grossAmount,
            'net_amount' => $grossAmount,
        ]);
    }
} 