<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Support\TrademarkAccess;
use Modules\TradeMarks\Support\TrademarkInput;
use Tests\TestCase;

class TrademarkSupportTest extends TestCase
{
    public function test_input_filled_matches_request_semantics(): void
    {
        $input = ['blank' => '  ', 'null' => null, 'zero' => '0', 'list' => [], 'flag' => false];

        $this->assertFalse(TrademarkInput::filled($input, 'missing'));
        $this->assertFalse(TrademarkInput::filled($input, 'blank'));
        $this->assertFalse(TrademarkInput::filled($input, 'null'));
        $this->assertTrue(TrademarkInput::filled($input, 'zero'));
        $this->assertTrue(TrademarkInput::filled($input, 'list'));
        $this->assertTrue(TrademarkInput::filled($input, 'flag'));
    }

    public function test_input_get_only_uses_default_for_missing_keys(): void
    {
        $input = ['present_null' => null];

        $this->assertNull(TrademarkInput::get($input, 'present_null', 'fallback'));
        $this->assertSame('fallback', TrademarkInput::get($input, 'missing', 'fallback'));
        $this->assertTrue(TrademarkInput::has($input, 'present_null'));
    }

    public function test_manager_role_detection(): void
    {
        $this->assertTrue(TrademarkAccess::hasManagerRole($this->user('TradeMarks Manager', 5)));
        $this->assertTrue(TrademarkAccess::hasManagerRole($this->user(null, 2)));
        $this->assertFalse(TrademarkAccess::hasManagerRole($this->user('staff', 5)));
    }

    public function test_approvers_count_as_managers(): void
    {
        $this->assertTrue(TrademarkAccess::isManager($this->user('staff', 5, true)));
        $this->assertFalse(TrademarkAccess::isManager($this->user('staff', 5, false)));
    }

    private function user(?string $roleName, int $roleId, bool $canApprove = false): object
    {
        return new class ($roleName, $roleId, $canApprove) {
            public ?object $role;

            public function __construct(?string $roleName, public int $role_id, private bool $canApprove)
            {
                $this->role = $roleName !== null ? (object) ['name' => $roleName] : null;
            }

            public function can(string $ability): bool
            {
                return $ability === 'trademark-approve' && $this->canApprove;
            }
        };
    }
}
