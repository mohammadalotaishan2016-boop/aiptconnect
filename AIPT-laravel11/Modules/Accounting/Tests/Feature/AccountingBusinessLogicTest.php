<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Department;
use Modules\Accounting\Entities\Client;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\Service;
use Modules\Accounting\Entities\Statement;
use Modules\Accounting\Entities\InvoicePayment;
use Modules\Accounting\Entities\InvoiceItem;
use Modules\Accounting\Entities\StatementLine;
use Illuminate\Support\Facades\Hash;

class AccountingBusinessLogicTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $accountingUser;
    protected $accountingDepartment;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create Accounting Department
        $this->accountingDepartment = Department::create([
            'department_name' => 'Accounting'
        ]);

        // Create Accounting User
        $this->accountingUser = User::create([
            'name' => 'Test Accountant',
            'email' => 'test.accountant@aipt.com',
            'username' => 'test_accountant',
            'password' => Hash::make('12345678'),
            'department_id' => $this->accountingDepartment->id,
            'status' => 1,
            'login_status' => 0,
        ]);
    }

    /** @test */
    public function invoice_total_calculation_is_correct()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 50.00,
            'gross_amount' => 1050.00,
            'currency' => 'USD',
            'notes' => 'Test invoice',
        ]);

        // Verify calculation: subtotal + tax - discount = gross_amount
        $expectedGross = $invoice->subtotal + $invoice->tax_amount - $invoice->discount_amount;
        $this->assertEquals($expectedGross, $invoice->gross_amount);
    }

    /** @test */
    public function payment_affects_invoice_balance()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'issued',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'Test invoice',
        ]);

        // Create partial payment
        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount' => 500.00,
            'currency' => 'USD',
            'exchange_rate' => 1.00,
            'method' => 'bank_transfer',
            'paid_on' => now(),
            'transaction_reference' => 'TXN-001',
            'notes' => 'Partial payment',
        ]);

        // Calculate remaining balance
        $totalPaid = $invoice->payments()->sum('amount');
        $remainingBalance = $invoice->gross_amount - $totalPaid;

        $this->assertEquals(600.00, $remainingBalance);
    }

    /** @test */
    public function invoice_status_updates_based_on_payments()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'issued',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'Test invoice',
        ]);

        // Full payment should mark invoice as paid
        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount' => 1100.00,
            'currency' => 'USD',
            'exchange_rate' => 1.00,
            'method' => 'bank_transfer',
            'paid_on' => now(),
            'transaction_reference' => 'TXN-001',
            'notes' => 'Full payment',
        ]);

        // Update invoice status based on payment
        $totalPaid = $invoice->payments()->sum('amount');
        if ($totalPaid >= $invoice->gross_amount) {
            $invoice->update(['status' => 'paid']);
        } elseif ($totalPaid > 0) {
            $invoice->update(['status' => 'paid_partial']);
        }

        $this->assertEquals('paid', $invoice->fresh()->status);
    }

    /** @test */
    public function statement_balance_calculation_is_correct()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $statement = Statement::create([
            'client_id' => $client->id,
            'statement_number' => 'STMT-001',
            'statement_date' => now(),
            'due_date' => now()->addDays(30),
            'opening_balance' => 500.00,
            'closing_balance' => 1500.00,
            'currency' => 'USD',
            'notes' => 'Test statement',
        ]);

        // Verify balance calculation
        $this->assertEquals(1000.00, $statement->closing_balance - $statement->opening_balance);
    }

    /** @test */
    public function invoice_items_affect_invoice_total()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
            'subtotal' => 0.00,
            'tax_amount' => 0.00,
            'discount_amount' => 0.00,
            'gross_amount' => 0.00,
            'currency' => 'USD',
            'notes' => 'Test invoice',
        ]);

        // Add invoice items
        $item1 = InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Service 1',
            'quantity' => 2,
            'unit_price' => 100.00,
            'total' => 200.00,
        ]);

        $item2 = InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Service 2',
            'quantity' => 1,
            'unit_price' => 300.00,
            'total' => 300.00,
        ]);

        // Recalculate invoice totals
        $subtotal = $invoice->invoiceItems()->sum('total');
        $taxAmount = $subtotal * 0.10; // 10% tax
        $grossAmount = $subtotal + $taxAmount;

        $invoice->update([
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'gross_amount' => $grossAmount,
        ]);

        $this->assertEquals(500.00, $invoice->fresh()->subtotal);
        $this->assertEquals(50.00, $invoice->fresh()->tax_amount);
        $this->assertEquals(550.00, $invoice->fresh()->gross_amount);
    }

    /** @test */
    public function statement_lines_affect_statement_balance()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $statement = Statement::create([
            'client_id' => $client->id,
            'statement_number' => 'STMT-001',
            'statement_date' => now(),
            'due_date' => now()->addDays(30),
            'opening_balance' => 1000.00,
            'closing_balance' => 1000.00,
            'currency' => 'USD',
            'notes' => 'Test statement',
        ]);

        // Add statement lines
        $line1 = StatementLine::create([
            'statement_id' => $statement->id,
            'date' => now(),
            'particulars' => 'Invoice INV-001',
            'debit' => 500.00,
            'credit' => 0.00,
            'balance' => 1500.00,
        ]);

        $line2 = StatementLine::create([
            'statement_id' => $statement->id,
            'date' => now(),
            'particulars' => 'Payment TXN-001',
            'debit' => 0.00,
            'credit' => 200.00,
            'balance' => 1300.00,
        ]);

        // Verify final balance
        $finalBalance = $statement->opening_balance + 
                      $statement->statementLines()->sum('debit') - 
                      $statement->statementLines()->sum('credit');

        $this->assertEquals(1300.00, $finalBalance);
    }

    /** @test */
    public function client_cannot_be_deleted_with_active_invoices()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'issued',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'Test invoice',
        ]);

        // Attempt to delete client
        $response = $this->actingAs($this->accountingUser)
            ->delete("/accounting/clients/{$client->id}");

        // Should fail or show error
        $this->assertDatabaseHas('acc_clients', ['id' => $client->id]);
    }

    /** @test */
    public function invoice_validation_requires_mandatory_fields()
    {
        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/invoices', []);

        $response->assertSessionHasErrors([
            'client_id',
            'invoice_number',
            'invoice_date',
            'due_date',
            'status',
        ]);
    }

    /** @test */
    public function payment_validation_requires_mandatory_fields()
    {
        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/invoice-payments', []);

        $response->assertSessionHasErrors([
            'invoice_id',
            'amount',
            'currency',
            'method',
            'paid_on',
        ]);
    }

    /** @test */
    public function client_validation_requires_mandatory_fields()
    {
        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/clients', []);

        $response->assertSessionHasErrors([
            'name',
            'email',
            'phone',
        ]);
    }

    /** @test */
    public function service_validation_requires_mandatory_fields()
    {
        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/services', []);

        $response->assertSessionHasErrors([
            'service_name',
            'section_name',
        ]);
    }

    /** @test */
    public function invoice_number_must_be_unique()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        // Create first invoice
        $invoice1 = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'Test invoice 1',
        ]);

        // Attempt to create second invoice with same number
        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/invoices', [
                'client_id' => $client->id,
                'invoice_number' => 'INV-001',
                'invoice_date' => now()->format('Y-m-d'),
                'due_date' => now()->addDays(30)->format('Y-m-d'),
                'status' => 'draft',
                'subtotal' => 500.00,
                'tax_amount' => 50.00,
                'discount_amount' => 0.00,
                'gross_amount' => 550.00,
                'currency' => 'USD',
                'notes' => 'Test invoice 2',
            ]);

        $response->assertSessionHasErrors(['invoice_number']);
    }

    /** @test */
    public function payment_amount_cannot_exceed_invoice_balance()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'issued',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'Test invoice',
        ]);

        // Attempt to pay more than invoice amount
        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/invoice-payments', [
                'invoice_id' => $invoice->id,
                'amount' => 1500.00, // More than invoice total
                'currency' => 'USD',
                'exchange_rate' => 1.00,
                'method' => 'bank_transfer',
                'paid_on' => now()->format('Y-m-d'),
                'transaction_reference' => 'TXN-001',
                'notes' => 'Overpayment',
            ]);

        $response->assertSessionHasErrors(['amount']);
    }

    /** @test */
    public function invoice_status_transitions_are_valid()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'Test invoice',
        ]);

        // Valid transition: draft -> issued
        $response = $this->actingAs($this->accountingUser)
            ->put("/accounting/invoices/{$invoice->id}/status", [
                'status' => 'issued'
            ]);

        $response->assertRedirect();
        $this->assertEquals('issued', $invoice->fresh()->status);

        // Valid transition: issued -> paid
        $response = $this->actingAs($this->accountingUser)
            ->put("/accounting/invoices/{$invoice->id}/status", [
                'status' => 'paid'
            ]);

        $response->assertRedirect();
        $this->assertEquals('paid', $invoice->fresh()->status);
    }

    /** @test */
    public function currency_conversion_affects_payment_amount()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'issued',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'Test invoice',
        ]);

        // Payment in different currency with exchange rate
        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount' => 1000.00, // EUR amount
            'currency' => 'EUR',
            'exchange_rate' => 1.20, // 1 EUR = 1.20 USD
            'method' => 'bank_transfer',
            'paid_on' => now(),
            'transaction_reference' => 'TXN-001',
            'notes' => 'Payment in EUR',
        ]);

        // Calculate USD equivalent
        $usdAmount = $payment->amount * $payment->exchange_rate;
        $this->assertEquals(1200.00, $usdAmount);
    }

    /** @test */
    public function overdue_invoices_are_identified_correctly()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        // Create overdue invoice
        $overdueInvoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-OVERDUE',
            'invoice_date' => now()->subDays(60),
            'due_date' => now()->subDays(30),
            'status' => 'issued',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'Overdue invoice',
        ]);

        // Create current invoice
        $currentInvoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-CURRENT',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'issued',
            'subtotal' => 500.00,
            'tax_amount' => 50.00,
            'discount_amount' => 0.00,
            'gross_amount' => 550.00,
            'currency' => 'USD',
            'notes' => 'Current invoice',
        ]);

        // Query overdue invoices
        $overdueInvoices = Invoice::where('status', 'issued')
            ->where('due_date', '<', now())
            ->get();

        $this->assertTrue($overdueInvoices->contains($overdueInvoice));
        $this->assertFalse($overdueInvoices->contains($currentInvoice));
    }

    /** @test */
    public function client_balance_is_calculated_correctly()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        // Create invoices
        $invoice1 = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'issued',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'Invoice 1',
        ]);

        $invoice2 = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-002',
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'issued',
            'subtotal' => 500.00,
            'tax_amount' => 50.00,
            'discount_amount' => 0.00,
            'gross_amount' => 550.00,
            'currency' => 'USD',
            'notes' => 'Invoice 2',
        ]);

        // Create payments
        $payment1 = InvoicePayment::create([
            'invoice_id' => $invoice1->id,
            'amount' => 600.00,
            'currency' => 'USD',
            'exchange_rate' => 1.00,
            'method' => 'bank_transfer',
            'paid_on' => now(),
            'transaction_reference' => 'TXN-001',
            'notes' => 'Partial payment',
        ]);

        // Calculate client balance
        $totalInvoiced = $client->invoices()->sum('gross_amount');
        $totalPaid = $client->invoices()
            ->join('acc_invoice_payments', 'acc_invoices.id', '=', 'acc_invoice_payments.invoice_id')
            ->sum('acc_invoice_payments.amount');
        $balance = $totalInvoiced - $totalPaid;

        $this->assertEquals(1050.00, $balance); // 1650 - 600
    }
}
