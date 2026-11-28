<?php

namespace Modules\Patent\Tests\Feature;

use Tests\TestCase;
// use Illuminate\Foundation\Testing\RefreshDatabase; // Not needed - handled by TestCase
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Entities\PatentTransaction;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Database\Factories\PatentTransactionFactory;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use App\Models\User;
use App\Models\ActionsTypeTransaction;
use Spatie\Permission\Models\Permission;

class PatentTransactionControllerTest extends TestCase
{
    use WithFaker;

    protected $user;
    protected $patent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--path' => 'Modules/Patent/Database/Migrations']);
        
        $this->createTestData();
    }

    private function createTestData()
    {
        // Create user
        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        // Create patent
        $this->patent = PatentTicketFactory::new()->create();

        // Create transaction types
        ActionsTypeTransaction::create([
            'id' => 1,
            'name' => 'Filing Fee',
            'department_id' => 1,
        ]);
        ActionsTypeTransaction::create([
            'id' => 2,
            'name' => 'Maintenance Fee',
            'department_id' => 1,
        ]);
    }

    /** @test */
    public function it_can_display_transaction_index_page()
    {
        // Create test transactions
        PatentTransactionFactory::new()->count(3)->create([
            'patent_id' => $this->patent->id,
        ]);

        $response = $this->get(route('patent.transactions.index', $this->patent->id));

        $response->assertStatus(200);
        $response->assertViewIs('patent::transactions.index');
        $response->assertViewHas(['patent', 'transactions']);
    }

    /** @test */
    public function it_can_display_transaction_create_page()
    {
        $response = $this->get(route('patent.transactions.create', $this->patent->id));

        $response->assertStatus(200);
        $response->assertViewIs('patent::transactions.create');
        $response->assertViewHas(['patent', 'transactionTypes', 'prefilled']);
    }

    /** @test */
    public function it_can_store_a_new_transaction()
    {
        $transactionData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'country' => 'USA',
            'amount' => 1500.00,
            'currency' => 'USD',
            'exchange_rate' => 1.0,
            'transaction_date' => '2023-01-15',
            'deadline' => '2023-06-15',
            'description' => 'Test transaction',
            'payment_method' => 'bank_transfer',
        ];

        $response = $this->post(route('patent.transactions.store', $this->patent->id), $transactionData);

        $response->assertRedirect(route('patent.transactions.index', $this->patent->id));
        $response->assertSessionHas('success', 'Transaction created successfully.');
        
        $this->assertDatabaseHas('pt_transactions', [
            'patent_id' => $this->patent->id,
            'aipt_ref' => 'AIPT-12345',
            'amount' => 1500.00,
        ]);
    }

    /** @test */
    public function it_calculates_usd_amount_when_storing()
    {
        $transactionData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'amount' => 1000.00,
            'currency' => 'EUR',
            'exchange_rate' => 0.85,
        ];

        $this->post(route('patent.transactions.store', $this->patent->id), $transactionData);

        $this->assertDatabaseHas('pt_transactions', [
            'amount' => 1000.00,
            'amount_usd' => 850.00,
        ]);
    }

    /** @test */
    public function it_sets_default_values_when_storing()
    {
        $transactionData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'amount' => 1000.00,
            'currency' => 'USD',
        ];

        $this->post(route('patent.transactions.store', $this->patent->id), $transactionData);

        $transaction = PatentTransaction::where('aipt_ref', 'AIPT-12345')->first();
        $this->assertEquals($this->patent->id, $transaction->patent_id);
        $this->assertEquals($this->user->id, $transaction->created_by);
        $this->assertEquals('pending', $transaction->status);
    }

    /** @test */
    public function it_validates_required_fields_when_storing()
    {
        $response = $this->post(route('patent.transactions.store', $this->patent->id), []);

        $response->assertSessionHasErrors(['transaction_type_id', 'aipt_ref', 'amount', 'currency']);
    }

    /** @test */
    public function it_validates_numeric_amount_when_storing()
    {
        $transactionData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'amount' => 'invalid',
            'currency' => 'USD',
        ];

        $response = $this->post(route('patent.transactions.store', $this->patent->id), $transactionData);

        $response->assertSessionHasErrors(['amount']);
    }

    /** @test */
    public function it_validates_minimum_amount_when_storing()
    {
        $transactionData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'amount' => -100,
            'currency' => 'USD',
        ];

        $response = $this->post(route('patent.transactions.store', $this->patent->id), $transactionData);

        $response->assertSessionHasErrors(['amount']);
    }

    /** @test */
    public function it_can_display_transaction_show_page()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
        ]);

        $response = $this->get(route('patent.transactions.show', [$this->patent->id, $transaction->id]));

        $response->assertStatus(200);
        $response->assertViewIs('patent::transactions.show');
        $response->assertViewHas(['patent', 'transaction']);
    }

    /** @test */
    public function it_can_display_transaction_edit_page()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
        ]);

        $response = $this->get(route('patent.transactions.edit', [$this->patent->id, $transaction->id]));

        $response->assertStatus(200);
        $response->assertViewIs('patent::transactions.edit');
        $response->assertViewHas(['patent', 'transaction', 'transactionTypes']);
    }

    /** @test */
    public function it_can_update_a_transaction()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
            'amount' => 1000.00,
        ]);

        $updateData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'amount' => 2000.00,
            'currency' => 'USD',
            'status' => 'approved',
            'bill_status' => 'billed',
        ];

        $response = $this->put(route('patent.transactions.update', [$this->patent->id, $transaction->id]), $updateData);

        $response->assertRedirect(route('patent.transactions.index', $this->patent->id));
        $response->assertSessionHas('success', 'Transaction updated successfully.');
        
        $transaction->refresh();
        $this->assertEquals(2000.00, $transaction->amount);
        $this->assertEquals('approved', $transaction->status);
    }

    /** @test */
    public function it_can_delete_a_transaction()
    {
        Permission::firstOrCreate(['name' => 'patent.transactions.delete', 'guard_name' => 'web']);
        $this->user->givePermissionTo('patent.transactions.delete');

        $transaction = PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
        ]);

        $response = $this->delete(route('patent.transactions.destroy', [$this->patent->id, $transaction->id]));

        $response->assertRedirect(route('patent.transactions.index', $this->patent->id));
        $response->assertSessionHas('success', 'Transaction deleted successfully.');
        
        $this->assertDatabaseMissing('pt_transactions', [
            'id' => $transaction->id,
        ]);
    }

    /** @test */
    public function it_can_approve_a_transaction()
    {
        $transaction = PatentTransactionFactory::new()->pending()->create([
            'patent_id' => $this->patent->id,
        ]);

        $response = $this->post(route('patent.transactions.approve', [$this->patent->id, $transaction->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Transaction approved successfully.');
        
        $transaction->refresh();
        $this->assertEquals('approved', $transaction->status);
        $this->assertEquals($this->user->id, $transaction->approved_by);
        $this->assertNotNull($transaction->approved_at);
    }

    /** @test */
    public function it_can_reject_a_transaction()
    {
        $transaction = PatentTransactionFactory::new()->pending()->create([
            'patent_id' => $this->patent->id,
        ]);

        $response = $this->post(route('patent.transactions.reject', [$this->patent->id, $transaction->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Transaction rejected successfully.');
        
        $transaction->refresh();
        $this->assertEquals('rejected', $transaction->status);
    }

    /** @test */
    public function it_can_mark_transaction_as_paid()
    {
        $transaction = PatentTransactionFactory::new()->approved()->create([
            'patent_id' => $this->patent->id,
        ]);

        $response = $this->post(route('patent.transactions.mark-as-paid', [$this->patent->id, $transaction->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Transaction marked as paid successfully.');
        
        $transaction->refresh();
        $this->assertEquals('paid', $transaction->status);
        $this->assertEquals('paid', $transaction->bill_status);
    }

    /** @test */
    public function it_can_filter_transactions_by_status()
    {
        PatentTransactionFactory::new()->pending()->create(['patent_id' => $this->patent->id]);
        PatentTransactionFactory::new()->approved()->create(['patent_id' => $this->patent->id]);
        PatentTransactionFactory::new()->paid()->create(['patent_id' => $this->patent->id]);

        $response = $this->get(route('patent.transactions.index', $this->patent->id) . '?status=pending');

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertEquals('pending', $transactions->first()->status);
    }

    /** @test */
    public function it_can_filter_transactions_by_country()
    {
        PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
            'country' => 'USA',
        ]);
        PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
            'country' => 'Germany',
        ]);

        $response = $this->get(route('patent.transactions.index', $this->patent->id) . '?country=USA');

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertEquals('USA', $transactions->first()->country);
    }

    /** @test */
    public function it_can_search_transactions()
    {
        PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
            'description' => 'Patent filing fee',
        ]);
        PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
            'description' => 'Trademark registration',
        ]);

        $response = $this->get(route('patent.transactions.index', $this->patent->id) . '?search=filing');

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertStringContainsString('filing', $transactions->first()->description);
    }

    /** @test */
    public function it_can_filter_transactions_by_date_range()
    {
        PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
            'transaction_date' => '2023-01-15',
        ]);
        PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
            'transaction_date' => '2023-06-15',
        ]);

        $response = $this->get(route('patent.transactions.index', $this->patent->id) . '?date_from=2023-01-01&date_to=2023-03-31');

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
    }

    /** @test */
    public function it_handles_transaction_not_found_in_show()
    {
        $response = $this->get(route('patent.transactions.show', [$this->patent->id, 999]));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_transaction_not_found_in_edit()
    {
        $response = $this->get(route('patent.transactions.edit', [$this->patent->id, 999]));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_transaction_not_found_in_update()
    {
        $response = $this->put(route('patent.transactions.update', [$this->patent->id, 999]), []);

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_transaction_not_found_in_delete()
    {
        $response = $this->delete(route('patent.transactions.destroy', [$this->patent->id, 999]));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_patent_not_found()
    {
        $response = $this->get(route('patent.transactions.index', 999));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_database_errors_gracefully()
    {
        // Mock database error
        DB::shouldReceive('beginTransaction')->andThrow(new \Exception('Database error'));

        $transactionData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'amount' => 1000.00,
            'currency' => 'USD',
        ];

        $response = $this->post(route('patent.transactions.store', $this->patent->id), $transactionData);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /** @test */
    public function it_can_fetch_currencies()
    {
        $response = $this->get(route('patent.transactions.fetch-currencies'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'base',
            'rates',
        ]);
    }

    /** @test */
    public function it_can_get_exchange_rate()
    {
        $response = $this->get(route('patent.transactions.get-exchange-rate') . '?currency=USD');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'rate' => 1.0,
            'currency' => 'USD',
        ]);
    }

    /** @test */
    public function it_can_get_available_currencies()
    {
        $response = $this->get(route('patent.transactions.get-available-currencies'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'currencies',
        ]);
        
        $data = $response->json();
        $this->assertArrayHasKey('USD', $data['currencies']);
        $this->assertArrayHasKey('EUR', $data['currencies']);
    }

    /** @test */
    public function it_requires_authentication()
    {
        auth()->logout();

        $response = $this->get(route('patent.transactions.index', $this->patent->id));

        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function it_can_handle_approval_workflow_with_decision()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'patent_id' => $this->patent->id,
            'role_ranks' => [
                ['role_id' => 1, 'status' => 'F'],
                ['role_id' => 2, 'status' => 'F'],
            ],
        ]);

        $updateData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'amount' => 1000.00,
            'currency' => 'USD',
            'status' => 'pending',
            'bill_status' => 'not_billed',
            'role_ranks' => [
                ['role_id' => 1, 'status' => 'F'],
                ['role_id' => 2, 'status' => 'F'],
            ],
            'decision' => 'approve',
            'approval_note' => 'Approved by manager',
        ];

        $response = $this->put(route('patent.transactions.update', [$this->patent->id, $transaction->id]), $updateData);

        $response->assertRedirect(route('patent.transactions.index', $this->patent->id));
        
        $transaction->refresh();
        // The role_ranks should be updated based on the user's role
        $this->assertIsArray($transaction->role_ranks);
    }
}
