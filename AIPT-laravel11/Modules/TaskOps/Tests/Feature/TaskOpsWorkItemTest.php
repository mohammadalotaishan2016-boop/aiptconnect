<?php

namespace Modules\TaskOps\Tests\Feature;

use Tests\TestCase;

/**
 * Lightweight smoke tests (no RefreshDatabase — project DB is not isolated for PHPUnit).
 * Run full transition tests in a dedicated CI environment with migrate:fresh if needed.
 */
class TaskOpsWorkItemTest extends TestCase
{
    public function test_guest_is_redirected_from_hub(): void
    {
        $this->get(route('taskops.hub'))->assertRedirect();
    }

    public function test_guest_is_redirected_from_kanban(): void
    {
        $this->get(route('taskops.kanban'))->assertRedirect();
    }
}
