<?php

namespace Modules\TradeMarks\Tests\Unit;

use Illuminate\Support\Facades\DB;
use Modules\TradeMarks\Services\TrademarkReferenceDataService;
use Tests\TestCase;

class TrademarkReferenceDataServiceTest extends TestCase
{
    public function test_create_form_data_keeps_the_expected_option_groups_and_filters(): void
    {
        DB::shouldReceive('select')
            ->times(7)
            ->andReturnUsing(fn ($query) => [['query' => $query]]);

        $data = app(TrademarkReferenceDataService::class)->getCreateFormData();

        $this->assertSame([
            'countries',
            'clients',
            'associates',
            'methodes',
            'procedures',
            'users',
            'applicants',
        ], array_keys($data));
        $this->assertStringContainsString('id != 2646', $data['methodes'][0]['query']);
        $this->assertStringContainsString('methode_id != 2646', $data['procedures'][0]['query']);
        $this->assertStringContainsString('deleted_at IS NULL', $data['applicants'][0]['query']);
    }

    public function test_report_filters_keep_the_view_data_contract(): void
    {
        $query = \Mockery::mock();
        $query->shouldReceive('whereNull')->with('deleted_at')->times(6)->andReturnSelf();
        $query->shouldReceive('get')->times(6)->andReturnUsing(fn ($columns) => collect($columns));

        foreach (['countries', 'clients', 'associates', 'methodes', 'procedures', 'users'] as $table) {
            DB::shouldReceive('table')->with($table)->andReturn($query);
        }
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT applicants.id, applicants.name, applicants.code FROM applicants WHERE applicants.deleted_at IS NULL')
            ->andReturn([]);

        $data = app(TrademarkReferenceDataService::class)->getReportFilterData();

        $this->assertSame([
            'countries',
            'clients',
            'associates',
            'methodes',
            'procedures',
            'users',
            'applicants',
        ], array_keys($data));
        $this->assertSame(['id', 'country_name'], $data['countries']->all());
        $this->assertSame(['id', 'client_name', 'code'], $data['clients']->all());
        $this->assertSame([], $data['applicants']);
    }

    public function test_breached_report_filter_data_keeps_the_deadline_status_options(): void
    {
        $methodesQuery = \Mockery::mock();
        $methodesQuery->shouldReceive('whereIn')->with('id', [5, 6, 8, 118, 113, 1327])->once()->andReturnSelf();
        $methodesQuery->shouldReceive('whereNull')->with('deleted_at')->once()->andReturnSelf();
        $methodesQuery->shouldReceive('get')->with(['id', '_methode_name'])->once()->andReturn('deadline statuses');

        $standardQuery = \Mockery::mock();
        $standardQuery->shouldReceive('whereNull')->with('deleted_at')->andReturnSelf();
        $standardQuery->shouldReceive('get')->andReturn([]);

        DB::shouldReceive('table')->with('methodes')->once()->andReturn($methodesQuery);
        DB::shouldReceive('table')->with(\Mockery::on(fn ($table) => $table !== 'methodes'))->times(5)->andReturn($standardQuery);
        DB::shouldReceive('select')->once()->andReturn([]);

        $data = app(TrademarkReferenceDataService::class)->getBreachedReportFilterData();

        $this->assertSame('deadline statuses', $data['methodes']);
        $this->assertArrayHasKey('applicants', $data);
    }
}
