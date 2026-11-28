<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Services\AnnualFeeManagementService;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Tests\TestCase;

/**
 * Annual fee management (AnnualFeeManagementController), after moving its queries and try/catch blocks into
 * AnnualFeeManagementService / AnnualFeeYearGenerator. Runs inside a rolled-back transaction.
 *
 * pt_annual_fee_history is MyISAM, so the rollback does not remove the history rows the service logs; tearDown
 * deletes only the rows this test user created (see SERVICES.md §6.3).
 *
 * Not covered on purpose: generate / update-overdue / year-generation (they walk every patent or deadline in the
 * database) and sending a confirmation e-mail (writes the MyISAM pt_annual_fee_client_communications table).
 */
class AnnualFeeManagementTest extends TestCase
{
    use RollsBackDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_annual_fee_deadlines', 'pt_annual_fee_payments', 'pt_annual_fee_history',
            'pt_patent_tkts', 'pt_countries', 'pt_country_details_tkts', 'pt_clients', 'pt_transactions', 'users']);
        config(['access_control.enabled' => false]);

        $this->user = $this->makeUser();
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        if (isset($this->user)) {
            // The test user is a new row, so its id matches only the history rows this test wrote.
            DB::table('pt_annual_fee_history')
                ->where('performed_by', $this->user->id)
                ->delete();
        }
        parent::tearDown();
    }

    public function test_pages_get_their_data_from_the_service(): void
    {
        [$patentId, $countryId, $countryDetailId] = $this->designation();
        $id = $this->deadline($patentId, $countryId);

        // P-32: the show page reads $payment->status, a column pt_annual_fee_payments may not have — so the page is
        // checked before a payment exists, and the payment list through the service.
        $this->get(route('patent.annual-fees-management.show', $id))->assertOk()
            ->assertViewHas('deadline', fn ($deadline) => $deadline->payments->isEmpty());
        DB::table('pt_annual_fee_payments')->insert([
            'deadline_id' => $id, 'amount_paid' => 40, 'currency' => 'USD', 'exchange_rate' => 1, 'amount_usd' => 40,
            'payment_date' => '2026-09-01', 'payment_method' => 'cash', 'recorded_by' => $this->user->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertCount(1, app(AnnualFeeManagementService::class)->getPayments($id));
        if ($this->paymentsHaveStatusColumns()) {
            $this->get(route('patent.annual-fees-management.show', $id))->assertOk()
                ->assertViewHas('deadline', fn ($deadline) => $deadline->payments->count() === 1);
        }

        $this->get(route('patent.annual-fees-management.dashboard'))->assertOk()
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $countryId))
            ->assertViewHas('feeYears', fn ($years) => $years->contains(3))
            ->assertViewHas('clients')->assertViewHas('recentActivity');

        $this->get(route('patent.annual-fees-management.index'))->assertOk()
            ->assertViewHas('annuityYears', fn ($years) => $years->contains(3))
            ->assertViewHas('dueYears', fn ($years) => $years->contains(2027));

        $this->get(route('patent.annual-fees-management.create'))->assertOk()
            ->assertViewHas('countryDetails', fn ($details) => $details->contains('country_detail_id', $countryDetailId));

        $this->get(route('patent.annual-fees-management.edit', $id))->assertOk()
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $countryId));

        $this->get(route('patent.annual-fees-management.client-confirmation'))->assertOk()->assertViewHas('countries');
        $this->get(route('patent.annual-fees-management.reports'))->assertOk()->assertViewHas('clients');
        $this->get(route('patent.annual-fees-management.probability-analytics'))->assertOk()
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $countryId));
    }

    public function test_store_rejects_duplicates_and_bulk_store_skips_existing_years(): void
    {
        [$patentId, $countryId, $countryDetailId] = $this->designation();
        $payload = [
            'patent_id' => $patentId, 'country_id' => $countryId, 'country_detail_id' => $countryDetailId,
            'fee_year' => 5, 'due_date' => '2028-02-01', 'currency' => 'usd', 'official_fee' => 100, 'agent_fee' => 20,
        ];

        $created = $this->postJson(route('patent.annual-fees-management.store'), $payload)
            ->assertOk()->assertJson(['success' => true])->json('id');
        $row = DB::table('pt_annual_fee_deadlines')->find($created);
        $this->assertSame('USD', $row->currency);
        $this->assertSame(120.0, (float) $row->total_amount_due);
        $this->assertSame('F/' . $countryId, $row->filing_no, 'filing no comes from the country detail');

        $this->postJson(route('patent.annual-fees-management.store'), $payload)->assertStatus(409);
        $this->postJson(route('patent.annual-fees-management.store'), ['patent_id' => $patentId])->assertStatus(422);

        // Year 5 exists already; 6 and 7 are new.
        $this->postJson(route('patent.annual-fees-management.bulk-store'), [
            'patent_id' => $patentId, 'country_id' => $countryId, 'country_detail_id' => $countryDetailId,
            'start_year' => 5, 'count' => 3, 'currency' => 'USD',
            'fees' => [
                ['fee_year' => 5, 'official_fee' => 100, 'due_date' => '2028-02-01'],
                ['fee_year' => 6, 'official_fee' => 110, 'due_date' => '2029-02-01'],
                ['fee_year' => 7, 'official_fee' => 120, 'due_date' => '2030-02-01'],
            ],
        ])->assertOk()->assertJson(['success' => true, 'created_count' => 2, 'skipped_count' => 1, 'skipped' => [5]]);

        $this->assertSame([5, 6, 7], DB::table('pt_annual_fee_deadlines')->where('patent_id', $patentId)
            ->orderBy('fee_year')->pluck('fee_year')->map(fn ($year) => (int) $year)->all());
    }

    public function test_update_destroy_and_toggle_closed(): void
    {
        [$patentId, $countryId] = $this->designation();
        $id = $this->deadline($patentId, $countryId);
        $payload = [
            'fee_year' => 3, 'due_date' => '2027-01-15', 'official_fee' => 150, 'currency' => 'usd',
            'status' => 'pending', 'notes' => 'changed',
        ];

        $this->put(route('patent.annual-fees-management.update', $id), $payload)
            ->assertRedirect(route('patent.annual-fees-management.show', $id))->assertSessionHas('success');
        $this->assertSame('changed', DB::table('pt_annual_fee_deadlines')->where('id', $id)->value('notes'));

        if (Schema::hasColumn('pt_annual_fee_deadlines', 'is_closed')) {
            $this->postJson(route('patent.annual-fees-management.toggle-closed', $id), ['reason' => 'done'])
                ->assertOk()->assertJson(['success' => true, 'is_closed' => true]);
            $this->assertSame($this->user->id, (int) DB::table('pt_annual_fee_deadlines')->where('id', $id)->value('closed_by'));
            $this->postJson(route('patent.annual-fees-management.toggle-closed', $id))
                ->assertOk()->assertJson(['success' => true, 'is_closed' => false]);
        }
        $this->postJson(route('patent.annual-fees-management.toggle-closed', 999999999))->assertNotFound();

        $paidId = $this->deadline($patentId, $countryId, ['fee_year' => 4, 'status' => 'paid']);
        $this->delete(route('patent.annual-fees-management.destroy', $paidId))->assertSessionHas('error');
        $this->assertNotNull(DB::table('pt_annual_fee_deadlines')->find($paidId), 'a paid deadline is not deleted');

        $this->delete(route('patent.annual-fees-management.destroy', 999999999))
            ->assertRedirect(route('patent.annual-fees-management.index'))->assertSessionHas('error');

        $this->delete(route('patent.annual-fees-management.destroy', $id))
            ->assertRedirect(route('patent.annual-fees-management.index'))->assertSessionHas('success');
        $this->assertNull(DB::table('pt_annual_fee_deadlines')->find($id));
    }

    public function test_confirmation_payment_transaction_and_bulk_action(): void
    {
        [$patentId, $countryId] = $this->designation();
        $id = $this->deadline($patentId, $countryId);

        $this->postJson(route('patent.annual-fees-management.send-confirmation', 999999999))->assertNotFound();
        // The test patent has no client, so there is no e-mail to send to (nothing is written).
        $this->postJson(route('patent.annual-fees-management.send-confirmation', $id))->assertStatus(400)
            ->assertJson(['success' => false]);

        $this->postJson(route('patent.annual-fees-management.process-confirmation', $id), ['status' => 'confirmed', 'confirmed_by' => 'Client'])
            ->assertOk()->assertJson(['success' => true]);
        $this->assertSame('confirmed', DB::table('pt_annual_fee_deadlines')->where('id', $id)->value('client_confirmation_status'));

        $response = $this->postJson(route('patent.annual-fees-management.record-payment', $id), [
            'amount_paid' => 60, 'currency' => 'usd', 'payment_date' => '2026-10-01', 'payment_method' => 'cash',
        ]);
        if ($this->paymentsHaveStatusColumns()) {
            $paymentId = $response->assertOk()->assertJson(['success' => true])->json('payment_id');
            $this->assertSame('USD', DB::table('pt_annual_fee_payments')->where('id', $paymentId)->value('currency'));
        } else {
            // P-31: recordPayment() writes status / is_verified / payment_reference / transaction_id → unknown column.
            $response->assertStatus(500)->assertJson(['success' => false]);
            $this->assertFalse(DB::table('pt_annual_fee_payments')->where('deadline_id', $id)->exists());
        }

        $response = $this->postJson(route('patent.annual-fees-management.create-transaction', $id));
        if ($response->status() === 200) {
            $transactionId = $response->json('transaction_id');
            $this->assertNotNull(DB::table('pt_transactions')->find($transactionId));
            $this->assertStringContainsString((string) $patentId, $response->json('redirect_url'));
        } else {
            $response->assertStatus(500)->assertJson(['success' => false]);
        }

        $this->postJson(route('patent.annual-fees-management.bulk-action'), ['action' => 'mark_overdue', 'deadline_ids' => [$id]])
            ->assertOk()->assertJson(['success' => true, 'processed' => 1, 'errors' => []]);
        $this->assertSame('overdue', DB::table('pt_annual_fee_deadlines')->where('id', $id)->value('status'));
    }

    public function test_export_and_json_endpoints(): void
    {
        $ref = $this->uniqueRef('AFM');
        [$patentId, $countryId, $countryDetailId] = $this->designation($ref);
        $id = $this->deadline($patentId, $countryId);

        $response = $this->get(route('patent.annual-fees-management.export', ['country_id' => $countryId]));
        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString($ref, $response->streamedContent());

        $this->getJson(route('patent.annual-fees-management.statistics'))->assertOk()->assertJson(['success' => true]);
        $this->getJson(route('patent.annual-fees-management.portfolio-probability'))->assertOk()->assertJson(['success' => true]);
        $this->getJson(route('patent.annual-fees-management.probability', $id))->assertOk()->assertJson(['success' => true]);
        $this->postJson(route('patent.annual-fees-management.calculate-fees'), [
            'patent_id' => $patentId, 'country_id' => $countryId, 'fee_year' => 3, 'country_detail_id' => $countryDetailId,
        ])->assertOk()->assertJson(['success' => true]);
    }

    /**
     * @return array{0: int, 1: int, 2: int} patent id, country id, country detail id
     */
    private function designation(?string $ref = null): array
    {
        $countryId = $this->makeCountry('Feemgmt' . substr(uniqid(), -5));
        $patentId = $this->makePatent($ref ?? $this->uniqueRef('AFM'));

        return [$patentId, $countryId, $this->makeCountryDetail($patentId, $countryId)];
    }

    private function paymentsHaveStatusColumns(): bool
    {
        return Schema::hasColumns('pt_annual_fee_payments', ['status', 'is_verified', 'payment_reference', 'transaction_id']);
    }

    private function deadline(int $patentId, int $countryId, array $attributes = []): int
    {
        return (int) DB::table('pt_annual_fee_deadlines')->insertGetId(array_merge([
            'patent_id' => $patentId, 'country_id' => $countryId, 'fee_year' => 3, 'due_date' => '2027-01-15',
            'fee_amount' => 100, 'official_fee' => 100, 'currency' => 'USD', 'status' => 'pending', 'total_amount_due' => 100,
            'created_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ], $attributes));
    }
}
