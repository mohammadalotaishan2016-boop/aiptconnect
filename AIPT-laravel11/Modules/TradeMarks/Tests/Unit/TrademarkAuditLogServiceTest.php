<?php

namespace Modules\TradeMarks\Tests\Unit;

use Carbon\Carbon;
use Modules\TradeMarks\Services\TrademarkAuditLogService;
use Tests\TestCase;

class TrademarkAuditLogServiceTest extends TestCase
{
    public function test_audit_actions_keep_the_existing_badge_contract(): void
    {
        $service = new TrademarkAuditLogService();

        $this->assertSame('badge-success', $service->badgeClass('created'));
        $this->assertSame('badge-primary', $service->badgeClass('updated'));
        $this->assertSame('badge-danger', $service->badgeClass('deleted'));
        $this->assertSame('badge-info', $service->badgeClass('restored'));
        $this->assertSame('badge-secondary', $service->badgeClass('unknown'));
    }

    public function test_change_logs_with_the_same_timestamp_are_grouped(): void
    {
        $makeLog = function (int $id, string $field, string $old, string $new) {
            return new class($id, $field, $old, $new) {
                public $id;
                public $action = 'updated';
                public $created_at;
                public $changedBy;
                public $ip_address = '127.0.0.1';
                public $notes = null;
                public $changed_fields = [];
                public $field_name;
                public $old_value;
                public $new_value;

                public function __construct($id, $field, $old, $new)
                {
                    $this->id = $id;
                    $this->created_at = Carbon::parse('2026-05-01 10:00:00');
                    $this->changedBy = (object) ['name' => 'Editor', 'email' => 'editor@example.test'];
                    $this->field_name = $field;
                    $this->old_value = $old;
                    $this->new_value = $new;
                }

                public function getFieldLabel(): string
                {
                    return ucfirst($this->field_name);
                }
            };
        };

        $logs = (new TrademarkAuditLogService())->formatChangeLogs([
            $makeLog(1, 'client_id', '2', '3'),
            $makeLog(2, 'methode_id', '4', '5'),
        ]);

        $this->assertCount(1, $logs);
        $this->assertSame(1, $logs[0]['id']);
        $this->assertCount(2, $logs[0]['changes']);
        $this->assertSame('Editor', $logs[0]['user_name']);
    }
}
