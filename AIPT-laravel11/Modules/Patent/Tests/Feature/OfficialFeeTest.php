<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Tests\TestCase;

/**
 * Official fee rules pages and APIs, after moving their queries and calculations into OfficialFeeService.
 * Everything runs inside a rolled-back transaction.
 */
class OfficialFeeTest extends TestCase
{
    use RollsBackDatabase;

    private User $user;

    private int $countryId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_official_fee_rules', 'pt_countries', 'users']);
        config(['access_control.enabled' => false]);

        $this->user = $this->makeUser();
        $this->countryId = $this->makeCountry('Feeland');
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        parent::tearDown();
    }

    public function test_official_fee_rule_crud(): void
    {
        $this->get(route('patent.official-fees.index', ['country_id' => $this->countryId]))->assertOk()
            ->assertViewHas('rules')
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $this->countryId));
        $this->get(route('patent.official-fees.create'))->assertOk()->assertViewHas('currencies');

        $this->post(route('patent.official-fees.store'), $this->payload())
            ->assertRedirect(route('patent.official-fees.index'))
            ->assertSessionHas('success');
        $id = $this->ruleId(3);
        $this->assertDatabaseHas('pt_official_fee_rules', [
            'id' => $id, 'currency' => 'USD', 'due_date_month' => 1, 'status' => 'active', 'created_by' => $this->user->id,
        ]);

        // Same country + type + year
        $this->post(route('patent.official-fees.store'), $this->payload())
            ->assertRedirect()->assertSessionHasErrors('fee_year');

        $this->get(route('patent.official-fees.index', ['country_id' => $this->countryId]))->assertOk()
            ->assertViewHas('rules', fn ($rules) => collect($rules->items())->contains('id', $id));
        $this->get(route('patent.official-fees.show', $id))->assertOk()->assertViewHas('rule', fn ($rule) => $rule->id === $id);
        $this->get(route('patent.official-fees.edit', $id))->assertOk()->assertViewHas('rule', fn ($rule) => $rule->id === $id);

        $this->put(route('patent.official-fees.update', $id), $this->payload(['official_fee' => 300]))
            ->assertRedirect(route('patent.official-fees.index'));
        $this->assertDatabaseHas('pt_official_fee_rules', ['id' => $id, 'official_fee' => 300, 'updated_by' => $this->user->id]);

        $this->delete(route('patent.official-fees.destroy', $id))->assertRedirect(route('patent.official-fees.index'));
        $this->assertDatabaseMissing('pt_official_fee_rules', ['id' => $id]);
    }

    public function test_due_date_rules_can_be_applied_to_the_other_years(): void
    {
        $this->post(route('patent.official-fees.store'), $this->payload(['fee_year' => 1]))->assertSessionHas('success');
        $this->post(route('patent.official-fees.store'), $this->payload(['fee_year' => 2]))->assertSessionHas('success');
        $year1 = $this->ruleId(1);
        $year2 = $this->ruleId(2);

        $this->put(route('patent.official-fees.update', $year1), $this->payload([
            'fee_year' => 1, 'due_force_month' => 4, 'apply_due_rules_to_all_years' => 1,
        ]))->assertSessionHas('success', fn ($message) => str_contains($message, 'applied to 1 other year(s)'));

        $this->assertDatabaseHas('pt_official_fee_rules', ['id' => $year1, 'due_date_month' => 4]);
        $this->assertDatabaseHas('pt_official_fee_rules', ['id' => $year2, 'due_date_month' => 4, 'updated_by' => $this->user->id]);
    }

    public function test_rules_for_an_application_single_and_bulk(): void
    {
        $this->post(route('patent.official-fees.store'), $this->payload(['fee_year' => 3]))->assertSessionHas('success');

        $single = $this->getJson(route('patent.official-fees.api.by-country-type', [
            'country_id' => $this->countryId, 'applicant_type' => 'corporate', 'fee_year' => 3, 'filing_date' => '2020-03-15',
        ]))->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath('rules.0.fee_year', 3)
            ->assertJsonPath('rules.0.found', true)
            ->assertJsonPath('rules.0.due_date_source', 'application_dates');
        $this->assertStringStartsWith('2023-', $single->json('rules.0.due_date'));

        $this->getJson(route('patent.official-fees.api.by-country-type', [
            'country_id' => $this->countryId, 'applicant_type' => 'corporate', 'start_year' => 1, 'count' => 3, 'filing_date' => '2020-03-15',
        ]))->assertOk()
            ->assertJsonCount(3, 'years')
            ->assertJsonPath('totals.years_with_rules', 1)
            ->assertJsonPath('totals.years_missing', 2)
            ->assertJsonPath('years.0.found', false);

        $this->getJson(route('patent.official-fees.api.by-country-type', ['applicant_type' => 'corporate']))
            ->assertStatus(422)->assertJson(['success' => false]);
    }

    public function test_due_date_preview_needs_a_sample_date(): void
    {
        $this->postJson(route('patent.official-fees.api.preview-due-dates'), ['fee_year' => 3])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Provide at least one sample date (filing, PCT, priority, grant, publication, etc.).',
            ]);

        $this->postJson(route('patent.official-fees.api.preview-due-dates'), ['fee_year' => 3, 'filing_date' => '2020-03-15'])
            ->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath('years.0.fee_year', 3);
    }

    public function test_penalty_preview(): void
    {
        $this->postJson(route('patent.official-fees.api.preview-penalty'), [
            'official_fee' => 100, 'due_date' => '2026-01-01', 'as_of_date' => '2026-01-10',
        ])->assertOk()->assertJson(['success' => true]);

        // Penalties enabled without tiers: the service rejects the config
        $this->postJson(route('patent.official-fees.api.preview-penalty'), [
            'official_fee' => 100, 'due_date' => '2026-01-01', 'penalty_enabled' => 1,
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->postJson(route('patent.official-fees.api.preview-penalty'), ['due_date' => '2026-01-01'])
            ->assertStatus(422)->assertJson(['success' => false]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'country_id' => $this->countryId, 'applicant_type' => 'corporate', 'fee_year' => 3,
            'official_fee' => 250, 'currency' => 'USD', 'status' => 'active',
        ], $overrides);
    }

    private function ruleId(int $feeYear): int
    {
        return (int) DB::table('pt_official_fee_rules')
            ->where('country_id', $this->countryId)
            ->where('applicant_type', 'corporate')
            ->where('fee_year', $feeYear)
            ->value('id');
    }
}
