<?php

namespace Modules\Patent\Tests\Feature;

use Tests\TestCase;
// use Illuminate\Foundation\Testing\RefreshDatabase; // Not needed - handled by TestCase
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Entities\AnnualFeeDeadline;
use Modules\Patent\Database\Factories\AnnualFeeDeadlineFactory;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use App\Models\User;

class AnnualFeeControllerTest extends TestCase
{
    use WithFaker;

    protected $user;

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

        // Create countries
        DB::table('pt_countries')->insert([
            ['id' => 1, 'name' => 'United States', 'code' => 'US'],
            ['id' => 2, 'name' => 'Germany', 'code' => 'DE'],
            ['id' => 3, 'name' => 'Japan', 'code' => 'JP'],
        ]);

        // Create patents
        PatentTicketFactory::new()->count(3)->create();
    }

    /** @test */
    public function it_can_display_annual_fees_index_page()
    {
        // Create test deadlines
        AnnualFeeDeadlineFactory::new()->count(5)->create();

        $response = $this->get(route('patent.annual-fees.index'));

        $response->assertStatus(200);
        $response->assertViewIs('patent::annual_fees.index');
        $response->assertViewHas(['deadlines', 'countries', 'statuses']);
    }

    /** @test */
    public function it_can_display_annual_fees_create_page()
    {
        $response = $this->get(route('patent.annual-fees.create'));

        $response->assertStatus(200);
        $response->assertViewIs('patent::annual_fees.create');
        $response->assertViewHas(['patents', 'countries']);
    }

    /** @test */
    public function it_can_store_a_new_annual_fee_deadline()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadlineData = [
            'patent_id' => $patent->id,
            'country_id' => 1,
            'fee_year' => 5,
            'due_date' => '2024-06-15',
            'fee_amount' => 1500.00,
            'currency' => 'USD',
            'notes' => 'Test annual fee deadline',
        ];

        $response = $this->post(route('patent.annual-fees.store'), $deadlineData);

        $response->assertRedirect(route('patent.annual-fees.index'));
        $response->assertSessionHas('success', 'Annual fee deadline created successfully.');
        
        $this->assertDatabaseHas('pt_annual_fee_deadlines', [
            'patent_id' => $patent->id,
            'country_id' => 1,
            'fee_year' => 5,
            'fee_amount' => 1500.00,
        ]);
    }

    /** @test */
    public function it_updates_patent_table_when_storing_deadline()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadlineData = [
            'patent_id' => $patent->id,
            'country_id' => 1,
            'fee_year' => 5,
            'due_date' => '2024-06-15',
            'fee_amount' => 1500.00,
            'currency' => 'USD',
        ];

        $this->post(route('patent.annual-fees.store'), $deadlineData);

        $patent->refresh();
        $this->assertEquals('2024-06-15', $patent->next_annual_fee_date->format('Y-m-d'));
        $this->assertEquals(5, $patent->annual_fee_year);
        $this->assertEquals('pending', $patent->annual_fee_status);
    }

    /** @test */
    public function it_validates_required_fields_when_storing()
    {
        $response = $this->post(route('patent.annual-fees.store'), []);

        $response->assertSessionHasErrors(['patent_id', 'country_id', 'fee_year', 'due_date', 'fee_amount', 'currency']);
    }

    /** @test */
    public function it_validates_numeric_fee_amount()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadlineData = [
            'patent_id' => $patent->id,
            'country_id' => 1,
            'fee_year' => 5,
            'due_date' => '2024-06-15',
            'fee_amount' => 'invalid',
            'currency' => 'USD',
        ];

        $response = $this->post(route('patent.annual-fees.store'), $deadlineData);

        $response->assertSessionHasErrors(['fee_amount']);
    }

    /** @test */
    public function it_validates_minimum_fee_amount()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadlineData = [
            'patent_id' => $patent->id,
            'country_id' => 1,
            'fee_year' => 5,
            'due_date' => '2024-06-15',
            'fee_amount' => -100,
            'currency' => 'USD',
        ];

        $response = $this->post(route('patent.annual-fees.store'), $deadlineData);

        $response->assertSessionHasErrors(['fee_amount']);
    }

    /** @test */
    public function it_can_display_annual_fee_show_page()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();

        $response = $this->get(route('patent.annual-fees.show', $deadline->id));

        $response->assertStatus(200);
        $response->assertViewIs('patent::annual_fees.show');
        $response->assertViewHas('deadline');
    }

    /** @test */
    public function it_can_display_annual_fee_edit_page()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();

        $response = $this->get(route('patent.annual-fees.edit', $deadline->id));

        $response->assertStatus(200);
        $response->assertViewIs('patent::annual_fees.edit');
        $response->assertViewHas(['deadline', 'patents', 'countries']);
    }

    /** @test */
    public function it_can_update_an_annual_fee_deadline()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'fee_amount' => 1000.00,
            'status' => 'pending',
        ]);

        $updateData = [
            'patent_id' => $deadline->patent_id,
            'country_id' => $deadline->country_id,
            'fee_year' => $deadline->fee_year,
            'due_date' => '2024-07-15',
            'fee_amount' => 2000.00,
            'currency' => 'USD',
            'status' => 'paid',
            'notes' => 'Updated deadline',
        ];

        $response = $this->put(route('patent.annual-fees.update', $deadline->id), $updateData);

        $response->assertRedirect(route('patent.annual-fees.index'));
        $response->assertSessionHas('success', 'Annual fee deadline updated successfully.');
        
        $deadline->refresh();
        $this->assertEquals(2000.00, $deadline->fee_amount);
        $this->assertEquals('paid', $deadline->status);
    }

    /** @test */
    public function it_can_delete_an_annual_fee_deadline()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();

        $response = $this->delete(route('patent.annual-fees.destroy', $deadline->id));

        $response->assertRedirect(route('patent.annual-fees.index'));
        $response->assertSessionHas('success', 'Annual fee deadline deleted successfully.');
        
        $this->assertDatabaseMissing('pt_annual_fee_deadlines', [
            'id' => $deadline->id,
        ]);
    }

    /** @test */
    public function it_can_mark_annual_fee_as_paid()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'fee_amount' => 1500.00,
            'status' => 'pending',
        ]);

        $paymentData = [
            'paid_amount' => 1500.00,
            'payment_date' => '2024-01-15',
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'TXN-123456',
            'notes' => 'Payment completed',
        ];

        $response = $this->post(route('patent.annual-fees.mark-as-paid', $deadline->id), $paymentData);

        $response->assertRedirect(route('patent.annual-fees.show', $deadline->id));
        $response->assertSessionHas('success', 'Annual fee marked as paid successfully.');
        
        $deadline->refresh();
        $this->assertEquals('paid', $deadline->status);
        $this->assertEquals(1500.00, $deadline->paid_amount);
        $this->assertEquals('2024-01-15', $deadline->paid_date->format('Y-m-d'));
    }

    /** @test */
    public function it_creates_payment_record_when_marking_as_paid()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'fee_amount' => 1500.00,
            'currency' => 'USD',
        ]);

        $paymentData = [
            'paid_amount' => 1500.00,
            'payment_date' => '2024-01-15',
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'TXN-123456',
            'notes' => 'Payment completed',
        ];

        $this->post(route('patent.annual-fees.mark-as-paid', $deadline->id), $paymentData);

        $this->assertDatabaseHas('pt_annual_fee_payments', [
            'deadline_id' => $deadline->id,
            'amount_paid' => 1500.00,
            'currency' => 'USD',
            'payment_method' => 'bank_transfer',
        ]);
    }

    /** @test */
    public function it_updates_patent_totals_when_marking_as_paid()
    {
        $patent = PatentTicketFactory::new()->create([
            'total_annual_fees_paid' => 1000.00,
        ]);
        
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'fee_amount' => 1500.00,
        ]);

        $paymentData = [
            'paid_amount' => 1500.00,
            'payment_date' => '2024-01-15',
            'payment_method' => 'bank_transfer',
        ];

        $this->post(route('patent.annual-fees.mark-as-paid', $deadline->id), $paymentData);

        $patent->refresh();
        $this->assertEquals(2500.00, $patent->total_annual_fees_paid);
        $this->assertEquals('2024-01-15', $patent->last_annual_fee_paid_date->format('Y-m-d'));
    }

    /** @test */
    public function it_can_generate_deadlines_for_specific_patent()
    {
        $patent = PatentTicketFactory::new()->create();

        $response = $this->post(route('patent.annual-fees.generate', $patent->id));

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Annual fee deadlines generated successfully.');
    }

    /** @test */
    public function it_can_generate_deadlines_for_all_patents()
    {
        PatentTicketFactory::new()->count(3)->create();

        $response = $this->post(route('patent.annual-fees.generate-all'));

        $response->assertRedirect(route('patent.annual-fees.index'));
        $response->assertSessionHas('success');
    }

    /** @test */
    public function it_can_send_notifications()
    {
        $response = $this->post(route('patent.annual-fees.send-notifications'));

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    /** @test */
    public function it_can_update_overdue_statuses()
    {
        $response = $this->post(route('patent.annual-fees.update-overdue'));

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    /** @test */
    public function it_can_process_client_confirmation()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();

        $confirmationData = [
            'confirmation_status' => 'confirmed',
            'notes' => 'Client confirmed payment',
        ];

        $response = $this->post(route('patent.annual-fees.process-confirmation', $deadline->id), $confirmationData);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Client confirmation processed successfully!');
    }

    /** @test */
    public function it_can_create_installment_plan()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'total_amount_due' => 3000.00,
        ]);

        $installmentData = [
            'installments' => [
                ['number' => 1, 'amount' => 1200.00, 'due_date' => '2024-02-15'],
                ['number' => 2, 'amount' => 900.00, 'due_date' => '2024-03-15'],
                ['number' => 3, 'amount' => 900.00, 'due_date' => '2024-04-15'],
            ],
        ];

        $response = $this->post(route('patent.annual-fees.create-installment', $deadline->id), $installmentData);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Installment plan created successfully!');
    }

    /** @test */
    public function it_can_approve_waiver()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();
        
        // Create waiver
        DB::table('pt_fee_waivers')->insert([
            'deadline_id' => $deadline->id,
            'waiver_reason' => 'client_request',
            'waiver_amount' => 1000.00,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $waiverData = [
            'notes' => 'Waiver approved by manager',
        ];

        $response = $this->post(route('patent.annual-fees.approve-waiver', 1), $waiverData);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Waiver approved successfully!');
    }

    /** @test */
    public function it_can_reject_waiver()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();
        
        // Create waiver
        DB::table('pt_fee_waivers')->insert([
            'deadline_id' => $deadline->id,
            'waiver_reason' => 'client_request',
            'waiver_amount' => 1000.00,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $waiverData = [
            'notes' => 'Waiver rejected - insufficient documentation',
        ];

        $response = $this->post(route('patent.annual-fees.reject-waiver', 1), $waiverData);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Waiver rejected successfully!');
    }

    /** @test */
    public function it_can_mark_installment_as_paid()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();
        
        // Create installment
        DB::table('pt_fee_installments')->insert([
            'deadline_id' => $deadline->id,
            'installment_number' => 1,
            'amount' => 1000.00,
            'due_date' => '2024-02-15',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $paymentData = [
            'amount' => 1000.00,
            'notes' => 'First installment paid',
        ];

        $response = $this->post(route('patent.annual-fees.mark-installment-paid', 1), $paymentData);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Installment marked as paid successfully!');
    }

    /** @test */
    public function it_can_display_dashboard()
    {
        $response = $this->get(route('patent.annual-fees.dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('patent::annual_fees.dashboard');
        $response->assertViewHas('stats');
    }

    /** @test */
    public function it_can_export_deadlines()
    {
        AnnualFeeDeadlineFactory::new()->count(3)->create();

        $response = $this->get(route('patent.annual-fees.export'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename="annual_fees_' . now()->format('Y-m-d_H-i-s') . '.csv"');
    }

    /** @test */
    public function it_can_filter_deadlines_by_status()
    {
        AnnualFeeDeadlineFactory::new()->pending()->create();
        AnnualFeeDeadlineFactory::new()->paid()->create();
        AnnualFeeDeadlineFactory::new()->overdue()->create();

        $response = $this->get(route('patent.annual-fees.index') . '?status=pending');

        $response->assertStatus(200);
        $deadlines = $response->viewData('deadlines');
        $this->assertCount(1, $deadlines);
        $this->assertEquals('pending', $deadlines->first()->status);
    }

    /** @test */
    public function it_can_filter_deadlines_by_country()
    {
        AnnualFeeDeadlineFactory::new()->create(['country_id' => 1]);
        AnnualFeeDeadlineFactory::new()->create(['country_id' => 2]);

        $response = $this->get(route('patent.annual-fees.index') . '?country_id=1');

        $response->assertStatus(200);
        $deadlines = $response->viewData('deadlines');
        $this->assertCount(1, $deadlines);
        $this->assertEquals(1, $deadlines->first()->country_id);
    }

    /** @test */
    public function it_can_filter_deadlines_by_patent()
    {
        $patent1 = PatentTicketFactory::new()->create();
        $patent2 = PatentTicketFactory::new()->create();
        
        AnnualFeeDeadlineFactory::new()->create(['patent_id' => $patent1->id]);
        AnnualFeeDeadlineFactory::new()->create(['patent_id' => $patent2->id]);

        $response = $this->get(route('patent.annual-fees.index') . '?patent_id=' . $patent1->id);

        $response->assertStatus(200);
        $deadlines = $response->viewData('deadlines');
        $this->assertCount(1, $deadlines);
        $this->assertEquals($patent1->id, $deadlines->first()->patent_id);
    }

    /** @test */
    public function it_can_filter_deadlines_by_date_range()
    {
        AnnualFeeDeadlineFactory::new()->create(['due_date' => '2024-01-15']);
        AnnualFeeDeadlineFactory::new()->create(['due_date' => '2024-06-15']);
        AnnualFeeDeadlineFactory::new()->create(['due_date' => '2024-12-15']);

        $response = $this->get(route('patent.annual-fees.index') . '?due_date_from=2024-01-01&due_date_to=2024-06-30');

        $response->assertStatus(200);
        $deadlines = $response->viewData('deadlines');
        $this->assertCount(2, $deadlines);
    }

    /** @test */
    public function it_handles_deadline_not_found_in_show()
    {
        $response = $this->get(route('patent.annual-fees.show', 999));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_deadline_not_found_in_edit()
    {
        $response = $this->get(route('patent.annual-fees.edit', 999));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_deadline_not_found_in_update()
    {
        $response = $this->put(route('patent.annual-fees.update', 999), []);

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_deadline_not_found_in_delete()
    {
        $response = $this->delete(route('patent.annual-fees.destroy', 999));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_database_errors_gracefully()
    {
        // Mock database error
        DB::shouldReceive('beginTransaction')->andThrow(new \Exception('Database error'));

        $patent = PatentTicketFactory::new()->create();
        
        $deadlineData = [
            'patent_id' => $patent->id,
            'country_id' => 1,
            'fee_year' => 5,
            'due_date' => '2024-06-15',
            'fee_amount' => 1500.00,
            'currency' => 'USD',
        ];

        $response = $this->post(route('patent.annual-fees.store'), $deadlineData);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }
}
