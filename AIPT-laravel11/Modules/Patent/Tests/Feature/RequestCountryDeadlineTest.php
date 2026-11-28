<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Patent requests + country deadlines pages after moving their queries into services.
 * Everything runs inside a transaction that is rolled back.
 */
class RequestCountryDeadlineTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['pt_requests', 'pt_patent_tkts', 'pt_country_deadlines', 'pt_countries', 'pt_methodes', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} missing — the testing DB needs the Patent schema.");
            }
        }

        DB::beginTransaction();
        // RestrictAccess (IP allow-list) is not part of what these tests check.
        config(['access_control.enabled' => false]);
        $this->user = User::find(DB::table('users')->insertGetId([
            'name' => 'Requests Tester', 'username' => 'req_' . uniqid(), 'gender' => 'male',
            'email' => 'req_' . uniqid() . '@example.test', 'password' => bcrypt('secret'),
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]));
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    public function test_requests_crud(): void
    {
        $applicationId = (int) DB::table('pt_patent_tkts')->insertGetId([
            'application_title' => 'Request test', 'aipt_ref' => 'REQ-P', 'application_status' => 'Active', 'route' => 'PCT',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('patent.requests.create'))->assertOk()
            ->assertViewHas('applications', fn ($applications) => $applications->contains('aipt_ref', 'REQ-P'));

        $this->post(route('patent.requests.store'), [
            'type' => 'Inquiry', 'name' => 'Client A', 'email' => 'a@example.test', 'phone' => '123',
            'subject' => 'Status check', 'message' => 'Any news?', 'id_type' => $applicationId,
        ])->assertRedirect(route('patent.requests.index'));

        $id = DB::table('pt_requests')->where('subject', 'Status check')->where('added_by', $this->user->id)->value('id');
        $this->assertNotNull($id);
        $this->assertDatabaseHas('pt_requests', [
            'id' => $id, 'answred' => 0, 'response' => '', 'table_type' => 'pt_patent_tkts', 'table_id' => $applicationId,
        ]);

        $this->get(route('patent.requests.index'))->assertOk()
            ->assertViewHas('applications', fn ($applications) => $applications->contains('id', $applicationId))
            ->assertViewHas('requests', fn ($requests) => $requests->contains(fn ($r) => $r->id == $id && $r->aipt_ref === 'REQ-P'));

        $this->get(route('patent.requests.edit', $id))->assertOk()
            ->assertViewHas('requestItem', fn ($item) => $item->id == $id && $item->aipt_ref === 'REQ-P');

        $this->put(route('patent.requests.update', $id), [
            'answred' => 1, 'name' => 'Client A', 'email' => 'a@example.test', 'phone' => '123',
            'subject' => 'Status check', 'message' => 'Any news?', 'response' => 'Filed.', 'id_type' => $applicationId,
        ])->assertRedirect(route('patent.requests.index'));
        $this->assertDatabaseHas('pt_requests', [
            'id' => $id, 'answred' => 1, 'response' => 'Filed.', 'handeled_by' => $this->user->id,
        ]);

        $this->delete(route('patent.requests.destroy', $id))->assertRedirect(route('patent.requests.index'));
        $this->assertDatabaseMissing('pt_requests', ['id' => $id]);
    }

    public function test_country_deadlines_list_and_update(): void
    {
        $countryId = (int) DB::table('pt_countries')->insertGetId(['name' => 'Deadlineland', 'code' => 'DL']);
        $methodeId = (int) DB::table('pt_methodes')->insertGetId(['methode_name' => 'Examination', 'table_type' => 'pt_design_tkts']);
        $deadlineId = (int) DB::table('pt_country_deadlines')->insertGetId([
            'country_id' => $countryId, 'methode_id' => $methodeId, 'deadline_value' => '30 days',
        ]);

        $this->get(route('patent.country_deadlines.index'))->assertOk()
            ->assertViewHas('countries', fn ($countries) => $countries->contains('id', $countryId))
            ->assertViewHas('statuses', fn ($statuses) => $statuses->contains('id', $methodeId));

        $filters = ['country_id' => $countryId, 'status_id' => $methodeId, 'table_type' => 'pt_design_tkts'];
        $this->getJson(route('patent.country_deadlines.data', $filters))->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'deadline_value' => '30 days', 'country_name' => 'Deadlineland', 'methode_name' => 'Examination',
                'table_type_display' => 'Designs',
            ]);

        $this->getJson(route('patent.country_deadlines.data', ['country_id' => $countryId, 'table_type' => 'pt_patent_tkts']))
            ->assertOk()->assertJsonCount(0);

        $this->postJson(route('patent.country_deadlines.update'), ['id' => $deadlineId, 'deadline_value' => '60 days'])
            ->assertOk()->assertJson(['message' => 'Deadline updated successfully']);
        $this->assertDatabaseHas('pt_country_deadlines', ['id' => $deadlineId, 'deadline_value' => '60 days']);
        // As in the original updateDeadline(): only deadline_value is written (updated_at stays as it was).
        $this->assertNull(DB::table('pt_country_deadlines')->where('id', $deadlineId)->value('updated_at'));

        $this->postJson(route('patent.country_deadlines.update'), ['id' => $deadlineId])->assertStatus(422);
    }
}
