<?php

namespace Modules\TradeMarks\Tests\Unit;

use App\Models\User;
use Modules\TradeMarks\Services\TrademarkTicketDataService;
use Tests\TestCase;

class TrademarkTicketDataServiceTest extends TestCase
{
    public function test_class_input_is_split_on_commas_and_whitespace(): void
    {
        $service = new TrademarkTicketDataService();

        $this->assertSame(['9', '35', '42'], $service->parseClasses(' 9,35 42 '));
        $this->assertSame([''], $service->parseClasses(null));
        $this->assertSame([''], $service->parseClasses(' ,   '));
    }

    public function test_manager_created_ticket_data_is_auto_approved_when_supported(): void
    {
        $user = new User();
        $user->forceFill(['id' => 27, 'role_id' => 2]);
        $user->setRelation('role', (object) ['name' => 'manager']);
        $input = [
            'aiptref' => 'TM-1',
            'clientref' => 'CL-1',
            'Name_TradeMark' => 'Sample mark',
            'client' => 3,
            'associate' => 4,
            'procedure' => 5,
            'country' => 6,
            'methode' => 7,
            'registrationno' => 'REG-1',
            'filing_no' => 'FIL-1',
            'filing_date' => '2026-01-02',
            'renewal_date' => '2036-01-02',
            'applicant' => 8,
            'folder_path' => 'C:\\Marks',
        ];

        $data = (new TrademarkTicketDataService())->buildTicketData($input, $user, '35', true);

        $this->assertSame('Sample mark', $data['trademark_name']);
        $this->assertSame('35', $data['class']);
        $this->assertSame(27, $data['added_by']);
        $this->assertSame(27, $data['assigned_to']);
        $this->assertSame('approved', $data['approval_status']);
        $this->assertSame(27, $data['approved_by']);
        $this->assertNotNull($data['approved_at']);
    }

    public function test_approval_fields_can_be_omitted_for_older_schemas(): void
    {
        $user = new User();
        $user->forceFill(['id' => 3, 'role_id' => 2]);
        $input = [];

        $data = (new TrademarkTicketDataService())->buildTicketData($input, $user, '', false);

        $this->assertArrayNotHasKey('approval_status', $data);
        $this->assertArrayNotHasKey('approved_by', $data);
        $this->assertArrayNotHasKey('approved_at', $data);
    }

    public function test_update_payload_preserves_unchanged_status_until_the_change_is_confirmed(): void
    {
        $service = new TrademarkTicketDataService();
        $old = [
            'assigned_to' => 12,
            'procedure_id' => 4,
            'methode_id' => 7,
        ];
        $input = [
            'methode' => 8,
            'procedure' => 6,
            'Name_TradeMark' => 'Brand',
        ];

        $payload = $service->prepareUpdateData($input, $old);

        $this->assertSame(7, $payload['data']['methode_id']);
        $this->assertSame(6, $payload['data']['procedure_id']);
        $this->assertSame(12, $payload['data']['assigned_to']);
        $this->assertTrue($payload['status_change_not_confirmed']);
    }

    public function test_done_alone_does_not_confirm_a_status_change(): void
    {
        $input = ['methode' => 8, 'status_deadline_done' => '1'];

        $payload = (new TrademarkTicketDataService())->prepareUpdateData($input, [
            'assigned_to' => 12,
            'procedure_id' => 4,
            'methode_id' => 7,
        ]);

        $this->assertSame(7, $payload['data']['methode_id']);
        $this->assertTrue($payload['status_change_not_confirmed']);
    }

    public function test_update_payload_applies_status_when_the_change_is_confirmed(): void
    {
        $input = ['methode' => 8, 'status_change_confirmed' => '1'];

        $payload = (new TrademarkTicketDataService())->prepareUpdateData($input, [
            'assigned_to' => 12,
            'procedure_id' => 4,
            'methode_id' => 7,
        ]);

        $this->assertSame(8, $payload['data']['methode_id']);
        $this->assertFalse($payload['status_change_not_confirmed']);
    }
}
