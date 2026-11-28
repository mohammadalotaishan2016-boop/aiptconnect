<?php

namespace Modules\Litigation\Tests\Feature;

use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiCourtHearing;
use Modules\Litigation\Entities\LiProcedure;
use Modules\Litigation\Tests\LitigationTestCase;

class DashboardTest extends LitigationTestCase
{
    public function test_dashboard_shows_the_attorneys_pending_hearings(): void
    {
        $attorney = $this->userWith('litigation-dashboard-view');
        $procedure = LiProcedure::factory()->create();
        $case = LiCases::factory()->withProcedure($procedure->id)->create(['attorney_id' => $attorney->id]);
        $pending = LiCourtHearing::factory()->create(['case_id' => $case->id]);
        $done = LiCourtHearing::factory()->completed($attorney->id)->create(['case_id' => $case->id]);

        $response = $this->actingAs($attorney)
            ->get(route('litigation'))
            ->assertOk();

        $userHearingIds = $response->viewData('userHearings')->pluck('hearing_id')->all();
        $this->assertContains($pending->id, $userHearingIds);
        $this->assertNotContains($done->id, $userHearingIds);

        // "Mark Done" only for the pending hearing; the completed one shows "Already done".
        $byId = $response->viewData('hearingDeadlines')->keyBy('hearing_id');
        $this->assertNull($byId[$pending->id]->completed_at);
        $this->assertNotNull($byId[$done->id]->completed_at);
        $response->assertSee(route('litigation.hearing.done', ['id' => $pending->id, 'case_id' => $case->id]), false);
        $response->assertDontSee(route('litigation.hearing.done', ['id' => $done->id, 'case_id' => $case->id]), false);
    }

    public function test_dashboard_only_shows_the_users_own_cases(): void
    {
        $attorney = $this->userWith('litigation-dashboard-view');
        $procedure = LiProcedure::factory()->create();
        LiCases::factory()->withProcedure($procedure->id)->create(['attorney_id' => $attorney->id, 'title' => 'Mine']);
        LiCases::factory()->withProcedure($procedure->id)->create(['attorney_id' => $this->userWith()->id, 'title' => 'Someone else']);

        $response = $this->actingAs($attorney)->get(route('litigation'))->assertOk();

        $this->assertSame(['Mine'], $response->viewData('assignedCases')->pluck('title')->all());
        $this->assertSame(1, $response->viewData('assignedCasesCount'));
    }

    public function test_dashboard_needs_permission(): void
    {
        $this->actingAs($this->userWith('litigation-cases-list'))
            ->get(route('litigation'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('litigation'))->assertRedirect();
    }
}
