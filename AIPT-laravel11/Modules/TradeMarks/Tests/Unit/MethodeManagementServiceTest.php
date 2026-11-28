<?php

namespace Modules\TradeMarks\Tests\Unit;

use Illuminate\Support\Facades\DB;
use Modules\TradeMarks\Services\MethodeManagementService;
use Tests\TestCase;

class MethodeManagementServiceTest extends TestCase
{
    public function test_it_uses_a_bound_identifier_to_load_an_edit_row(): void
    {
        $expectedRows = collect([
            (object) ['id' => 12, '_methode_name' => 'Pending', 'color' => '#123456'],
        ]);
        $query = \Mockery::mock();
        $query->shouldReceive('select')
            ->once()
            ->with('id', '_methode_name', 'color')
            ->andReturnSelf();
        $query->shouldReceive('where')
            ->once()
            ->with('id', 12)
            ->andReturnSelf();
        $query->shouldReceive('get')
            ->once()
            ->andReturn($expectedRows);
        DB::shouldReceive('table')
            ->once()
            ->with('methodes')
            ->andReturn($query);

        $rows = app(MethodeManagementService::class)->getForEdit(12);

        $this->assertSame($expectedRows, $rows);
    }
}
