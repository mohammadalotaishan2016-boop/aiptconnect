<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\TradeMarkTicket;
use App\Models\Procedure;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DashboardControllerTest extends TestCase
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
    public function it_displays_trademarks_dashboard()
    {
        $response = $this->get(route('trademarks.dashboard'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::dashboard');
    }

    /** @test */
    public function it_shows_trademark_statistics()
    {
        TradeMarkTicket::factory()->count(10)->create();
        
        $response = $this->get(route('trademarks.dashboard'));
        
        $response->assertStatus(200);
        $response->assertViewHas('totalTickets');
        $this->assertEquals(10, $response->viewData('totalTickets'));
    }

    /** @test */
    public function it_shows_active_ticket_statistics()
    {
        TradeMarkTicket::factory()->count(5)->create();
        
        $response = $this->get(route('trademarks.dashboard'));
        
        $response->assertStatus(200);
        $response->assertViewHas('activeTickets');
        $this->assertSame(5, $response->viewData('activeTickets'));
    }

    /** @test */
    public function it_shows_procedure_breakdown()
    {
        $procedure1 = Procedure::factory()->create();
        $procedure2 = Procedure::factory()->create();
        
        TradeMarkTicket::factory()->count(3)->create(['procedure_id' => $procedure1->id]);
        TradeMarkTicket::factory()->count(2)->create(['procedure_id' => $procedure2->id]);

        $response = $this->get(route('trademarks.dashboard'));
        
        $response->assertStatus(200);
        $response->assertViewHas('procedureBreakdown');
    }

    /** @test */
    public function it_passes_country_summary_and_chart_data_to_the_view()
    {
        $country = \App\Models\Country::factory()->create();
        TradeMarkTicket::factory()->count(4)->create(['country_id' => $country->id]);

        $response = $this->get(route('trademarks.dashboard'));
        
        $response->assertStatus(200);
        $response->assertViewHas(['countrySummary', 'chartData']);
        $this->assertCount(1, $response->viewData('countrySummary'));
    }

    /** @test */
    public function it_shows_recent_tickets()
    {
        TradeMarkTicket::factory()->count(10)->create();

        $response = $this->get(route('trademarks.dashboard'));
        
        $response->assertStatus(200);
        $response->assertViewHas('recentTickets');
        $this->assertLessThanOrEqual(10, $response->viewData('recentTickets')->count());
    }

    /** @test */
    public function it_can_get_chart_data()
    {
        TradeMarkTicket::factory()->count(5)->create();

        $response = $this->get(route('trademarks.chartData'));
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'country' => ['labels', 'data', 'percentages'],
            'procedure' => ['labels', 'data', 'percentages'],
            'monthly' => ['labels', 'created', 'updated'],
            'users' => ['labels', 'created', 'updated'],
        ]);
    }

    /** @test */
    public function it_handles_empty_data_gracefully()
    {
        $response = $this->get(route('trademarks.dashboard'));
        
        $response->assertStatus(200);
        $this->assertEquals(0, $response->viewData('totalTickets'));
    }
}




