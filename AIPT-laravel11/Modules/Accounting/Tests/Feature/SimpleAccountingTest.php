<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Department;
use Illuminate\Support\Facades\Hash;

class SimpleAccountingTest extends TestCase
{
    use RefreshDatabase;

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
    public function accounting_dashboard_is_accessible()
    {
        $response = $this->actingAs($this->accountingUser)->get('/accounting');
        $response->assertStatus(200);
    }

    /** @test */
    public function accounting_clients_page_is_accessible()
    {
        $response = $this->actingAs($this->accountingUser)->get('/accounting/clients');
        $response->assertStatus(200);
    }

    /** @test */
    public function accounting_invoices_page_is_accessible()
    {
        $response = $this->actingAs($this->accountingUser)->get('/accounting/invoices');
        $response->assertStatus(200);
    }

    /** @test */
    public function accounting_services_page_is_accessible()
    {
        $response = $this->actingAs($this->accountingUser)->get('/accounting/services');
        $response->assertStatus(200);
    }

    /** @test */
    public function accounting_statements_page_is_accessible()
    {
        $response = $this->actingAs($this->accountingUser)->get('/accounting/statements');
        $response->assertStatus(200);
    }

    /** @test */
    public function accounting_payments_page_is_accessible()
    {
        $response = $this->actingAs($this->accountingUser)->get('/accounting/invoice-payments');
        $response->assertStatus(200);
    }

    /** @test */
    public function accounting_reports_page_is_accessible()
    {
        $response = $this->actingAs($this->accountingUser)->get('/accounting/reports');
        $response->assertStatus(200);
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
        // Should either redirect or show 403/404
        $this->assertTrue(in_array($response->getStatusCode(), [302, 403, 404]));
    }
}
