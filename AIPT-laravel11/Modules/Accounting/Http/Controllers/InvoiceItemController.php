<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\InvoiceItem;
use Modules\Accounting\Entities\Section;
use Modules\Accounting\Entities\Service;

class InvoiceItemController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.invoice-items.view', ['only' => [
            'index', 'show', 'getInvoice', 'getSection', 'getService',
        ]]);
        $this->middleware('permission:accounting.invoice-items.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.invoice-items.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:accounting.invoice-items.delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of all invoice items.
     * @return View
     */
    public function index(): View
    {
        $invoiceItems = InvoiceItem::with(['invoice', 'section', 'service'])->paginate(10);
        return view('accounting::invoice_items.index', compact('invoiceItems'));
    }

    /**
     * Show the form for creating a new invoice item for a specific invoice.
     * @param Invoice $invoice
     * @return View
     */
    public function create(Invoice $invoice): View
    {
        $sections = Section::all();
        $services = Service::all();
        return view('accounting::invoice_items.create', compact('invoice', 'sections', 'services'));
    }

    /**
     * Store a newly created invoice item for a specific invoice.
     * @param Request $request
     * @param Invoice $invoice
     * @return RedirectResponse
     */
    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        $validatedData = $request->validate([
            'acc_sections_id' => ['nullable', 'exists:acc_sections,id'],
            'acc_services_id' => ['nullable', 'exists:acc_services,id'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'size:3'],
            'from_amount' => ['required', 'numeric', 'min:0'],
            'from_currency' => ['required', 'string', 'size:3'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
            'to_amount' => ['required', 'numeric', 'min:0'],
            'to_currency' => ['required', 'string', 'size:3'],
            'line_net' => ['required', 'numeric', 'min:0'],
            'tax_percentage' => ['required', 'numeric', 'min:0'],
            'tax_value' => ['required', 'numeric', 'min:0'],
            'line_gross' => ['required', 'numeric', 'min:0']]);

        $invoiceItem = $invoice->invoiceItems()->create($validatedData);
        return redirect()->route('accounting.invoice_items.show', $invoiceItem)
                         ->with('success', 'Invoice item added successfully.');
    }

    /**
     * Show the specified invoice item.
     * @param InvoiceItem $invoiceItem
     * @return View
     */
    public function show(InvoiceItem $invoiceItem): View
    {
        // Load the relationships to avoid null issues
        $invoiceItem->load(['invoice', 'section', 'service']);
        return view('accounting::invoice_items.show', compact('invoiceItem'));
    }

    /**
     * Show the form for editing the specified invoice item.
     * @param InvoiceItem $invoiceItem
     * @return View
     */
    public function edit(InvoiceItem $invoiceItem): View
    {
        $sections = Section::all();
        $services = Service::all();
        return view('accounting::invoice_items.edit', compact('invoiceItem', 'sections', 'services'));
    }

    /**
     * Update the specified invoice item in storage.
     * @param Request $request
     * @param InvoiceItem $invoiceItem
     * @return RedirectResponse
     */
    public function update(Request $request, InvoiceItem $invoiceItem): RedirectResponse
    {
        $validatedData = $request->validate([
            'acc_sections_id' => ['nullable', 'exists:acc_sections,id'],
            'acc_services_id' => ['nullable', 'exists:acc_services,id'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'size:3'],
            'from_amount' => ['required', 'numeric', 'min:0'],
            'from_currency' => ['required', 'string', 'size:3'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
            'to_amount' => ['required', 'numeric', 'min:0'],
            'to_currency' => ['required', 'string', 'size:3'],
            'line_net' => ['required', 'numeric', 'min:0'],
            'tax_percentage' => ['required', 'numeric', 'min:0'],
            'tax_value' => ['required', 'numeric', 'min:0'],
            'line_gross' => ['required', 'numeric', 'min:0']]);

        $invoiceItem->update($validatedData);
        return redirect()->route('accounting.invoice_items.show', $invoiceItem)
                         ->with('success', 'Invoice item updated successfully.');
    }

    /**
     * Remove the specified invoice item from storage.
     * @param InvoiceItem $invoiceItem
     * @return RedirectResponse
     */
    public function destroy(InvoiceItem $invoiceItem): RedirectResponse
    {
        $invoiceId = $invoiceItem->invoice_id;
        $invoiceItem->delete();
        return redirect()->route('accounting.invoices.show', $invoiceId)
                         ->with('success', 'Invoice item deleted successfully.');
    }

    /**
     * Get the associated invoice for a specific invoice item.
     * @param InvoiceItem $invoiceItem
     * @return View
     */
    public function getInvoice(InvoiceItem $invoiceItem): View
    {
        $invoice = $invoiceItem->invoice()->paginate(10);
        return view('accounting::invoice_items.invoice.show', compact('invoiceItem', 'invoice'));
    }

    /**
     * Get the associated section for a specific invoice item.
     * @param InvoiceItem $invoiceItem
     * @return View
     */
    public function getSection(InvoiceItem $invoiceItem): View
    {
        $section = $invoiceItem->section()->paginate(10);
        return view('accounting::invoice_items.section.show', compact('invoiceItem', 'section'));
    }

    /**
     * Get the associated service for a specific invoice item.
     * @param InvoiceItem $invoiceItem
     * @return View
     */
    public function getService(InvoiceItem $invoiceItem): View
    {
        $service = $invoiceItem->service()->paginate(10);
        return view('accounting::invoice_items.service.show', compact('invoiceItem', 'service'));
    }
}