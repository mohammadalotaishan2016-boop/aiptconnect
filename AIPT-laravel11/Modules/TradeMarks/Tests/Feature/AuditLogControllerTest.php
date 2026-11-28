<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\TradeMarkTicket;
use App\Models\Client;
use App\Models\Applicant;
use App\Models\Associate;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuditLogControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** @test */
    public function it_displays_audit_logs_index()
    {
        $response = $this->get(route('audit-logs.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('hr::audit-logs.index');
    }

    /** @test */
    public function it_displays_audit_dashboard()
    {
        $response = $this->get(route('audit-logs.dashboard'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::audit-logs.dashboard');
        $response->assertViewHas(['recentActivities', 'stats', 'dateRange']);
    }

    /** @test */
    public function it_shows_audit_data_for_last_30_days_by_default()
    {
        $response = $this->get(route('audit-logs.dashboard'));
        
        $response->assertStatus(200);
        $this->assertEquals(30, $response->viewData('dateRange'));
    }

    /** @test */
    public function it_can_filter_audit_logs_by_date_range()
    {
        $response = $this->get(route('audit-logs.dashboard', ['date_range' => 60]));
        
        $response->assertStatus(200);
        $this->assertEquals(60, $response->viewData('dateRange'));
    }

    /** @test */
    public function it_aggregates_activities_from_multiple_sources()
    {
        // Create test data
        TradeMarkTicket::factory()->count(3)->create();
        Client::factory()->count(2)->create();
        Applicant::factory()->count(2)->create();
        Associate::factory()->count(1)->create();

        $response = $this->get(route('audit-logs.dashboard'));
        
        $response->assertStatus(200);
        $this->assertNotNull($response->viewData('stats'));
    }

    /** @test */
    public function it_shows_statistics_for_all_module_entities()
    {
        $response = $this->get(route('audit-logs.dashboard'));
        
        $response->assertStatus(200);
        $stats = $response->viewData('stats');
        
        $this->assertArrayHasKey('total_trademarks', $stats);
        $this->assertArrayHasKey('total_clients', $stats);
        $this->assertArrayHasKey('total_applicants', $stats);
        $this->assertArrayHasKey('total_associates', $stats);
        $this->assertArrayHasKey('total_procedures', $stats);
        $this->assertArrayHasKey('total_requirements', $stats);
        $this->assertArrayHasKey('total_methodes', $stats);
    }

    /** @test */
    public function it_shows_recent_activities()
    {
        TradeMarkTicket::factory()->count(5)->create();

        $response = $this->get(route('audit-logs.dashboard'));
        
        $response->assertStatus(200);
        $this->assertNotEmpty($response->viewData('recentActivities'));
    }

    /** @test */
    public function it_displays_audit_log_show_page()
    {
        // Assuming there's audit log data
        $response = $this->get(route('audit-logs.show', 1));
        
        $response->assertStatus(200);
        $response->assertViewIs('hr::audit-logs.show');
    }

    /** @test */
    public function it_can_export_audit_logs()
    {
        $response = $this->post(route('audit-logs.export'), [
            'date_range' => 30,
        ]);

        $response->assertStatus(200);
    }

    /** @test */
    public function it_includes_entity_type_in_activities()
    {
        Client::factory()->create();
        
        $response = $this->get(route('audit-logs.dashboard'));
        
        $response->assertStatus(200);
        $activities = $response->viewData('recentActivities');
        
        if ($activities->count() > 0) {
            $this->assertObjectHasAttribute('entity_type', $activities->first());
        }
    }
}






