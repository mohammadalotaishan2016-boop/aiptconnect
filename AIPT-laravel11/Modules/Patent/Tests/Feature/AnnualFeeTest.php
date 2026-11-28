<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Services\AnnualFeeService;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Tests\TestCase;

/**
 * Annual fee deadlines (AnnualFeeController), after moving its queries and try/catch blocks into AnnualFeeService.
 * Everything runs inside a rolled-back transaction (all tables used here are InnoDB).
 *
 * Store, mark-paid and a status change on update also write annual-fee columns on pt_patent_tkts
 * that no migration creates (P-24). Where they are missing, the tests check that the whole write
 * rolls back with an error, which is what the code did before the move too.
 */
class AnnualFeeTest extends TestCase
{
    use RollsBackDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_annual_fee_deadlines', 'pt_annual_fee_payments', 'pt_fee_installments',
            'pt_patent_tkts', 'pt_countries', 'pt_country_fks', 'users']);
        config(['access_control.enabled' => false]);

        $this->user = $this->makeUser();
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        parent::tearDown();
    }

    public function test_list_create_show_and_edit_pages(): void
    {
        $countryId = $this->makeCountry('Feeland');
        $patentId = $this->makePatent($this->uniqueRef('AF'));
        $id = $this->deadline($patentId, $countryId);

        // The index view needs $stats, which the controller never passes (P-25), so the page fails to render;
        // its data is checked through the service the controller calls.
        $service = app(AnnualFeeService::class);
        $this->assertSame([$id], collect($service->paginate(['status' => 'pending', 'patent_id' => $patentId])->items())->pluck('id')->all());
        $this->assertSame(0, $service->paginate(['status' => 'paid', 'patent_id' => $patentId])->total());
        $this->assertSame(0, $service->paginate(['patent_id' => $patentId, 'due_date_to' => '2027-01-14'])->total());
        $this->assertTrue($service->countries()->contains('id', $countryId));

        $this->get(route('patent.annual-fees.create'))->assertOk()
            ->assertViewHas('patents', fn ($patents) => $patents->contains('id', $patentId))
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $countryId));

        $this->get(route('patent.annual-fees.show', $id))->assertOk()
            ->assertViewHas('deadline', fn ($deadline) => $deadline->id === $id && $deadline->relationLoaded('payments'));

        $this->get(route('patent.annual-fees.edit', $id))->assertOk()
            ->assertViewHas('deadline', fn ($deadline) => $deadline->id === $id)
            ->assertViewHas('patents', fn ($patents) => $patents->contains('id', $patentId));

        $this->get(route('patent.annual-fees.show', 0))->assertNotFound();
    }

    public function test_store(): void
    {
        $countryId = $this->makeCountry('Storeland');
        $patentId = $this->makePatent($this->uniqueRef('AF'));

        $response = $this->post(route('patent.annual-fees.store'), [
            'patent_id' => $patentId, 'country_id' => $countryId, 'fee_year' => 4, 'due_date' => '2027-03-01',
            'fee_amount' => 250, 'currency' => 'EUR', 'notes' => 'store test',
        ]);

        $created = DB::table('pt_annual_fee_deadlines')->where('patent_id', $patentId)->first();

        if ($this->patentHasAnnualFeeColumns()) {
            $response->assertRedirect(route('patent.annual-fees.index'))->assertSessionHas('success');
            $this->assertSame(250.0, (float) $created->total_amount_due);
            $this->assertSame($this->user->id, (int) $created->created_by);
            $this->assertSame('pending', DB::table('pt_patent_tkts')->where('id', $patentId)->value('annual_fee_status'));
        } else {
            $response->assertRedirect()->assertSessionHas('error');
            $this->assertNull($created, 'the deadline insert must roll back with the failed patent update');
        }
    }

    public function test_update_and_destroy(): void
    {
        $countryId = $this->makeCountry('Updateland');
        $patentId = $this->makePatent($this->uniqueRef('AF'));
        $id = $this->deadline($patentId, $countryId, ['late_fees' => 5]);
        $payload = [
            'patent_id' => $patentId, 'country_id' => $countryId, 'fee_year' => 3, 'due_date' => '2027-01-15',
            'fee_amount' => 120, 'currency' => 'USD', 'status' => 'pending', 'notes' => 'updated',
        ];

        // Same status: only the deadline changes; total = fee + late fees.
        $this->put(route('patent.annual-fees.update', $id), $payload)
            ->assertRedirect(route('patent.annual-fees.index'))->assertSessionHas('success');
        $row = DB::table('pt_annual_fee_deadlines')->find($id);
        $this->assertSame(125.0, (float) $row->total_amount_due);
        $this->assertSame('updated', $row->notes);

        // Status change: the patent's annual_fee_status follows.
        $response = $this->put(route('patent.annual-fees.update', $id), array_merge($payload, ['status' => 'waived']));
        if ($this->patentHasAnnualFeeColumns()) {
            $response->assertRedirect(route('patent.annual-fees.index'))->assertSessionHas('success');
            $this->assertSame('waived', DB::table('pt_patent_tkts')->where('id', $patentId)->value('annual_fee_status'));
        } else {
            $response->assertRedirect()->assertSessionHas('error');
            $this->assertSame('pending', DB::table('pt_annual_fee_deadlines')->where('id', $id)->value('status'));
        }

        $this->put(route('patent.annual-fees.update', 0), $payload)->assertNotFound();

        $this->delete(route('patent.annual-fees.destroy', $id))
            ->assertRedirect(route('patent.annual-fees.index'))->assertSessionHas('success');
        $this->assertNull(DB::table('pt_annual_fee_deadlines')->find($id));
        $this->delete(route('patent.annual-fees.destroy', 0))->assertNotFound();
    }

    public function test_mark_as_paid(): void
    {
        $countryId = $this->makeCountry('Paidland');
        $patentId = $this->makePatent($this->uniqueRef('AF'));
        $id = $this->deadline($patentId, $countryId);

        $response = $this->post(route('patent.annual-fees.mark-paid-post', $id), [
            'paid_amount' => 100, 'payment_date' => '2026-10-01', 'payment_method' => 'cash',
            'transaction_reference' => 'TR-1', 'notes' => 'paid in full',
        ]);

        $payment = DB::table('pt_annual_fee_payments')->where('deadline_id', $id)->first();
        $status = DB::table('pt_annual_fee_deadlines')->where('id', $id)->value('status');

        if ($this->patentHasAnnualFeeColumns()) {
            $response->assertRedirect(route('patent.annual-fees.show', $id))->assertSessionHas('success');
            $this->assertSame('paid', $status);
            $this->assertSame($this->user->id, (int) $payment->recorded_by);
            $this->assertSame('TR-1', $payment->transaction_reference);
        } else {
            $response->assertRedirect()->assertSessionHas('error');
            $this->assertNull($payment, 'the payment insert must roll back with the failed patent update');
            $this->assertSame('pending', $status);
        }
    }

    public function test_installment_and_waivers(): void
    {
        $countryId = $this->makeCountry('Instland');
        $patentId = $this->makePatent($this->uniqueRef('AF'));
        $id = $this->deadline($patentId, $countryId);
        $installmentId = DB::table('pt_fee_installments')->insertGetId([
            'deadline_id' => $id, 'installment_number' => 1, 'amount' => 50, 'due_date' => '2027-01-01',
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        // The only installment is paid, so the deadline becomes paid too.
        $this->post(route('patent.annual-fees.mark-installment-paid', $installmentId), ['amount' => 50, 'notes' => 'first'])
            ->assertRedirect()->assertSessionHas('success');
        $installment = DB::table('pt_fee_installments')->find($installmentId);
        $this->assertSame('paid', $installment->status);
        $this->assertSame(50.0, (float) $installment->paid_amount);
        $this->assertSame('paid', DB::table('pt_annual_fee_deadlines')->where('id', $id)->value('status'));

        // Unknown ids are caught and flashed as errors (pt_fee_waivers may not even exist).
        $this->post(route('patent.annual-fees.mark-installment-paid', 0), ['amount' => 1])->assertRedirect()->assertSessionHas('error');
        $this->post(route('patent.annual-fees.approve-waiver', 0))->assertRedirect()->assertSessionHas('error');
        $this->post(route('patent.annual-fees.reject-waiver', 0))->assertRedirect()->assertSessionHas('error');
    }

    public function test_export_and_generate_all(): void
    {
        $countryId = $this->makeCountry('Exportland');
        $ref = $this->uniqueRef('AF');
        $patentId = $this->makePatent($ref);
        $this->deadline($patentId, $countryId);

        $response = $this->get(route('patent.annual-fees.export'));
        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString($ref, $response->streamedContent());

        // An active patent with a country makes generate-all read pt_annual_fee_rules.
        DB::table('pt_country_fks')->insert(['table_id' => $patentId, 'table_type' => 'pt_patent_tkts', 'country_id' => $countryId]);
        $response = $this->get(route('patent.annual-fees.generate-all'));
        if (Schema::hasTable('pt_annual_fee_rules')) {
            $response->assertRedirect(route('patent.annual-fees.index'))->assertSessionHas('success');
        } else {
            $response->assertRedirect()->assertSessionHas('error');
        }
    }

    private function deadline(int $patentId, int $countryId, array $attributes = []): int
    {
        return (int) DB::table('pt_annual_fee_deadlines')->insertGetId(array_merge([
            'patent_id' => $patentId, 'country_id' => $countryId, 'fee_year' => 3, 'due_date' => '2027-01-15',
            'fee_amount' => 100, 'currency' => 'USD', 'status' => 'pending', 'total_amount_due' => 100,
            'created_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ], $attributes));
    }

    private function patentHasAnnualFeeColumns(): bool
    {
        return Schema::hasColumns('pt_patent_tkts', ['next_annual_fee_date', 'annual_fee_year', 'annual_fee_status',
            'total_annual_fees_paid', 'last_annual_fee_paid_date']);
    }
}
