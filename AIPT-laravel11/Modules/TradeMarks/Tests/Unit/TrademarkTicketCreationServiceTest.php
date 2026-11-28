<?php

namespace Modules\TradeMarks\Tests\Unit;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Modules\TradeMarks\Services\TrademarkTicketCreationService;
use Tests\TestCase;

class TrademarkTicketCreationServiceTest extends TestCase
{
    public function test_empty_class_list_does_not_persist_any_tickets(): void
    {
        Schema::shouldReceive('hasColumn')
            ->once()
            ->with('trade_mark_tickets', 'approval_status')
            ->andReturn(false);

        $user = new User();
        $user->forceFill(['id' => 27, 'role_id' => 2]);
        $user->setRelation('role', (object) ['name' => 'manager']);

        $result = app(TrademarkTicketCreationService::class)->create(
            [],
            UploadedFile::fake()->create('logo.png', 1, 'image/png'),
            [],
            sys_get_temp_dir(),
            $user
        );

        $this->assertSame([], $result['created_ids']);
        $this->assertSame([], $result['failed_uploads']);
        $this->assertTrue($result['is_manager']);
        $this->assertNull($result['last_insert_data']);
    }
}
