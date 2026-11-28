<?php

namespace Modules\TradeMarks\Tests\Unit;

use Illuminate\Support\Facades\DB;
use Modules\TradeMarks\Services\RequirementManagementService;
use Tests\TestCase;

class RequirementManagementServiceTest extends TestCase
{
    public function test_it_loads_country_and_filing_procedure_options_for_forms(): void
    {
        $countries = collect([(object) ['id' => 3, 'country_name' => 'Example']]);
        $procedures = collect([(object) ['id' => 8, 'procedure_name' => 'Filing']]);

        $countryQuery = \Mockery::mock();
        $countryQuery->shouldReceive('get')
            ->once()
            ->with(['id', 'country_name'])
            ->andReturn($countries);

        $procedureQuery = \Mockery::mock();
        $procedureQuery->shouldReceive('where')
            ->once()
            ->with('methode_id', 2646)
            ->andReturnSelf();
        $procedureQuery->shouldReceive('get')
            ->once()
            ->with(['id', 'procedure_name'])
            ->andReturn($procedures);

        DB::shouldReceive('table')
            ->once()
            ->with('countries')
            ->andReturn($countryQuery);
        DB::shouldReceive('table')
            ->once()
            ->with('procedures')
            ->andReturn($procedureQuery);

        $options = app(RequirementManagementService::class)->getFormOptions();

        $this->assertSame($countries, $options['countries']);
        $this->assertSame($procedures, $options['procedures']);
    }
}
