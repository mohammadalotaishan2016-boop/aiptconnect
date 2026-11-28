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

class AccountingApiTest extends TestCase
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
    public function can_get_clients_api()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->getJson('/api/accounting/clients');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'email',
                        'phone',
                        'address',
                        'country_id',
                        'created_at',
                        'updated_at'
                    ]
                ]
            ]);
    }

    /** @test */
    public function can_get_single_client_api()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->getJson("/api/accounting/clients/{$client->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $client->id,
                    'name' => 'Test Client',
                    'email' => 'client@test.com'
                ]
            ]);
    }

    /** @test */
    public function can_create_client_api()
    {
        $clientData = [
            'name' => 'API Test Client',
            'email' => 'api.client@test.com',
            'phone' => '1234567890',
            'address' => '123 API Street',
            'country_id' => 1,
        ];

        $response = $this->actingAs($this->accountingUser)
            ->postJson('/api/accounting/clients', $clientData);

        $response->assertStatus(201)
            ->assertJson([
                'data' => [
                    'name' => 'API Test Client',
                    'email' => 'api.client@test.com'
                ]
            ]);

        $this->assertDatabaseHas('acc_clients', [
            'name' => 'API Test Client',
            'email' => 'api.client@test.com'
        ]);
    }

    /** @test */
    public function can_update_client_api()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $updateData = [
            'name' => 'Updated Client',
            'email' => 'updated@test.com',
            'phone' => '9876543210',
        ];

        $response = $this->actingAs($this->accountingUser)
            ->putJson("/api/accounting/clients/{$client->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $client->id,
                    'name' => 'Updated Client',
                    'email' => 'updated@test.com'
                ]
            ]);

        $this->assertDatabaseHas('acc_clients', [
            'id' => $client->id,
            'name' => 'Updated Client',
            'email' => 'updated@test.com'
        ]);
    }

    /** @test */
    public function can_delete_client_api()
    {
        $client = Client::create([
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => '1234567890',
            'address' => '123 Test Street',
            'country_id' => 1,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->deleteJson("/api/accounting/clients/{$client->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('acc_clients', ['id' => $client->id]);
    }

    /** @test */
    public function can_get_invoices_api()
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
            ->getJson('/api/accounting/invoices');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'invoice_number',
                        'client_id',
                        'invoice_date',
                        'due_date',
                        'status',
                        'subtotal',
                        'tax_amount',
                        'discount_amount',
                        'gross_amount',
                        'currency',
                        'notes',
                        'created_at',
                        'updated_at'
                    ]
                ]
            ]);
    }

    /** @test */
    public function can_get_single_invoice_api()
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
            ->getJson("/api/accounting/invoices/{$invoice->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $invoice->id,
                    'invoice_number' => 'INV-001',
                    'client_id' => $client->id
                ]
            ]);
    }

    /** @test */
    public function can_create_invoice_api()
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
            'invoice_number' => 'INV-API-001',
            'invoice_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(30)->format('Y-m-d'),
            'status' => 'draft',
            'subtotal' => 1000.00,
            'tax_amount' => 100.00,
            'discount_amount' => 0.00,
            'gross_amount' => 1100.00,
            'currency' => 'USD',
            'notes' => 'API Test invoice',
        ];

        $response = $this->actingAs($this->accountingUser)
            ->postJson('/api/accounting/invoices', $invoiceData);

        $response->assertStatus(201)
            ->assertJson([
                'data' => [
                    'invoice_number' => 'INV-API-001',
                    'client_id' => $client->id
                ]
            ]);

        $this->assertDatabaseHas('acc_invoices', [
            'invoice_number' => 'INV-API-001',
            'client_id' => $client->id
        ]);
    }

    /** @test */
    public function can_update_invoice_api()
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

        $updateData = [
            'status' => 'issued',
            'notes' => 'Updated via API',
        ];

        $response = $this->actingAs($this->accountingUser)
            ->putJson("/api/accounting/invoices/{$invoice->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $invoice->id,
                    'status' => 'issued',
                    'notes' => 'Updated via API'
                ]
            ]);

        $this->assertDatabaseHas('acc_invoices', [
            'id' => $invoice->id,
            'status' => 'issued',
            'notes' => 'Updated via API'
        ]);
    }

    /** @test */
    public function can_get_payments_api()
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
            ->getJson('/api/accounting/payments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'invoice_id',
                        'amount',
                        'currency',
                        'exchange_rate',
                        'method',
                        'paid_on',
                        'transaction_reference',
                        'notes',
                        'created_at',
                        'updated_at'
                    ]
                ]
            ]);
    }

    /** @test */
    public function can_create_payment_api()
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
            'transaction_reference' => 'TXN-API-001',
            'notes' => 'API Test payment',
        ];

        $response = $this->actingAs($this->accountingUser)
            ->postJson('/api/accounting/payments', $paymentData);

        $response->assertStatus(201)
            ->assertJson([
                'data' => [
                    'invoice_id' => $invoice->id,
                    'amount' => 500.00,
                    'transaction_reference' => 'TXN-API-001'
                ]
            ]);

        $this->assertDatabaseHas('acc_invoice_payments', [
            'invoice_id' => $invoice->id,
            'amount' => 500.00,
            'transaction_reference' => 'TXN-API-001'
        ]);
    }

    /** @test */
    public function can_get_services_api()
    {
        $service = Service::create([
            'service_name' => 'API Test Service',
            'section_name' => 'API Test Section',
            'description' => 'API Test description',
            'acc_sections_id' => 1,
        ]);

        $response = $this->actingAs($this->accountingUser)
            ->getJson('/api/accounting/services');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'service_name',
                        'section_name',
                        'description',
                        'acc_sections_id',
                        'created_at',
                        'updated_at'
                    ]
                ]
            ]);
    }

    /** @test */
    public function can_get_statements_api()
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
            ->getJson('/api/accounting/statements');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'client_id',
                        'statement_number',
                        'statement_date',
                        'due_date',
                        'opening_balance',
                        'closing_balance',
                        'currency',
                        'notes',
                        'created_at',
                        'updated_at'
                    ]
                ]
            ]);
    }

    /** @test */
    public function api_returns_unauthorized_for_invalid_token()
    {
        $response = $this->getJson('/api/accounting/clients');

        $response->assertStatus(401);
    }

    /** @test */
    public function api_returns_not_found_for_invalid_resource()
    {
        $response = $this->actingAs($this->accountingUser)
            ->getJson('/api/accounting/clients/999999');

        $response->assertStatus(404);
    }

    /** @test */
    public function api_returns_validation_errors_for_invalid_data()
    {
        $response = $this->actingAs($this->accountingUser)
            ->postJson('/api/accounting/clients', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'phone']);
    }

    /** @test */
    public function can_get_dashboard_stats_api()
    {
        $response = $this->actingAs($this->accountingUser)
            ->getJson('/api/accounting/dashboard/stats');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'total_clients',
                    'total_invoices',
                    'total_payments',
                    'total_revenue',
                    'pending_amount',
                    'overdue_amount'
                ]
            ]);
    }

    /** @test */
    public function can_get_reports_data_api()
    {
        $response = $this->actingAs($this->accountingUser)
            ->getJson('/api/accounting/reports/invoices');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'invoices',
                    'summary',
                    'monthly_revenue',
                    'status_distribution'
                ]
            ]);
    }
}
