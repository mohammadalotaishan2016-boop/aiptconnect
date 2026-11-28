<?php

namespace Modules\Litigation\Tests\Feature;

use Modules\Litigation\Entities\LiCaseNote;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Tests\LitigationTestCase;

class NotesTest extends LitigationTestCase
{
    public function test_index_lists_only_active_notes(): void
    {
        $case = LiCases::factory()->create();
        LiCaseNote::factory()->create(['note' => 'visible note', 'case_id' => $case->id]);
        LiCaseNote::factory()->deleted()->create(['note' => 'deleted note', 'case_id' => $case->id]);

        $this->actingAs($this->userWith('litigation-notes-list'))
            ->get(route('litigation.notes.index', $case->id))
            ->assertOk()
            ->assertSee('visible note')
            ->assertDontSee('deleted note');
    }

    public function test_index_needs_permission(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith())
            ->get(route('litigation.notes.index', $case->id))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $case = LiCases::factory()->create();

        $this->get(route('litigation.notes.index', $case->id))->assertRedirect();
    }

    public function test_store_adds_a_note(): void
    {
        $case = LiCases::factory()->create();
        $user = $this->userWith('litigation-notes-create');

        $this->actingAs($user)
            ->post(route('litigation.notes.store'), ['id' => $case->id, 'comment' => 'hearing moved'])
            ->assertRedirect(route('litigation.notes.index', ['id' => $case->id]));

        $this->assertDatabaseHas('li_case_note', [
            'case_id' => $case->id, 'note' => 'hearing moved', 'added_by' => $user->id, 'deleted_at' => null,
        ]);
    }

    public function test_store_needs_permission(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-notes-list'))
            ->post(route('litigation.notes.store'), ['id' => $case->id, 'comment' => 'nope'])
            ->assertForbidden();

        $this->assertDatabaseMissing('li_case_note', ['case_id' => $case->id, 'note' => 'nope']);
    }

    public function test_delete_soft_deletes_and_records_who(): void
    {
        $note = LiCaseNote::factory()->create();
        $user = $this->userWith('litigation-notes-delete');

        $this->actingAs($user)
            ->delete(route('litigation.notes.delete', $note->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSoftDeleted('li_case_note', ['id' => $note->id, 'deleted_by' => $user->id]);
    }

    public function test_delete_needs_delete_permission_not_edit(): void
    {
        $note = LiCaseNote::factory()->create();

        $this->actingAs($this->userWith('litigation-notes-edit'))
            ->delete(route('litigation.notes.delete', $note->id))
            ->assertForbidden();

        $this->assertDatabaseHas('li_case_note', ['id' => $note->id, 'deleted_at' => null]);
    }

    public function test_restore_brings_a_note_back(): void
    {
        $note = LiCaseNote::factory()->deleted()->create();

        $this->actingAs($this->userWith('litigation-notes-restore'))
            ->post(route('litigation.notes.restore', $note->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('li_case_note', ['id' => $note->id, 'deleted_at' => null, 'deleted_by' => null]);
    }

    public function test_restore_needs_permission(): void
    {
        $note = LiCaseNote::factory()->deleted()->create();

        $this->actingAs($this->userWith('litigation-notes-delete', 'litigation-notes-deleted-list'))
            ->post(route('litigation.notes.restore', $note->id))
            ->assertForbidden();

        $this->assertSoftDeleted('li_case_note', ['id' => $note->id]);
    }

    public function test_deleted_list_and_buttons_follow_permissions(): void
    {
        $case = LiCases::factory()->create();
        LiCaseNote::factory()->create(['case_id' => $case->id]);
        LiCaseNote::factory()->deleted()->create(['case_id' => $case->id, 'note' => 'in the bin']);
        $url = route('litigation.notes.index', $case->id);

        $this->actingAs($this->userWith('litigation-notes-list'))->get($url)
            ->assertDontSee('Deleted Notes')->assertDontSee('in the bin')->assertDontSee('/notes/delete/', false);

        $this->actingAs($this->userWith('litigation-notes-list', 'litigation-notes-delete'))->get($url)
            ->assertSee('/notes/delete/', false)->assertDontSee('Deleted Notes');

        $this->actingAs($this->userWith('litigation-notes-list', 'litigation-notes-deleted-list'))->get($url)
            ->assertSee('Deleted Notes')->assertSee('in the bin')->assertDontSee('/notes/restore/', false);

        $this->actingAs($this->userWith('litigation-notes-list', 'litigation-notes-deleted-list', 'litigation-notes-restore'))->get($url)
            ->assertSee('/notes/restore/', false);
    }
}
