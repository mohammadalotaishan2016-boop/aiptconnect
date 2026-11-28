<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Services\PatentTransactionService;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Patent transactions + transaction reports, after moving their queries into
 * PatentTransactionService / PatentTransactionReportService. Everything runs inside a rolled-back transaction.
 *
 * Saving a PatentTransaction writes an audit row to pt_transaction_audits, which is MyISAM in some
 * databases (not undone by the rollback): tearDown() deletes the audit rows written by this test's user.
 *
 * Not covered: accounting reject (P-03 — the route points to a missing method) and the role-dashboard page
 * itself (P-20 — its view uses the missing route patent.tickets.show; the service data is checked instead).
 */
class TransactionAndReportTest extends TestCase
{
    use RollsBackDatabase;

    private const PERMISSIONS = ['PT-Approve-Transaction', 'PT-Reject-Transaction', 'pt-transaction-edit-client', 'patent.transactions.delete'];

    private User $user;

    private int $auditMaxId = 0;

    private string $patentRef;

    private int $patentId;

    private int $countryId;

    private int $detailId;

    private string $detailRef;

    private int $typeId;

    private int $clientId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_transactions', 'pt_transaction_comments', 'pt_patent_tkts', 'pt_country_details_tkts',
            'pt_countries', 'pt_clients', 'pt_clients_fks', 'pt_client_types', 'actions_type_transactions', 'permissions',
            'model_has_permissions', 'roles', 'users']);
        config(['access_control.enabled' => false]);

        if (Schema::hasTable('pt_transaction_audits')) {
            $this->auditMaxId = (int) DB::table('pt_transaction_audits')->max('id');
        }

        $this->user = $this->makeUser();
        $this->grantPermissions($this->user);

        $this->patentRef = $this->uniqueRef('TXP');
        $this->patentId = $this->makePatent($this->patentRef);
        $this->countryId = $this->makeCountry('Txland');
        $this->detailRef = $this->uniqueRef('TXD');
        $this->detailId = $this->makeCountryDetail($this->patentId, $this->countryId, ['aipt_ref' => $this->detailRef]);
        $this->typeId = $this->transactionType('Filing fee');
        $this->clientId = $this->client();
        DB::table('pt_clients_fks')->insert(['table_id' => $this->patentId, 'table_type' => 'pt_patent_tkts', 'pt_client_id' => $this->clientId]);

        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        // pt_transaction_audits may be MyISAM: remove the audit rows written by this test's user.
        if (isset($this->user) && Schema::hasTable('pt_transaction_audits')) {
            DB::table('pt_transaction_audits')
                ->where('id', '>', $this->auditMaxId)
                ->where('changed_by', $this->user->id)
                ->delete();
        }

        $this->rollBackTransaction();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_create_page_lists_types_clients_and_sub_applications(): void
    {
        $this->get(route('patent.transactions.create', $this->patentId))->assertOk()
            ->assertViewHas('transactionTypes', fn ($types) => $types->contains('id', $this->typeId))
            ->assertViewHas('clients', fn ($clients) => $clients->contains('id', $this->clientId))
            ->assertViewHas('subApplications', fn ($details) => $details->contains('id', $this->detailId))
            ->assertViewHas('filingNumbers', fn ($numbers) => $numbers->contains('country_detail_id', $this->detailId))
            ->assertViewHas('isPTManager', true);
    }

    public function test_store_takes_the_reference_from_the_sub_application_and_starts_pending(): void
    {
        $this->post(route('patent.transactions.store', $this->patentId), $this->storePayload())
            ->assertRedirect(route('patent.transactions.index', $this->patentId))
            ->assertSessionHas('success');

        $transaction = DB::table('pt_transactions')->where('patent_id', $this->patentId)->first();
        $this->assertSame('pending', $transaction->status);
        $this->assertSame($this->detailRef, $transaction->aipt_ref);
        $this->assertEqualsWithDelta(110.0, (float) $transaction->amount_usd, 0.001);
        $this->assertSame($this->user->id, (int) $transaction->created_by);
        $this->assertNotEmpty($transaction->reference_no);
    }

    public function test_store_rejects_a_duplicate_and_a_foreign_sub_application(): void
    {
        $this->post(route('patent.transactions.store', $this->patentId), $this->storePayload())->assertSessionHas('success');
        $this->post(route('patent.transactions.store', $this->patentId), $this->storePayload())->assertSessionHasErrors('transaction_type_id');

        $otherPatent = $this->makePatent($this->uniqueRef('TXO'));
        $foreignDetail = $this->makeCountryDetail($otherPatent, $this->countryId);

        $this->post(route('patent.transactions.store', $this->patentId), $this->storePayload(['country_detail_id' => $foreignDetail]))
            ->assertRedirect()
            ->assertSessionHas('error', 'Invalid sub-application for this patent.');
    }

    public function test_index_show_and_edit_pages(): void
    {
        $id = $this->transaction(['role_ranks' => json_encode([['role_id' => 1, 'status' => 'F'], ['role_id' => 8, 'status' => 'F']])]);

        $this->get(route('patent.transactions.index', ['patentId' => $this->patentId, 'status' => 'pending']))->assertOk()
            ->assertViewHas('transactions', fn ($transactions) => collect($transactions->items())->contains('id', $id));

        $this->get(route('patent.transactions.show', [$this->patentId, $id]))->assertOk()
            ->assertViewHas('transaction', fn ($transaction) => $transaction->id === $id)
            ->assertViewHas('allClients', fn ($clients) => $clients->contains('id', $this->clientId))
            ->assertViewHas('allSubApplications', fn ($details) => $details->contains('id', $this->detailId))
            ->assertViewHas('subApplication', null);

        $this->get(route('patent.transactions.edit', [$this->patentId, $id]))->assertOk()
            ->assertViewHas('transactionTypes', fn ($types) => $types->contains('id', $this->typeId))
            ->assertViewHas('transaction', fn ($transaction) => count($transaction->approval_sequence) === 2
                && $transaction->approval_sequence[0]['name'] === 'Super Admin'
                && $transaction->approval_sequence[1]['status'] === 'F'
                && $transaction->approval_index === 0);
    }

    public function test_update_with_an_approve_decision_marks_the_role_and_comments(): void
    {
        $roles = [['role_id' => 1, 'status' => 'F'], ['role_id' => 8, 'status' => 'F']];
        $id = $this->transaction(['role_ranks' => json_encode($roles)]);

        $this->put(route('patent.transactions.update', [$this->patentId, $id]), [
            'transaction_type_id' => $this->typeId, 'amount' => 200, 'currency' => 'USD', 'exchange_rate' => 2,
            'status' => 'approved', 'bill_status' => 'billed',
            'decision' => 'approve', 'approval_note' => 'ok', 'role_ranks' => $roles,
        ])->assertRedirect(route('patent.transactions.index', $this->patentId))->assertSessionHas('success');

        $transaction = DB::table('pt_transactions')->find($id);
        $this->assertSame('approved', $transaction->status);
        $this->assertEqualsWithDelta(400.0, (float) $transaction->amount_usd, 0.001);
        $this->assertSame($this->user->id, (int) $transaction->approved_by);
        $ranks = json_decode($transaction->role_ranks, true);
        $this->assertSame('T', $ranks[0]['status']);
        $this->assertSame('F', $ranks[1]['status']);

        $this->assertDatabaseHas('pt_transaction_comments', [
            'transaction_id' => $id, 'status' => 'public', 'comment' => 'approve because :ok', 'added_by' => $this->user->id,
        ]);
    }

    public function test_an_error_in_the_update_preparation_is_not_caught(): void
    {
        // As in the original controller, the decision handling runs before the try/catch: a decision without
        // role_ranks (foreach over null) ends in a 500, not in an error flash — and nothing is saved.
        $id = $this->transaction();
        $before = DB::table('pt_transactions')->where('id', $id)->value('amount');

        $this->put(route('patent.transactions.update', [$this->patentId, $id]), [
            'transaction_type_id' => $this->typeId, 'amount' => 999, 'currency' => 'USD', 'exchange_rate' => 1,
            'status' => 'pending', 'bill_status' => 'billed', 'decision' => 'approve',
        ])->assertStatus(500);

        $this->assertEquals($before, DB::table('pt_transactions')->where('id', $id)->value('amount'));
    }

    public function test_exchange_rate_endpoints(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response(['rates' => ['EUR' => 0.9, 'EGP' => 48.5]])]);

        $this->getJson(route('patent.transactions.currencies'))->assertOk()
            ->assertExactJson(['success' => true, 'base' => 'USD', 'rates' => ['EUR' => 0.9, 'EGP' => 48.5]]);
        $this->getJson(route('patent.transactions.exchange-rate', ['currency' => 'EGP']))->assertOk()
            ->assertExactJson(['success' => true, 'rate' => 48.5, 'currency' => 'EGP']);
        $this->getJson(route('patent.transactions.exchange-rate', ['currency' => 'XYZ']))->assertNotFound()
            ->assertExactJson(['error' => 'Currency not found', 'currency' => 'XYZ']);
        // USD needs no call
        $this->getJson(route('patent.transactions.exchange-rate'))->assertOk()
            ->assertExactJson(['success' => true, 'rate' => 1.0, 'currency' => 'USD']);
    }

    public function test_exchange_rate_endpoints_when_the_api_fails(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response('down', 503)]);

        $this->getJson(route('patent.transactions.currencies'))->assertStatus(500)
            ->assertExactJson(['error' => 'Failed to fetch rates', 'details' => 'down']);
        $this->getJson(route('patent.transactions.exchange-rate', ['currency' => 'EUR']))->assertNotFound()
            ->assertExactJson(['error' => 'Currency not found', 'currency' => 'EUR']);
    }

    public function test_exchange_rate_endpoints_when_the_request_throws(): void
    {
        Http::fake(['open.er-api.com/*' => fn () => throw new ConnectionException('timeout')]);

        $this->getJson(route('patent.transactions.currencies'))->assertStatus(500)
            ->assertExactJson(['error' => 'Server error', 'message' => 'timeout']);
        $this->getJson(route('patent.transactions.exchange-rate', ['currency' => 'EUR']))->assertStatus(500)
            ->assertExactJson(['error' => 'Server error', 'message' => 'timeout']);
    }

    public function test_approve_reject_mark_paid_and_accounting_approve(): void
    {
        $id = $this->transaction();

        $this->post(route('patent.transactions.approve', [$this->patentId, $id]))->assertSessionHas('success');
        $this->assertDatabaseHas('pt_transactions', ['id' => $id, 'status' => 'approved', 'approved_by' => $this->user->id]);

        $this->post(route('patent.transactions.reject', [$this->patentId, $id]))->assertSessionHas('success');
        $this->assertDatabaseHas('pt_transactions', ['id' => $id, 'status' => 'rejected']);

        $this->post(route('patent.transactions.mark-paid', [$this->patentId, $id]))->assertSessionHas('success');
        $this->assertDatabaseHas('pt_transactions', ['id' => $id, 'status' => 'paid', 'bill_status' => 'paid']);

        $this->post(route('patent.transactions.acc_approve', [$this->patentId, $id]))->assertSessionHas('success');
        $this->assertDatabaseHas('pt_transactions', ['id' => $id, 'acc_status' => 'approved', 'acc_approved_by' => $this->user->id]);
    }

    public function test_update_client_assigns_and_clears_the_client(): void
    {
        $id = $this->transaction();
        $route = route('patent.transactions.update-client', [$this->patentId, $id]);

        if (! Schema::hasColumn('pt_transactions', 'target_type')) {
            $this->postJson($route, ['client_id' => $this->clientId])->assertStatus(422);

            return;
        }

        $this->postJson($route, ['client_id' => $this->clientId])->assertOk()
            ->assertJson(['success' => true, 'message' => 'Client updated successfully.'])
            ->assertJsonPath('client.id', $this->clientId);
        $this->assertDatabaseHas('pt_transactions', ['id' => $id, 'target_type' => 'clients', 'target_id' => $this->clientId]);

        $this->postJson($route, ['client_id' => null])->assertOk()->assertJson(['message' => 'Client assignment cleared.']);
        $this->assertDatabaseHas('pt_transactions', ['id' => $id, 'target_type' => null, 'target_id' => null]);

        $this->postJson($route, ['client_id' => $this->client()])
            ->assertStatus(422)->assertJson(['message' => 'Selected client is not associated with this application.']);
    }

    public function test_destroy_deletes_the_transaction(): void
    {
        $id = $this->transaction();

        $this->delete(route('patent.transactions.destroy', [$this->patentId, $id]))
            ->assertRedirect(route('patent.transactions.index', $this->patentId));
        $this->assertDatabaseMissing('pt_transactions', ['id' => $id]);
    }

    public function test_role_pages_and_debug_endpoints(): void
    {
        $id = $this->transaction(['role_ranks' => json_encode([['role_id' => 1, 'status' => 'F']])]);

        $this->get(route('patent.transactions.pending-for-role'))->assertOk()->assertViewHas('transactions');
        $this->get(route('patent.transactions.waiting'))->assertOk()->assertViewHas('transactions');

        // The role-dashboard view links each recent transaction to route patent.tickets.show, which does not
        // exist (P-20), so the page fails as soon as it lists one. Its data is checked through the service.
        $dashboard = app(PatentTransactionService::class)->roleDashboard($this->user->role_id);
        $this->assertSame(['pendingCount', 'waitingCount', 'completedCount', 'overdueCount', 'recentTransactions'], array_keys($dashboard));
        $this->assertGreaterThanOrEqual(1, $dashboard['pendingCount']);
        $this->assertTrue($dashboard['recentTransactions']->contains('id', $id));

        $this->getJson(route('patent.transactions.test-approval', [$this->patentId, $id]))->assertOk()
            ->assertJson(['user_role_id' => 1]);
        $this->get(route('patent.transactions.debug-approval', [$this->patentId, $id]))->assertOk()
            ->assertViewHas('transaction', fn ($transaction) => count($transaction->approval_sequence) === 1);
    }

    public function test_report_pages_and_exports(): void
    {
        $id = $this->transaction(['status' => 'approved', 'transaction_date' => '2026-01-15']);

        $this->get(route('patent.reports.index'))->assertOk();
        $this->get(route('patent.reports.summary'))->assertOk()
            ->assertViewHas('statistics', fn ($statistics) => $statistics['total_transactions'] >= 1);
        $this->get(route('patent.reports.detailed', ['search' => $this->patentRef]))->assertOk()
            ->assertViewHas('transactions', fn ($transactions) => collect($transactions->items())->contains('id', $id))
            ->assertViewHas('isAccountingUser', false);
        $this->get(route('patent.reports.financial'))->assertOk()->assertViewHas('financialStats');
        $this->get(route('patent.reports.patent', $this->patentId))->assertOk()
            ->assertViewHas('patentStats', fn ($stats) => (int) $stats['total_transactions'] === 1)
            ->assertViewHas('transactions', fn ($transactions) => $transactions->contains('id', $id));

        $this->get(route('patent.reports.transaction-analysis'))->assertOk()->assertViewHas('analysis');
        $this->get(route('patent.reports.probability-analysis'))->assertOk()->assertViewHas('probabilities');
        $this->get(route('patent.reports.forecasting'))->assertOk()->assertViewHas('forecasts');

        $csv = $this->get(route('patent.reports.export-csv', ['reportType' => 'detailed', 'search' => $this->patentRef]))->assertOk();
        $this->assertStringStartsWith('text/csv', $csv->headers->get('content-type'));
        $this->get(route('patent.reports.export-pdf', ['reportType' => 'summary']))->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_accounting_users_only_see_approved_transactions(): void
    {
        $approved = $this->transaction(['status' => 'approved']);
        $pending = $this->transaction(['status' => 'pending']);

        $this->actingAs($this->makeUser(['department_id' => 9]))
            ->get(route('patent.reports.detailed', ['search' => $this->patentRef]))->assertOk()
            ->assertViewHas('isAccountingUser', true)
            ->assertViewHas('transactions', fn ($transactions) => collect($transactions->items())->contains('id', $approved)
                && ! collect($transactions->items())->contains('id', $pending));
    }

    private function storePayload(array $overrides = []): array
    {
        return array_merge([
            'transaction_type_id' => $this->typeId, 'aipt_ref' => '', 'country_detail_id' => $this->detailId,
            'amount' => 100, 'currency' => 'EUR', 'exchange_rate' => 1.1,
        ], $overrides);
    }

    private function transaction(array $attributes = []): int
    {
        return (int) DB::table('pt_transactions')->insertGetId(array_merge([
            'reference_no' => $this->uniqueRef('TX'), 'patent_id' => $this->patentId, 'transaction_type_id' => $this->typeId,
            'aipt_ref' => $this->patentRef, 'amount' => 100, 'amount_usd' => 100, 'currency' => 'USD', 'exchange_rate' => 1,
            'status' => 'pending', 'bill_status' => 'not_billed', 'created_by' => $this->user->id,
            'created_at' => now(), 'updated_at' => now(),
        ], $attributes));
    }

    private function transactionType(string $label): int
    {
        return (int) DB::table('actions_type_transactions')->insertGetId([
            'name' => $this->uniqueRef($label), 'role_ranks' => '[]', 'department_id' => 1, 'has_bills' => 0,
        ]);
    }

    private function client(): int
    {
        $typeId = (int) DB::table('pt_client_types')->insertGetId(['type_client_name' => $this->uniqueRef('Type')]);

        return (int) DB::table('pt_clients')->insertGetId([
            'client_name' => $this->uniqueRef('Client'), 'email' => '', 'country_id' => $this->countryId ?? null,
            'type_clients_id' => $typeId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function grantPermissions(User $user): void
    {
        $permissionClass = app(PermissionRegistrar::class)->getPermissionClass();
        foreach (self::PERMISSIONS as $name) {
            $permissionClass::findOrCreate($name, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->givePermissionTo(self::PERMISSIONS);
    }
}
