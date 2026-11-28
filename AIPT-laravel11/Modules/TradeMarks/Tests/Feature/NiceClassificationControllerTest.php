<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class NiceClassificationControllerTest extends TestCase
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
    public function it_displays_nice_classification_index()
    {
        $response = $this->get(route('nice-classification.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::nice-classification.index');
    }

    /** @test */
    public function it_displays_search_page()
    {
        $response = $this->get(route('nice-classification.search'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::nice-classification.search');
    }

    /** @test */
    public function it_can_search_products()
    {
        $response = $this->post(route('nice-classification.searchProducts'), [
            'search_term' => 'clothing',
        ]);

        $response->assertStatus(200);
    }

    /** @test */
    public function it_validates_search_term_is_required()
    {
        $response = $this->post(route('nice-classification.searchProducts'), [
            'search_term' => '',
        ]);

        $response->assertSessionHasErrors('search_term');
    }

    /** @test */
    public function it_displays_nice_class_details()
    {
        $response = $this->get(route('nice-classification.show', 25));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::nice-classification.show');
    }

    /** @test */
    public function it_can_perform_bulk_search()
    {
        $response = $this->post(route('nice-classification.bulk-search'), [
            'products' => "shoes\nclothing\nbags",
        ]);

        $response->assertStatus(200);
    }

    /** @test */
    public function it_validates_bulk_search_input()
    {
        $response = $this->post(route('nice-classification.bulk-search'), [
            'products' => '',
        ]);

        $response->assertSessionHasErrors('products');
    }

    /** @test */
    public function it_returns_results_for_valid_class_number()
    {
        $response = $this->get(route('nice-classification.show', 1));
        
        $response->assertStatus(200);
    }

    /** @test */
    public function it_handles_invalid_class_number()
    {
        $response = $this->get(route('nice-classification.show', 999));
        
        $response->assertStatus(404);
    }
}






