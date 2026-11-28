<?php

namespace Modules\POA\Tests\Unit;

use App\Models\User;
use Modules\POA\Entities\POADocument;
use Modules\POA\Policies\POADocumentPolicy;
use PHPUnit\Framework\TestCase;

class POADocumentPolicyTest extends TestCase
{
    protected POADocumentPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new POADocumentPolicy();
    }

    protected function userWithPermissions(array $permissions, int $id = 1): User
    {
        $user = $this->getMockBuilder(User::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['can'])
            ->getMock();

        $user->id = $id;
        $user->method('can')->willReturnCallback(
            fn (string $ability) => in_array($ability, $permissions, true)
        );

        return $user;
    }

    protected function document(int $createdBy, string $status = 'generated'): POADocument
    {
        $doc = new POADocument();
        $doc->created_by = $createdBy;
        $doc->status = $status;

        return $doc;
    }

    public function test_view_any_requires_list_permission(): void
    {
        $this->assertFalse($this->policy->viewAny($this->userWithPermissions([])));
        $this->assertTrue($this->policy->viewAny($this->userWithPermissions(['poa-document-list'])));
        $this->assertTrue($this->policy->viewAny($this->userWithPermissions(['poa-document-list-all'])));
        $this->assertTrue($this->policy->viewAny($this->userWithPermissions(['poa-document-view'])));
        $this->assertTrue($this->policy->viewAny($this->userWithPermissions(['poa-document-create'])));
    }

    public function test_view_owner_only_without_view_all(): void
    {
        $owner = $this->userWithPermissions(['poa-document-view'], 10);
        $other = $this->userWithPermissions(['poa-document-view'], 99);
        $admin = $this->userWithPermissions(['poa-document-view-all'], 5);
        $doc = $this->document(10);

        $this->assertTrue($this->policy->view($owner, $doc));
        $this->assertFalse($this->policy->view($other, $doc));
        $this->assertTrue($this->policy->view($admin, $doc));
    }

    public function test_sign_blocked_when_already_signed(): void
    {
        $user = $this->userWithPermissions(['poa-document-view', 'poa-document-sign', 'poa-document-create'], 10);
        $doc = $this->document(10, 'signed');

        $this->assertFalse($this->policy->sign($user, $doc));
    }

    public function test_creator_can_sign_own_document_with_create_permission(): void
    {
        $creator = $this->userWithPermissions(['poa-document-view', 'poa-document-create'], 10);
        $doc = $this->document(10);

        $this->assertTrue($this->policy->sign($creator, $doc));
    }

    public function test_view_reports_accepts_report_or_list_permission(): void
    {
        $this->assertFalse($this->policy->viewReports($this->userWithPermissions([])));
        $this->assertTrue($this->policy->viewReports($this->userWithPermissions(['poa-report-view'])));
        $this->assertTrue($this->policy->viewReports($this->userWithPermissions(['poa-document-list'])));
    }

    public function test_creator_can_delete_own_document(): void
    {
        $creator = $this->userWithPermissions(['poa-document-create'], 10);
        $other = $this->userWithPermissions(['poa-document-create'], 99);
        $admin = $this->userWithPermissions(['poa-document-view-all'], 5);

        $this->assertTrue($this->policy->delete($creator, $this->document(10)));
        $this->assertFalse($this->policy->delete($other, $this->document(10)));
        $this->assertTrue($this->policy->delete($admin, $this->document(10)));
    }

    public function test_export_and_admin_permissions(): void
    {
        $this->assertFalse($this->policy->exportReports($this->userWithPermissions([])));
        $this->assertTrue($this->policy->exportReports($this->userWithPermissions(['poa-report-export'])));
        $this->assertTrue($this->policy->admin($this->userWithPermissions(['poa-admin-manage'])));
    }
}
