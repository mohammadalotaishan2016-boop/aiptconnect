<?php

namespace Tests\Unit;

use App\Support\PermissionPageLocator;
use Tests\TestCase;

class PermissionPageLocatorTest extends TestCase
{
    public function test_it_points_permissions_at_the_screen_they_open(): void
    {
        $pages = (new PermissionPageLocator())->pagesFor([
            'user-list',
            'user-create',
            'hr.leaves.approve',
            'litigation.dashboard.view',
        ]);

        $this->assertSame('/users/index', $pages['user-list']['path']);
        $this->assertSame('/users/add', $pages['user-create']['path']);
        $this->assertSame('/hr/leaves', $pages['hr.leaves.approve']['path']);
        $this->assertSame('/litigation', $pages['litigation.dashboard.view']['path']);
        $this->assertStringEndsWith('/users/index', $pages['user-list']['url']);
    }
}
