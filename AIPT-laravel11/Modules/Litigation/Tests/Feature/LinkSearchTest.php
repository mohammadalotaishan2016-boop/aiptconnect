<?php

namespace Modules\Litigation\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Tests\LitigationTestCase;

/**
 * "Link Related Case" on the case edit page: the related ticket is picked from a search
 * (GET /litigation/cases/link-search/{id}, LinkTargetSearchService) instead of typing its id.
 * The search looks in the chosen department by AIPT ref or name and answers in Select2's {results, pagination} shape.
 * Follow-up (SCRUM-105): the edit page opens for every case, sync() refuses a case linked to itself, and the link card
 * shows the linked ticket.
 */
class LinkSearchTest extends LitigationTestCase
{
    /** part of every ref / name created here, so rows already in the database never match */
    private string $marker;

    private LiCases $case;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marker = 'LS' . uniqid();
        $this->case = LiCases::factory()->create();
        $this->actingAs($this->userWith('litigation-cases-sync'));
    }

    public function test_each_department_is_searched_by_ref_and_by_name(): void
    {
        foreach ([1, 2, 3, 4] as $type) {
            $byRef = $this->makeTicket($type, "{$this->marker}-R{$type}", 'Plain');
            $other = 'X' . uniqid();
            $byName = $this->makeTicket($type, $other, "{$this->marker} name {$type}");

            $this->search($type, $this->marker)
                ->assertOk()
                ->assertExactJson([
                    'results' => [
                        ['id' => $byName, 'text' => "{$other} - {$this->marker} name {$type}"],
                        ['id' => $byRef, 'text' => "{$this->marker}-R{$type} - Plain"],
                    ],
                    'pagination' => ['more' => false],
                ]);
        }
    }

    public function test_a_case_is_not_offered_as_a_link_to_itself(): void
    {
        $first = LiCases::factory()->create(['aiptref' => "{$this->marker}-1"]);
        $second = LiCases::factory()->create(['aiptref' => "{$this->marker}-2"]);

        $this->search(4, $this->marker, $first->id)->assertJsonPath('results.*.id', [$second->id]);
        $this->search(4, $this->marker, $second->id)->assertJsonPath('results.*.id', [$first->id]);
    }

    public function test_deleted_trademarks_and_cases_are_not_offered(): void
    {
        $trademark = $this->makeTicket(2, "{$this->marker}-TM", 'Deleted');
        $case = $this->makeTicket(4, "{$this->marker}-LI", 'Deleted');
        DB::table('trade_mark_tickets')->where('id', $trademark)->update(['deleted_at' => now()]);
        DB::table('li_cases')->where('id', $case)->update(['deleted_at' => now()]);

        $this->search(2, $this->marker)->assertJsonPath('results', []);
        $this->search(4, $this->marker)->assertJsonPath('results', []);
    }

    public function test_a_ticket_without_a_name_or_ref_shows_what_it_has(): void
    {
        $refOnly = $this->makeTicket(3, "{$this->marker}-F", null);
        $nameOnly = $this->makeTicket(3, null, "{$this->marker} applicant");

        $this->search(3, $this->marker)->assertJsonPath('results', [
            ['id' => $nameOnly, 'text' => "{$this->marker} applicant"],
            ['id' => $refOnly, 'text' => "{$this->marker}-F"],
        ]);

        // nothing to show: the id, so the option is never blank
        $empty = $this->makeTicket(3, null, null);
        $this->search(3, '')->assertJsonPath('results.0', ['id' => $empty, 'text' => "#{$empty}"]);
    }

    public function test_results_come_20_per_page(): void
    {
        $ids = [];
        for ($i = 1; $i <= 21; $i++) {
            $ids[] = $this->makeTicket(2, "{$this->marker}-{$i}", 'Paged');
        }

        $this->search(2, $this->marker)
            ->assertJsonCount(20, 'results')
            ->assertJsonPath('pagination.more', true);

        $this->search(2, $this->marker, null, 2)
            ->assertJsonPath('results.*.id', [$ids[0]])
            ->assertJsonPath('pagination.more', false);
    }

    public function test_the_department_is_required_and_must_be_1_to_4(): void
    {
        $url = route('litigation.cases.link-search', $this->case->id);

        $this->getJson($url . '?q=abc')->assertJsonValidationErrors(['type']);
        $this->getJson($url . '?type=5&q=abc')->assertJsonValidationErrors(['type']);
        $this->getJson($url . '?type=2&q=' . str_repeat('a', 101))->assertJsonValidationErrors(['q']);
        $this->getJson($url . '?type=2&q=abc&page=0')->assertJsonValidationErrors(['page']);
    }

    public function test_the_search_needs_the_sync_permission(): void
    {
        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->getJson(route('litigation.cases.link-search', $this->case->id) . '?type=2&q=abc')
            ->assertForbidden();
    }

    public function test_a_ticket_picked_from_the_search_is_saved_by_sync(): void
    {
        $this->makeTicket(2, "{$this->marker}-PICK", 'Picked');
        $picked = $this->search(2, "{$this->marker}-PICK")->json('results.0.id');

        $edit = route('litigation.cases.edit', $this->case->id);
        $this->from($edit)
            ->post(route('litigation.cases.sync', $this->case->id), ['link' => $picked, 'type' => 2])
            ->assertRedirect($edit)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('li_cases_ids', ['case_id' => $this->case->id, 'id_tkt' => $picked, 'type' => 2]);
    }

    public function test_the_edit_page_has_the_search_select_instead_of_the_id_box(): void
    {
        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->get(route('litigation.cases.edit', $this->case->id))
            ->assertOk()
            ->assertSee('<select class="form-control" id="link" name="link" required disabled', false)
            ->assertSee(json_encode(route('litigation.cases.link-search', $this->case->id)), false)
            ->assertDontSee('placeholder="Enter case ID"', false);
    }

    /** before: edit() took the trademark whose id equals the case id and the view called isNotEmpty() on that one row */
    public function test_the_edit_page_opens_when_a_trademark_has_the_same_id_as_the_case(): void
    {
        if (!DB::table('trade_mark_tickets')->where('id', $this->case->id)->exists()) {
            DB::table('trade_mark_tickets')->insert([
                'id' => $this->case->id, 'TKT_Type' => 1, 'aiptref' => "{$this->marker}-SAME", 'trademark_name' => 'Same id',
                'assigned_to' => null, 'created_at' => now(),
            ]);
        }

        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->get(route('litigation.cases.edit', $this->case->id))
            ->assertOk();
    }

    public function test_the_opponent_modal_lists_the_trademarks_linked_to_the_case(): void
    {
        $linked = $this->makeTicket(2, "{$this->marker}-LINKED", 'Linked mark');
        $this->makeTicket(2, "{$this->marker}-OTHER", 'Other mark');
        $this->link(2, $linked);

        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->get(route('litigation.cases.edit', $this->case->id))
            ->assertOk()
            ->assertSee("Linked mark ({$this->marker}-LINKED)", false)
            ->assertDontSee("Other mark ({$this->marker}-OTHER)", false);
    }

    public function test_a_case_cannot_be_linked_to_itself(): void
    {
        $edit = route('litigation.cases.edit', $this->case->id);

        $this->from($edit)
            ->post(route('litigation.cases.sync', $this->case->id), ['link' => $this->case->id, 'type' => 4])
            ->assertRedirect($edit)
            ->assertSessionHas('error', 'A case cannot be linked to itself');

        $this->assertDatabaseMissing('li_cases_ids', ['case_id' => $this->case->id, 'id_tkt' => $this->case->id, 'type' => 4]);
    }

    public function test_the_link_card_shows_the_linked_ticket(): void
    {
        $linked = $this->makeTicket(2, "{$this->marker}-CARD", 'Card mark');
        $this->link(2, $linked);

        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->get(route('litigation.cases.edit', $this->case->id))
            ->assertOk()
            ->assertSee("{$this->marker}-CARD - Card mark", false);
    }

    /** before: the Request argument had a default, so Laravel never injected it and related_trademark_id was dropped */
    public function test_syncing_an_opponent_saves_the_picked_related_trademark(): void
    {
        $trademark = $this->makeTicket(2, "{$this->marker}-REL", 'Related mark');
        $this->link(2, $trademark);
        $opponent = DB::table('li_opponent_trademarks')->insertGetId([
            'opponent_name' => "{$this->marker} opponent", 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->postJson(route('litigation.cases.sync-opponent-trademark', [$this->case->id, $opponent]), ['related_trademark_id' => $trademark])
            ->assertOk()
            ->assertJson(['success' => true, 'related_trademark_id' => $trademark]);

        $this->assertDatabaseHas('li_opponent_trademarks', [
            'id' => $opponent, 'case_id' => $this->case->id, 'related_trademark_id' => $trademark,
        ]);
    }

    public function test_the_link_card_falls_back_when_the_linked_ticket_is_deleted(): void
    {
        $linked = $this->makeTicket(2, "{$this->marker}-GONE", 'Gone mark');
        $this->link(2, $linked);
        DB::table('trade_mark_tickets')->where('id', $linked)->update(['deleted_at' => now()]);

        $this->actingAs($this->userWith('litigation-cases-edit'))
            ->get(route('litigation.cases.edit', $this->case->id))
            ->assertOk()
            ->assertDontSee("{$this->marker}-GONE - Gone mark", false)
            ->assertSee('Open linked case details', false);
    }

    private function link(int $type, int $ticketId): void
    {
        DB::table('li_cases_ids')->insert([
            'case_id' => $this->case->id, 'id_tkt' => $ticketId, 'type' => $type, 'created_at' => now(),
        ]);
    }

    private function search(int $type, string $term, ?int $caseId = null, int $page = 1): TestResponse
    {
        return $this->getJson(route('litigation.cases.link-search', $caseId ?? $this->case->id)
            . '?' . http_build_query(['type' => $type, 'q' => $term, 'page' => $page]));
    }

    /** a ticket of the given department (li_cases_ids.type) with the two columns the search reads */
    private function makeTicket(int $type, ?string $ref, ?string $name): int
    {
        return match ($type) {
            1 => DB::table('pt_patent_tkts')->insertGetId([
                'aipt_ref' => $ref, 'application_title' => $name ?? '', 'route' => 'PCT', 'application_status' => 'Active',
                'created_at' => now(), 'updated_at' => now(),
            ]),
            2 => DB::table('trade_mark_tickets')->insertGetId([
                'TKT_Type' => 1, 'aiptref' => $ref, 'trademark_name' => $name ?? '', 'assigned_to' => null, 'created_at' => now(),
            ]),
            3 => DB::table('tmw_drafts')->insertGetId([
                'filing_no' => $ref, 'Applicant' => $name, 'class' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]),
            4 => LiCases::factory()->create(['aiptref' => $ref, 'title' => $name])->id,
        };
    }
}
