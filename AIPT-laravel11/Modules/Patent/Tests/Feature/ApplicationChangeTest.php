<?php

namespace Modules\Patent\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use Tests\TestCase;

/**
 * ApplicationChangeController::changeDetails, after moving its try/catch into ApplicationChangeService::tryChangeDetails.
 *
 * Read-only on pt_application_changes: that table is MyISAM in `aipt`, so a new row would
 * survive the test transaction. The test reads an existing change instead. Only the test user is written (rolled back).
 */
class ApplicationChangeTest extends TestCase
{
    use RollsBackDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_application_changes', 'users']);
        config(['access_control.enabled' => false]);

        $this->actingAs($this->makeUser())->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        parent::tearDown();
    }

    public function test_change_details_of_an_existing_change(): void
    {
        $change = DB::table('pt_application_changes')->where('id', '>', 0)->whereNotNull('changed_at')->orderBy('id')->first();
        if (! $change) {
            $this->markTestSkipped('No existing change with an id to read.');
        }

        $this->getJson(route('patent.changes.details', $change->id))->assertOk()
            ->assertJson(['success' => true, 'data' => [
                'id' => $change->id,
                'change_type' => $change->change_type,
                'field_name' => $change->field_name,
                'changed_at' => date('Y-m-d H:i:s', strtotime($change->changed_at)),
            ]])
            ->assertJsonStructure(['data' => ['section', 'old_value', 'new_value', 'severity', 'description', 'metadata', 'changed_by', 'ip_address', 'user_agent']]);
    }

    public function test_a_missing_change_is_a_404_with_the_error(): void
    {
        $response = $this->getJson(route('patent.changes.details', 999999999))->assertNotFound()->assertJson(['success' => false]);
        $this->assertStringStartsWith('Change not found or error occurred: ', $response->json('message'));

        // The original findOrFail($changeId) had no int type: a non-numeric id is a 404 too, not a 500.
        $this->getJson(route('patent.changes.details', 'abc'))->assertNotFound()->assertJson(['success' => false]);
    }
}
