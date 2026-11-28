<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Accounting\Entities\Statement;
use Modules\Accounting\Entities\StatementLine;
use Modules\Accounting\Entities\Invoice;

class StatementLineController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.statement-lines.view', ['only' => [
            'show', 'getStatement', 'getInvoice',
        ]]);
        $this->middleware('permission:accounting.statement-lines.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.statement-lines.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:accounting.statement-lines.delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of statement lines for a specific statement.
     * @param Statement $statement
     * @return View
     */
    public function index(Statement $statement): View
    {
        $statementLines = $statement->statementLines;
        return view('accounting::statements.statement_lines.index', compact('statement', 'statementLines'));
    }

    /**
     * Show the form for creating a new statement line for a specific statement.
     * @param Statement $statement
     * @return View
     */
    public function create(Statement $statement): View
    {
        $invoices = Invoice::all();
        return view('accounting::statements.statement_lines.create', compact('statement', 'invoices'));
    }

    /**
     * Store a newly created statement line for a specific statement.
     * @param Request $request
     * @param Statement $statement
     * @return RedirectResponse
     */
    public function store(Request $request, Statement $statement): RedirectResponse
    {
        $validatedData = $request->validate([
            'date' => ['required', 'date'],
            'invoice_id' => ['nullable', 'exists:acc_invoices,id'],
            'particulars' => ['required', 'string', 'max:255'],
            'line_no' => ['nullable', 'integer'],
            'filing_no' => ['nullable', 'string', 'max:255'],
            'official_fees' => ['nullable', 'numeric'],
            'attorney_fees' => ['nullable', 'numeric'],
            'discount_amount' => ['nullable', 'numeric'],
            'vat_amount' => ['nullable', 'numeric'],
            'total_fees' => ['nullable', 'numeric'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
            'debit_usd' => ['nullable', 'numeric'],
            'payment_sar' => ['nullable', 'numeric'],
            'credit_usd' => ['nullable', 'numeric'],
            'balance_sar' => ['nullable', 'numeric'],
            'balance_usd' => ['nullable', 'numeric'],
            'remarks' => ['nullable', 'string']
        ]);

        // Set default values for nullable fields
        $validatedData['official_fees'] = $validatedData['official_fees'] ?? 0;
        $validatedData['attorney_fees'] = $validatedData['attorney_fees'] ?? 0;
        $validatedData['discount_amount'] = $validatedData['discount_amount'] ?? 0;
        $validatedData['vat_amount'] = $validatedData['vat_amount'] ?? 0;
        $validatedData['total_fees'] = $validatedData['total_fees'] ?? 0;
        $validatedData['debit_usd'] = $validatedData['debit_usd'] ?? 0;
        $validatedData['payment_sar'] = $validatedData['payment_sar'] ?? 0;
        $validatedData['credit_usd'] = $validatedData['credit_usd'] ?? 0;
        $validatedData['balance_sar'] = $validatedData['balance_sar'] ?? 0;
        $validatedData['balance_usd'] = $validatedData['balance_usd'] ?? 0;

        $statementLine = $statement->statementLines()->create($validatedData);
        return redirect()->route('accounting.statement_lines.show', $statementLine)
                         ->with('success', 'Statement line added successfully.');
    }

    /**
     * Show the specified statement line.
     * @param StatementLine $statementLine
     * @return View
     */
    public function show(StatementLine $statementLine): View
    {
        return view('accounting::statement_lines.show', compact('statementLine'));
    }

    /**
     * Show the form for editing the specified statement line.
     * @param StatementLine $statementLine
     * @return View
     */
    public function edit(StatementLine $statementLine): View
    {
        $invoices = Invoice::all();
        return view('accounting::statement_lines.edit', compact('statementLine', 'invoices'));
    }

    /**
     * Update the specified statement line in storage.
     * @param Request $request
     * @param StatementLine $statementLine
     * @return RedirectResponse
     */
    public function update(Request $request, StatementLine $statementLine): RedirectResponse
    {
        $validatedData = $request->validate([
            'date' => ['required', 'date'],
            'invoice_id' => ['nullable', 'exists:acc_invoices,id'],
            'particulars' => ['required', 'string', 'max:255'],
            'line_no' => ['nullable', 'integer'],
            'filing_no' => ['nullable', 'string', 'max:255'],
            'official_fees' => ['nullable', 'numeric'],
            'attorney_fees' => ['nullable', 'numeric'],
            'discount_amount' => ['nullable', 'numeric'],
            'vat_amount' => ['nullable', 'numeric'],
            'total_fees' => ['nullable', 'numeric'],
            'exchange_rate' => ['required', 'numeric', 'min:0'],
            'debit_usd' => ['nullable', 'numeric'],
            'payment_sar' => ['nullable', 'numeric'],
            'credit_usd' => ['nullable', 'numeric'],
            'balance_sar' => ['nullable', 'numeric'],
            'balance_usd' => ['nullable', 'numeric'],
            'remarks' => ['nullable', 'string']
        ]);

        // Set default values for nullable fields
        $validatedData['official_fees'] = $validatedData['official_fees'] ?? 0;
        $validatedData['attorney_fees'] = $validatedData['attorney_fees'] ?? 0;
        $validatedData['discount_amount'] = $validatedData['discount_amount'] ?? 0;
        $validatedData['vat_amount'] = $validatedData['vat_amount'] ?? 0;
        $validatedData['total_fees'] = $validatedData['total_fees'] ?? 0;
        $validatedData['debit_usd'] = $validatedData['debit_usd'] ?? 0;
        $validatedData['payment_sar'] = $validatedData['payment_sar'] ?? 0;
        $validatedData['credit_usd'] = $validatedData['credit_usd'] ?? 0;
        $validatedData['balance_sar'] = $validatedData['balance_sar'] ?? 0;
        $validatedData['balance_usd'] = $validatedData['balance_usd'] ?? 0;

        $statementLine->update($validatedData);
        return redirect()->route('accounting.statement_lines.show', $statementLine)
                         ->with('success', 'Statement line updated successfully.');
    }

    /**
     * Remove the specified statement line from storage.
     * @param StatementLine $statementLine
     * @return RedirectResponse
     */
    public function destroy(StatementLine $statementLine): RedirectResponse
    {
        $statementId = $statementLine->statement_id;
        $statementLine->delete();
        return redirect()->route('accounting.statements.show', $statementId)
                         ->with('success', 'Statement line deleted successfully.');
    }

    /**
     * Get the associated statement for a specific statement line.
     * @param StatementLine $statementLine
     * @return View
     */
    public function getStatement(StatementLine $statementLine): View
    {
        $statement = $statementLine->statement;
        return view('accounting::statement_lines.statement.show', compact('statementLine', 'statement'));
    }

    /**
     * Get the associated invoice for a specific statement line (if any).
     * @param StatementLine $statementLine
     * @return View
     */
    public function getInvoice(StatementLine $statementLine): View
    {
        $invoice = $statementLine->invoice;
        return view('accounting::statement_lines.invoice.show', compact('statementLine', 'invoice'));
    }
}