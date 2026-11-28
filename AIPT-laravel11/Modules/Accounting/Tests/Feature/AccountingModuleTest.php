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
use Illuminate\Support\Facades\Hash;

class AccountingModuleTest extends TestCase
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
    public function accounting_user_can_login_and_access_accounting_module()
    {
        $response = $this->post('/login-action', [
            'username' => 'test_accountant',
            'password' => '12345678'
        ]);

        $response->assertRedirect('/accounting');
        $this->assertAuthenticated();
    }

    /** @test */
    public function non_accounting_user_cannot_access_accounting_module()
    {
        // Create non-accounting user
        $otherDepartment = Department::create(['department_name' => 'Other']);
        $otherUser = User::create([
            'name' => 'Other User',
            'email' => 'other@aipt.com',
            'username' => 'other_user',
            'password' => Hash::make('password'),
            'department_id' => $otherDepartment->id,
            'status' => 1,
            'login_status' => 0,
        ]);

        $response = $this->actingAs($otherUser)->get('/accounting');
        $response->assertStatus(403); // or redirect to unauthorized page
    }

    /** @test */
    public function accounting_dashboard_is_accessible()
    {
        $response = $this->actingAs($this->accountingUser)->get('/accounting');
        $response->assertStatus(200);
        $response->assertSee('Accounting Dashboard');
    }

    /** @test */
    public function can_create_client()
    {
        $clientData = [
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ];

        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/clients', $clientData);

        $response->assertRedirect('/accounting/clients');
        $this->assertDatabaseHas('acc_clients', [
            'name' => 'Test Client',
            'email' => 'client@test.com'
        ]);
    }

    /** @test */
    public function can_view_client_list()
    {
        // Create test client
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/clients');

        $response->assertStatus(200);
        $response->assertSee('Test Client');
    }

    /** @test */
    public function can_view_client_details()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->get("/accounting/clients/{$client->id}");

        $response->assertStatus(200);
        $response->assertSee('Test Client');
    }

    /** @test */
    public function can_create_service()
    {
        $serviceData = [
            'service_name' => 'Test Service',
            'section_name' => 'Test Section',
            'description' => 'Test service description',
            'acc_sections_id' => 1,
        ];

        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/services', $serviceData);

        $response->assertRedirect('/accounting/services');
        $this->assertDatabaseHas('acc_services', [
            'service_name' => 'Test Service',
            'section_name' => 'Test Section'
        ]);
    }

    /** @test */
    public function can_view_service_list()
    {
        $service = Service::create([
            'service_name' => 'Test Service',
            'section_name' => 'Test Section',
            'description' => 'Test description',
            'acc_sections_id' => 1,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/services');

        $response->assertStatus(200);
        $response->assertSee('Test Service');
    }

    /** @test */
    public function can_create_invoice()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $invoiceData = [
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(30)->format('Y-m-d'),
            'status' => 'draft',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'Test invoice',
        ];

        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/invoices', $invoiceData);

        $response->assertRedirect('/accounting/invoices');
        $this->assertDatabaseHas('acc_invoices', [
            'invoice_number' => 'INV-001',
            'client_id' => $client->id
        ]);
    }

    /** @test */
    public function can_view_invoice_list()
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

        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/invoices');

        $response->assertStatus(200);
        $response->assertSee('INV-001');
    }

    /** @test */
    public function can_view_invoice_details()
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

        $response = $this->actingAs($this->accountingUser)
            ->get("/accounting/invoices/{$invoice->id}");

        $response->assertStatus(200);
        $response->assertSee('INV-001');
    }

    /** @test */
    public function can_create_payment()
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

        $paymentData = [
            'invoice_id' => $invoice->id,
            'amount' => 500.00,
            'currency' => 'USD',
            'exchange_rate' => 1.00,
            'method' => 'bank_transfer',
            'paid_on' => now()->format('Y-m-d'),
            'transaction_reference' => 'TXN-001',
            'notes' => 'Test payment',
        ];

        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/invoice-payments', $paymentData);

        $response->assertRedirect('/accounting/invoice-payments');
        $this->assertDatabaseHas('acc_invoice_payments', [
            'invoice_id' => $invoice->id,
            'amount' => 500.00,
            'transaction_reference' => 'TXN-001'
        ]);
    }

    /** @test */
    public function can_view_payment_list()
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

        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount' => 500.00,
            'currency' => 'USD',
            'exchange_rate' => 1.00,
            'method' => 'bank_transfer',
            'paid_on' => now(),
            'transaction_reference' => 'TXN-001',
            'notes' => 'Test payment',
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/invoice-payments');

        $response->assertStatus(200);
        $response->assertSee('TXN-001');
    }

    /** @test */
    public function can_create_statement()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $statementData = [
            'client_id' => $client->id,
            'statement_number' => 'STMT-001',
            'statement_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(30)->format('Y-m-d'),
            'opening_balance' => 0.00,
            'closing_balance' => 1000.00,
            'currency' => 'USD',
            'notes' => 'Test statement',
        ];

        $response = $this->actingAs($this->accountingUser)
            ->post('/accounting/statements', $statementData);

        $response->assertRedirect('/accounting/statements');
        $this->assertDatabaseHas('acc_statements', [
            'statement_number' => 'STMT-001',
            'client_id' => $client->id
        ]);
    }

    /** @test */
    public function can_view_statement_list()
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
            'opening_balance' => 0.00,
            'closing_balance' => 1000.00,
            'currency' => 'USD',
            'notes' => 'Test statement',
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/statements');

        $response->assertStatus(200);
        $response->assertSee('STMT-001');
    }

    /** @test */
    public function can_access_reports()
    {
        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/reports');

        $response->assertStatus(200);
    }

    /** @test */
    public function can_access_invoice_reports()
    {
        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/reports/invoices');

        $response->assertStatus(200);
    }

    /** @test */
    public function can_access_financial_reports()
    {
        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/reports/financial');

        $response->assertStatus(200);
    }

    /** @test */
    public function can_access_client_reports()
    {
        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/reports/clients');

        $response->assertStatus(200);
    }

    /** @test */
    public function can_access_payment_reports()
    {
        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/reports/payments');

        $response->assertStatus(200);
    }

    /** @test */
    public function can_access_analytics_dashboard()
    {
        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/analytics/dashboard');

        $response->assertStatus(200);
    }

    /** @test */
    public function can_access_settings()
    {
        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/settings');

        $response->assertStatus(200);
    }

    /** @test */
    public function can_access_user_management()
    {
        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/users');

        $response->assertStatus(200);
    }

    /** @test */
    public function can_access_audit_log()
    {
        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/audit');

        $response->assertStatus(200);
    }

    /** @test */
    public function can_upload_attachments()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->get("/accounting/clients/{$client->id}/attachments/create");

        $response->assertStatus(200);
    }

    /** @test */
    public function can_view_all_attachments()
    {
        $response = $this->actingAs($this->accountingUser)
            ->get('/accounting/attachments');

        $response->assertStatus(200);
    }

    /** @test */
    public function invoice_status_can_be_updated()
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

        $response = $this->actingAs($this->accountingUser)
            ->put("/accounting/invoices/{$invoice->id}/status", [
                'status' => 'issued'
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('acc_invoices', [
            'id' => $invoice->id,
            'status' => 'issued'
        ]);
    }

    /** @test */
    public function can_mark_invoice_as_paid()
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

        $response = $this->actingAs($this->accountingUser)
            ->post("/accounting/invoices/{$invoice->id}/mark-paid");

        $response->assertRedirect();
        $this->assertDatabaseHas('acc_invoices', [
            'id' => $invoice->id,
            'status' => 'paid'
        ]);
    }

    /** @test */
    public function can_mark_invoice_as_cancelled()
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

        $response = $this->actingAs($this->accountingUser)
            ->post("/accounting/invoices/{$invoice->id}/mark-cancelled");

        $response->assertRedirect();
        $this->assertDatabaseHas('acc_invoices', [
            'id' => $invoice->id,
            'status' => 'cancelled'
        ]);
    }

    /** @test */
    public function can_restore_deleted_invoice()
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

        $invoice->delete();

        $response = $this->actingAs($this->accountingUser)
            ->post("/accounting/invoices/{$invoice->id}/restore");

        $response->assertRedirect();
        $this->assertDatabaseHas('acc_invoices', [
            'id' => $invoice->id,
            'deleted_at' => null
        ]);
    }

    /** @test */
    public function can_restore_deleted_client()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $client->delete();

        $response = $this->actingAs($this->accountingUser)
            ->post("/accounting/clients/{$client->id}/restore");

        $response->assertRedirect();
        $this->assertDatabaseHas('acc_clients', [
            'id' => $client->id,
            'deleted_at' => null
        ]);
    }
}
