<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProductsRecogniserControllerTest extends TestCase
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
    public function it_displays_recogniser_dashboard()
    {
        $response = $this->get(route('recogniser.dashboard'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::recogniser.dashboard');
    }

    /** @test */
    public function it_displays_word_search_form()
    {
        $response = $this->get(route('recogniser.word-search'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::recogniser.word-search');
    }

    /** @test */
    public function it_can_process_word_search()
    {
        $response = $this->post(route('recogniser.search'), [
            'products' => 'shoes, clothing, bags',
        ]);

        $response->assertStatus(200);
    }

    /** @test */
    public function it_validates_word_search_input()
    {
        $response = $this->post(route('recogniser.search'), [
            'products' => '',
        ]);

        $response->assertSessionHasErrors('products');
    }

    /** @test */
    public function it_displays_excel_upload_form()
    {
        $response = $this->get(route('recogniser.excel-upload'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::recogniser.excel-upload');
    }

    /** @test */
    public function it_can_upload_excel_file()
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('products.xlsx', 100);

        $response = $this->post(route('recogniser.excel-search'), [
            'excel_file' => $file,
        ]);

        $response->assertStatus(200);
    }

    /** @test */
    public function it_validates_excel_file_is_required()
    {
        $response = $this->post(route('recogniser.excel-search'), []);
        
        $response->assertSessionHasErrors('excel_file');
    }

    /** @test */
    public function it_validates_excel_file_type()
    {
        $file = UploadedFile::fake()->create('document.pdf', 100);

        $response = $this->post(route('recogniser.excel-search'), [
            'excel_file' => $file,
        ]);

        $response->assertSessionHasErrors('excel_file');
    }

    /** @test */
    public function it_can_get_statistics()
    {
        $response = $this->get(route('recogniser.statistics'));
        
        $response->assertStatus(200);
        $response->assertJsonStructure(['total_searches', 'total_products']);
    }

    /** @test */
    public function it_displays_selection_history()
    {
        $response = $this->get(route('recogniser.selection-history'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::recogniser.dashboard');
    }
}





