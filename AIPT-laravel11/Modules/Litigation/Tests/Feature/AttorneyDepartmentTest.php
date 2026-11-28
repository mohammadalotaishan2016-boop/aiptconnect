<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Modules\Litigation\Tests\LitigationTestCase;

class AttorneyDepartmentTest extends LitigationTestCase
{
    public function test_attorneys_come_from_the_configured_department(): void
    {
        config(['litigation.attorney_department_id' => 4242]);
        $attorney = $this->userInDepartment(4242);
        $other = $this->userInDepartment(4243);

        $ids = User::litigationAttorneys()->pluck('id')->all();

        $this->assertContains($attorney->id, $ids);
        $this->assertNotContains($other->id, $ids);
    }

    public function test_assignee_and_report_lists_use_the_configured_department(): void
    {
        config(['litigation.attorney_department_id' => 4242]);
        $attorney = $this->userInDepartment(4242);
        $other = $this->userInDepartment(4243);
        $viewer = $this->userWith(
            'litigation-cases-create',
            'litigation-reports-cases-select',
            'litigation-reports-procedure-request',
            'litigation-deadlines-report-index',
            'litigation-opponent-trademarks-list',
            'litigation-requests-create',
        );

        foreach ([
            route('litigation.cases.create'),
            route('litigation.cases.select'),
            route('litigation.reports.procedure.request_report'),
            route('litigation.hearing.report_deadlines.index'),
            route('litigation.opponent-trademarks.report.select'),
            route('litigation.requests.create'),
        ] as $url) {
            $users = $this->actingAs($viewer)->get($url)->assertOk()->viewData('users');

            $this->assertContains($attorney->id, $users->pluck('id')->all(), $url);
            $this->assertNotContains($other->id, $users->pluck('id')->all(), $url);
        }
    }
}
