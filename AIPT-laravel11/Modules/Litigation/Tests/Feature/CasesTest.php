<?php

namespace Modules\Litigation\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Litigation\Entities\LiCaseNote;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiClient;
use Modules\Litigation\Entities\LiCountry;
use Modules\Litigation\Entities\LiCourtHearing;
use Modules\Litigation\Entities\LiDocument;
use Modules\Litigation\Tests\LitigationTestCase;

class CasesTest extends LitigationTestCase
{
    public function test_index_lists_cases(): void
    {
        LiCases::factory()->create(['title' => 'Acme v. Example']);

        $this->actingAs($this->userWith('litigation-cases-list'))
            ->get(route('litigation.cases.index'))
            ->assertOk()
            ->assertSee('Acme v. Example');
    }

    public function test_index_needs_permission(): void
    {
        $this->actingAs($this->userWith())
            ->get(route('litigation.cases.index'))
            ->assertForbidden();
    }

    public function test_create_page_loads(): void
    {
        $this->actingAs($this->userWith('litigation-cases-create'))
            ->get(route('litigation.cases.create'))
            ->assertOk();
    }

    public function test_store_creates_the_case_with_a_note_and_an_audit_entry(): void
    {
        $user = $this->userWith('litigation-cases-create');
        $client = LiClient::factory()->create();
        $country = LiCountry::factory()->create();

        $this->actingAs($user)
            ->post(route('litigation.cases.store'), [
                'aiptref' => 'LIT-STORE-1',
                'type' => 4,
                'Title' => 'Store Case',
                'Case_Number' => 'CN-1',
                'client' => $client->id,
                'country' => $country->id,
            ])
            ->assertRedirect(route('litigation.cases.index'))
            ->assertSessionHas('success');

        $case = LiCases::where('aiptref', 'LIT-STORE-1')->firstOrFail();
        $this->assertSame('Store Case', $case->title);
        $this->assertSame($client->id, (int) $case->client_id);
        $this->assertSame($user->id, (int) $case->added_by);
        $this->assertSame('Open', $case->status);
        $this->assertDatabaseHas('li_case_note', ['case_id' => $case->id, 'added_by' => $user->id]);
        $this->assertDatabaseHas('li_case_audit_logs', ['case_id' => $case->id, 'action' => 'created']);
    }

    public function test_case_created_note_shows_in_the_notes_list_when_an_attorney_is_assigned(): void
    {
        $user = $this->userWith('litigation-cases-create', 'litigation-notes-list');
        $attorney = $this->userWith();

        $this->actingAs($user)
            ->post(route('litigation.cases.store'), [
                'aiptref' => 'LIT-NOTE-1',
                'type' => 4,
                'Title' => 'Assigned Case',
                'assign' => $attorney->id,
            ])
            ->assertSessionHasNoErrors();

        $case = LiCases::where('aiptref', 'LIT-NOTE-1')->firstOrFail();
        $this->assertSame($attorney->id, (int) $case->attorney_id);

        $note = DB::table('li_case_note')->where('case_id', $case->id)->first();
        $this->assertNotNull($note);
        $this->assertNull($note->deleted_at);

        $this->get(route('litigation.notes.index', $case->id))
            ->assertOk()
            ->assertSee('the case created at');
    }

    public function test_store_validates_required_fields(): void
    {
        $this->actingAs($this->userWith('litigation-cases-create'))
            ->post(route('litigation.cases.store'), ['type' => 9, 'Title' => 'Invalid'])
            ->assertSessionHasErrors(['aiptref', 'type']);

        $this->assertDatabaseMissing('li_cases', ['title' => 'Invalid']);
    }

    public function test_store_needs_permission(): void
    {
        $this->actingAs($this->userWith('litigation-cases-list'))
            ->post(route('litigation.cases.store'), ['aiptref' => 'LIT-NOPE', 'type' => 4])
            ->assertForbidden();

        $this->assertDatabaseMissing('li_cases', ['aiptref' => 'LIT-NOPE']);
    }

    public function test_store_with_trademark_creates_and_links_the_trademark(): void
    {
        $client = LiClient::factory()->create();

        $this->actingAs($this->userWith('litigation-cases-create'))
            ->post(route('litigation.cases.store'), [
                'aiptref' => 'LIT-TM-1',
                'type' => 4,
                'Title' => 'Outside trademark case',
                'is_outside_trademark_case' => '1',
                'has_trademark_data' => '1',
                'trademark_aiptref' => 'TM-LIT-1',
                'trademark_name' => 'SAMPLEMARK',
                'trademark_existing_client_id' => $client->id,
                'trademark_logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertRedirect(route('litigation.cases.index'))
            ->assertSessionHasNoErrors();

        $case = LiCases::where('aiptref', 'LIT-TM-1')->firstOrFail();
        $trademark = DB::table('trade_mark_tickets')->where('aiptref', 'TM-LIT-1')->first();
        $this->assertNotNull($trademark);
        $this->assertSame('SAMPLEMARK', $trademark->trademark_name);
        $this->assertDatabaseHas('li_cases_ids', ['case_id' => $case->id, 'id_tkt' => $trademark->id, 'type' => 2]);
        $this->assertFileExists(public_path('TradeMarksLogo/' . $trademark->img_paths));
        // The case takes the trademark's client when none was picked on the case itself.
        $this->assertSame($client->id, (int) $case->client_id);
    }

    public function test_store_with_trademark_but_no_logo_rolls_everything_back(): void
    {
        $client = LiClient::factory()->create();

        $this->actingAs($this->userWith('litigation-cases-create'))
            ->post(route('litigation.cases.store'), [
                'aiptref' => 'LIT-TM-2',
                'type' => 4,
                'is_outside_trademark_case' => '1',
                'has_trademark_data' => '1',
                'trademark_aiptref' => 'TM-LIT-2',
                'trademark_name' => 'NOLOGO',
                'trademark_existing_client_id' => $client->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('li_cases', ['aiptref' => 'LIT-TM-2']);
        $this->assertDatabaseMissing('trade_mark_tickets', ['aiptref' => 'TM-LIT-2']);
    }

    public function test_edit_page_loads(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->get(route('litigation.cases.edit', $case->id))
            ->assertOk();
    }

    /**
     * The case pages do not touch the memory limit: index and edit used to ini_set('memory_limit', '2048M').
     * The app already sets 2048M on boot (AppServiceProvider), so the limit is changed here, after boot, to a value
     * the old code would overwrite. Tests run in the PHP process that serves the request, so the change stays visible.
     */
    public function test_index_and_edit_keep_the_memory_limit(): void
    {
        $before = ini_get('memory_limit');
        $case = LiCases::factory()->create();
        ini_set('memory_limit', '1536M');

        try {
            $this->actingAs($this->userWith('litigation-cases-list'))
                ->get(route('litigation.cases.index'))
                ->assertOk();
            $this->assertSame('1536M', ini_get('memory_limit'), 'cases index changed the memory limit');

            $this->actingAs($this->userWith('litigation-cases-edit'))
                ->get(route('litigation.cases.edit', $case->id))
                ->assertOk();
            $this->assertSame('1536M', ini_get('memory_limit'), 'cases edit changed the memory limit');
        } finally {
            ini_set('memory_limit', $before);
        }
    }

    public function test_edit_needs_permission(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-cases-list'))
            ->get(route('litigation.cases.edit', $case->id))
            ->assertForbidden();
    }

    public function test_update_saves_changes_and_writes_note_and_audit(): void
    {
        $case = LiCases::factory()->create(['title' => 'Before']);
        $user = $this->userWith('litigation-cases-edit');

        $this->actingAs($user)
            ->put(route('litigation.cases.update', $case->id), $this->updatePayload($case, ['Title' => 'After']))
            ->assertRedirect(route('litigation.cases.index'));

        $this->assertDatabaseHas('li_cases', ['id' => $case->id, 'title' => 'After']);
        $this->assertDatabaseHas('li_case_note', ['case_id' => $case->id, 'note' => 'case updated', 'added_by' => $user->id]);
        $this->assertDatabaseHas('li_case_audit_logs', ['case_id' => $case->id, 'action' => 'updated']);
    }

    public function test_update_assigns_the_chosen_attorney(): void
    {
        $case = LiCases::factory()->create();
        $attorney = $this->userWith();

        // The edit form's attorney select is named "assigned".
        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->put(route('litigation.cases.update', $case->id), $this->updatePayload($case, ['assigned' => $attorney->id]))
            ->assertRedirect(route('litigation.cases.index'));

        $this->assertDatabaseHas('li_cases', ['id' => $case->id, 'attorney_id' => $attorney->id]);
    }

    public function test_update_keeps_the_original_created_at(): void
    {
        $case = LiCases::factory()->create(['created_at' => '2024-01-15 09:00:00']);

        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->put(route('litigation.cases.update', $case->id), $this->updatePayload($case, ['Title' => 'Edited']))
            ->assertRedirect(route('litigation.cases.index'));

        $this->assertDatabaseHas('li_cases', ['id' => $case->id, 'title' => 'Edited', 'created_at' => '2024-01-15 09:00:00']);
    }

    public function test_update_of_a_missing_case_is_404(): void
    {
        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->put(route('litigation.cases.update', 999999999), ['aiptref' => 'X', 'type' => 4])
            ->assertNotFound();
    }

    public function test_update_needs_permission(): void
    {
        $case = LiCases::factory()->create(['title' => 'Untouched']);

        $this->actingAs($this->userWith('litigation-cases-list'))
            ->put(route('litigation.cases.update', $case->id), $this->updatePayload($case, ['Title' => 'Changed']))
            ->assertForbidden();

        $this->assertDatabaseHas('li_cases', ['id' => $case->id, 'title' => 'Untouched']);
    }

    public function test_destroy_case_removes_the_case_and_its_records(): void
    {
        $case = LiCases::factory()->create();
        LiCaseNote::factory()->create(['case_id' => $case->id]);
        LiDocument::factory()->create(['case_id' => $case->id]);
        LiCourtHearing::factory()->create(['case_id' => $case->id]);

        $this->actingAs($this->userWith('litigation-cases-delete'))
            ->delete(route('litigation.cases.destroy', $case->id))
            ->assertRedirect(route('litigation.cases.index'));

        $this->assertSoftDeleted('li_cases', ['id' => $case->id]);
        $this->assertDatabaseHas('li_case_note', ['case_id' => $case->id]);
        $this->assertDatabaseHas('li_documents', ['case_id' => $case->id]);
        $this->assertDatabaseHas('li_court_hearings', ['case_id' => $case->id]);
    }

    public function test_destroy_case_needs_permission(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->delete(route('litigation.cases.destroy', $case->id))
            ->assertForbidden();

        $this->assertDatabaseHas('li_cases', ['id' => $case->id]);
    }

    public function test_audit_logs_endpoint_returns_the_case_history(): void
    {
        $case = LiCases::factory()->create();
        DB::table('li_case_audit_logs')->insert([
            'case_id' => $case->id, 'user_id' => $this->userWith()->id, 'action' => 'updated',
            'description' => 'Title changed', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->userWith('litigation-cases-audit-logs'))
            ->getJson(route('litigation.cases.audit-logs', $case->id))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('logs.0.description', 'Title changed');
    }

    public function test_audit_logs_need_permission(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-cases-list'))
            ->getJson(route('litigation.cases.audit-logs', $case->id))
            ->assertForbidden();
    }

    public function test_sync_links_a_ticket_to_the_case(): void
    {
        $case = LiCases::factory()->create();
        DB::table('trade_mark_tickets')->insert([
            'id' => 12345, 'TKT_Type' => 1, 'aiptref' => 'T-LI-' . uniqid(), 'trademark_name' => 'Linked',
            'assigned_to' => null, 'created_at' => now(),
        ]);

        $this->actingAs($this->userWith('litigation-cases-sync'))
            ->post(route('litigation.cases.sync', $case->id), ['link' => 12345, 'type' => 2])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('li_cases_ids', ['case_id' => $case->id, 'id_tkt' => 12345, 'type' => 2]);
    }

    public function test_sync_needs_permission(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->post(route('litigation.cases.sync', $case->id), ['link' => 12345, 'type' => 2])
            ->assertForbidden();
    }

    /** The fields the edit form submits, with the case's current values (the date input is type="date"). */
    private function updatePayload(LiCases $case, array $overrides = []): array
    {
        return array_merge([
            'aiptref' => $case->aiptref,
            'type' => $case->department,
            'Case_Number' => $case->case_number,
            'Title' => $case->title,
            'procedure_id' => $case->procedure_id,
            'next_procedure_date' => \Carbon\Carbon::parse($case->next_procedure_date)->format('Y-m-d'),
        ], $overrides);
    }
}
