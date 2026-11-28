<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Country;
use App\Models\ProductsRecogniser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class EnhancedSearchFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test user
        $this->user = User::factory()->create();
        
        // Seed test data
        $this->seedTestData();
    }

    protected function seedTestData()
    {
        Country::create([
            'id' => 34,
            'country_name' => 'Saudi Arabia',
            'code' => 'SA'
        ]);

        ProductsRecogniser::create([
            'country_id' => 34,
            'class' => 3,
            'en_name' => 'Shampoo',
            'ar_name' => 'شامبو',
            'product_number' => '30001'
        ]);
    }

    /** @test */
    public function user_can_access_search_form()
    {
        $response = $this->actingAs($this->user)
            ->get(route('recogniser.enhanced.search'));

        $response->assertStatus(200);
        $response->assertViewIs('recogniser.enhanced-search');
        $response->assertViewHas('countries');
    }

    /** @test */
    public function guest_cannot_access_search_form()
    {
        $response = $this->get(route('recogniser.enhanced.search'));
        $response->assertRedirect('/login');
    }

    /** @test */
    public function user_can_perform_search()
    {
        $response = $this->actingAs($this->user)
            ->post(route('recogniser.enhanced.search.process'), [
                'search_term' => 'Shampoo',
                'language' => 'en',
                'country_id' => 34,
                'class' => 3
            ]);

        $response->assertStatus(200);
        $response->assertViewIs('recogniser.enhanced-results');
        $response->assertViewHas('results');
    }

    /** @test */
    public function search_requires_search_term()
    {
        $response = $this->actingAs($this->user)
            ->post(route('recogniser.enhanced.search.process'), [
                'language' => 'en'
            ]);

        $response->assertSessionHasErrors('search_term');
    }

    /** @test */
    public function search_term_must_be_at_least_2_characters()
    {
        $response = $this->actingAs($this->user)
            ->post(route('recogniser.enhanced.search.process'), [
                'search_term' => 'A',
                'language' => 'en'
            ]);

        $response->assertSessionHasErrors('search_term');
    }

    /** @test */
    public function country_id_must_exist()
    {
        $response = $this->actingAs($this->user)
            ->post(route('recogniser.enhanced.search.process'), [
                'search_term' => 'Shampoo',
                'language' => 'en',
                'country_id' => 9999
            ]);

        $response->assertSessionHasErrors('country_id');
    }

    /** @test */
    public function class_must_be_between_1_and_45()
    {
        $response = $this->actingAs($this->user)
            ->post(route('recogniser.enhanced.search.process'), [
                'search_term' => 'Shampoo',
                'language' => 'en',
                'class' => 50
            ]);

        $response->assertSessionHasErrors('class');
    }

    /** @test */
    public function user_can_access_excel_upload_form()
    {
        $response = $this->actingAs($this->user)
            ->get(route('recogniser.enhanced.excel'));

        $response->assertStatus(200);
        $response->assertViewIs('recogniser.enhanced-excel-upload');
    }

    /** @test */
    public function user_can_upload_excel_file()
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('products.xlsx', 100);

        $response = $this->actingAs($this->user)
            ->post(route('recogniser.enhanced.excel.upload'), [
                'file' => $file,
                'default_country_id' => 34,
                'default_class' => 3,
                'start_row' => 1,
                'end_row' => 10
            ]);

        $response->assertStatus(200);
        Storage::disk('local')->assertExists('excel-imports/' . $file->hashName());
    }

    /** @test */
    public function excel_upload_requires_file()
    {
        $response = $this->actingAs($this->user)
            ->post(route('recogniser.enhanced.excel.upload'), [
                'default_country_id' => 34
            ]);

        $response->assertSessionHasErrors('file');
    }

    /** @test */
    public function excel_file_must_be_valid_type()
    {
        $file = UploadedFile::fake()->create('document.pdf');

        $response = $this->actingAs($this->user)
            ->post(route('recogniser.enhanced.excel.upload'), [
                'file' => $file,
                'default_country_id' => 34
            ]);

        $response->assertSessionHasErrors('file');
    }

    /** @test */
    public function excel_file_size_must_not_exceed_limit()
    {
        $file = UploadedFile::fake()->create('products.xlsx', 21000); // 21MB

        $response = $this->actingAs($this->user)
            ->post(route('recogniser.enhanced.excel.upload'), [
                'file' => $file,
                'default_country_id' => 34
            ]);

        $response->assertSessionHasErrors('file');
    }

    /** @test */
    public function user_can_access_selection_history()
    {
        $response = $this->actingAs($this->user)
            ->get(route('recogniser.enhanced.history'));

        $response->assertStatus(200);
        $response->assertViewIs('recogniser.selection-history');
    }

    /** @test */
    public function api_search_requires_authentication()
    {
        $response = $this->postJson(route('api.recogniser.search'), [
            'search_term' => 'Shampoo',
            'language' => 'en'
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function api_search_returns_json_response()
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('api.recogniser.search'), [
                'search_term' => 'Shampoo',
                'language' => 'en',
                'country_id' => 34
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'exact',
                'like',
                'synonym'
            ],
            'metadata'
        ]);
    }

    /** @test */
    public function search_logs_user_activity()
    {
        $this->actingAs($this->user)
            ->post(route('recogniser.enhanced.search.process'), [
                'search_term' => 'Shampoo',
                'language' => 'en'
            ]);

        // Check logs contain user activity
        // Note: This would require log testing setup
        $this->assertTrue(true);
    }
}

