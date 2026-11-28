<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\TrademarkTicketFileAccessService;
use Tests\TestCase;

class TrademarkTicketFileAccessServiceTest extends TestCase
{
    private function user(int $roleId = 0): object
    {
        return new class($roleId) {
            public ?object $role = null;

            public function __construct(public int $role_id)
            {
            }

            public function can(string $permission): bool
            {
                return false;
            }
        };
    }

    public function test_ticket_files_are_visible_by_default(): void
    {
        $service = new TrademarkTicketFileAccessService();

        $this->assertTrue($service->canAccess((object) ['visibility' => 'ticket'], $this->user(), 12));
    }

    public function test_private_and_user_scoped_files_require_an_allowed_user(): void
    {
        $service = new TrademarkTicketFileAccessService();

        $privateFile = (object) ['visibility' => 'private', 'uploaded_by' => 12];
        $this->assertTrue($service->canAccess($privateFile, $this->user(), 12));
        $this->assertFalse($service->canAccess($privateFile, $this->user(), 13));

        $userScopedFile = (object) ['visibility' => 'users', 'allowed_user_ids' => ['13']];
        $this->assertTrue($service->canAccess($userScopedFile, $this->user(), 13));
        $this->assertFalse($service->canAccess($userScopedFile, $this->user(), 12));
    }

    public function test_role_scoped_files_use_legacy_role_id_fallback(): void
    {
        $service = new TrademarkTicketFileAccessService();
        $file = (object) ['visibility' => 'roles', 'allowed_role_ids' => ['7']];

        $this->assertTrue($service->canAccess($file, $this->user(7), 12));
        $this->assertFalse($service->canAccess($file, $this->user(8), 12));
    }
}
