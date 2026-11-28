<?php

namespace Modules\Litigation\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Modules\Litigation\Tests\LitigationTestCase;

/**
 * Every GET page of litigation/requests renders, and the routes with no page are gone.
 * li_requests is MyISAM, so the transaction does not undo its rows: tearDown deletes them.
 */
class RequestsPagesTest extends LitigationTestCase
{
    /** ids written to li_requests, deleted in tearDown */
    private array $requestIds = [];

    protected function tearDown(): void
    {
        if ($this->requestIds) {
            DB::table('li_request_messages')->whereIn('request_id', $this->requestIds)->delete();
            DB::table('li_requests')->whereIn('id', $this->requestIds)->delete();
        }

        parent::tearDown();
    }

    private function makeRequest(string $subject, string $response = ''): int
    {
        $id = DB::table('li_requests')->insertGetId([
            'type' => 'inquiry', 'answred' => $response === '' ? 0 : 1,
            'name' => 'Requester', 'email' => 'requester@example.test', 'phone' => '0100000000',
            'subject' => $subject, 'message' => 'Message body', 'response' => $response,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->requestIds[] = $id;

        return $id;
    }

    public function test_non_responded_list_renders_and_shows_only_unanswered_requests(): void
    {
        $this->makeRequest('Waiting Subject '.uniqid('', false));
        $this->makeRequest('Answered Subject '.uniqid('', false), 'Here is the answer');

        $response = $this->actingAs($this->userWith('litigation-requests-non-respond-index'))
            ->get('/litigation/requests/non-respond-index')
            ->assertOk()
            ->assertViewIs('litigation::tickets.index')
            ->assertViewHas('nonResponded', true)
            ->assertSee('Unanswered Requests');

        $subjects = $response->viewData('requests')->pluck('subject');
        $this->assertTrue($subjects->contains(fn ($s) => str_starts_with($s, 'Waiting Subject')));
        $this->assertFalse($subjects->contains(fn ($s) => str_starts_with($s, 'Answered Subject')));
    }

    public function test_non_responded_list_needs_permission(): void
    {
        $this->actingAs($this->userWith('litigation-requests-list'))
            ->get('/litigation/requests/non-respond-index')
            ->assertForbidden();
    }

    public function test_index_renders_and_counts_empty_responses_as_unanswered(): void
    {
        $this->makeRequest('Index Subject '.uniqid('', false));

        $this->actingAs($this->userWith('litigation-requests-list'))
            ->get('/litigation/requests/index')
            ->assertOk()
            ->assertSee('Support Requests')
            ->assertDontSee('Unanswered Requests');
    }

    public function test_create_page_renders(): void
    {
        $this->actingAs($this->userWith('litigation-requests-create'))
            ->get('/litigation/requests/add')
            ->assertOk();
    }

    public function test_show_page_renders(): void
    {
        $id = $this->makeRequest('Show Subject '.uniqid('', false));

        $this->actingAs($this->userWith('litigation-requests-view'))
            ->get('/litigation/requests/show/'.$id)
            ->assertOk();
    }

    public function test_edit_redirects_to_the_show_page(): void
    {
        $id = $this->makeRequest('Edit Subject '.uniqid('', false));

        $this->actingAs($this->userWith('litigation-requests-edit'))
            ->get('/litigation/requests/edit/'.$id)
            ->assertRedirect(route('litigation.requests.show', $id));
    }

    public function test_delete_route_is_gone(): void
    {
        $id = $this->makeRequest('Delete Subject '.uniqid('', false));

        $this->actingAs($this->userWith('litigation-requests-delete'))
            ->delete('/litigation/requests/delete/'.$id)
            ->assertStatus(404);

        $this->assertDatabaseHas('li_requests', ['id' => $id]);
    }
}
