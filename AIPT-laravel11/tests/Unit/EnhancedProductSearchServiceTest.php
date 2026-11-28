<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\EnhancedProductSearchService;
use App\Models\ProductsRecogniser;
use App\Models\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

class EnhancedProductSearchServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EnhancedProductSearchService();
        
        // Seed test data
        $this->seedTestData();
    }

    protected function seedTestData()
    {
        // Create test country
        Country::create([
            'id' => 34,
            'country_name' => 'Saudi Arabia',
            'code' => 'SA'
        ]);

        // Create test products
        ProductsRecogniser::create([
            'country_id' => 34,
            'class' => 3,
            'en_name' => 'Shampoo',
            'ar_name' => 'شامبو',
            'product_number' => '30001'
        ]);

        ProductsRecogniser::create([
            'country_id' => 34,
            'class' => 3,
            'en_name' => 'Hair Shampoo',
            'ar_name' => 'شامبو للشعر',
            'product_number' => '30002'
        ]);

        ProductsRecogniser::create([
            'country_id' => 34,
            'class' => 3,
            'en_name' => 'Shampo',
            'ar_name' => 'شامبو مخفف',
            'product_number' => '30003'
        ]);
    }

    /** @test */
    public function it_detects_english_language()
    {
        $language = $this->service->detectLanguage('Shampoo');
        $this->assertEquals('en', $language);
    }

    /** @test */
    public function it_detects_arabic_language()
    {
        $language = $this->service->detectLanguage('شامبو');
        $this->assertEquals('ar', $language);
    }

    /** @test */
    public function it_finds_exact_matches()
    {
        $result = $this->service->searchCategorized('Shampoo', 'en', 34, 3);
        
        $this->assertArrayHasKey('results', $result);
        $this->assertArrayHasKey('exact', $result['results']);
        $this->assertNotEmpty($result['results']['exact']);
        $this->assertEquals(100, $result['results']['exact'][0]['confidence_score']);
    }

    /** @test */
    public function it_finds_like_matches()
    {
        $result = $this->service->searchCategorized('Shampo', 'en', 34, 3);
        
        $this->assertArrayHasKey('like', $result['results']);
        $this->assertNotEmpty($result['results']['like']);
        $this->assertGreaterThanOrEqual(50, $result['results']['like'][0]['confidence_score']);
        $this->assertLessThan(100, $result['results']['like'][0]['confidence_score']);
    }

    /** @test */
    public function it_returns_categorized_results_structure()
    {
        $result = $this->service->searchCategorized('Shampoo', 'en', 34, 3);
        
        $this->assertArrayHasKey('results', $result);
        $this->assertArrayHasKey('metadata', $result);
        $this->assertArrayHasKey('exact', $result['results']);
        $this->assertArrayHasKey('like', $result['results']);
        $this->assertArrayHasKey('synonym', $result['results']);
    }

    /** @test */
    public function it_finds_country_by_name_exact()
    {
        $country = $this->service->findCountryByName('Saudi Arabia');
        
        $this->assertNotNull($country);
        $this->assertEquals('Saudi Arabia', $country->country_name);
        $this->assertEquals('SA', $country->code);
    }

    /** @test */
    public function it_finds_country_by_name_fuzzy()
    {
        $country = $this->service->findCountryByName('Saudi');
        
        $this->assertNotNull($country);
        $this->assertEquals('Saudi Arabia', $country->country_name);
    }

    /** @test */
    public function it_returns_null_for_invalid_country()
    {
        $country = $this->service->findCountryByName('Invalid Country Name XYZ');
        $this->assertNull($country);
    }

    /** @test */
    public function it_filters_by_country()
    {
        $result = $this->service->searchCategorized('Shampoo', 'en', 34, null);
        
        foreach ($result['results']['exact'] as $product) {
            $this->assertEquals(34, $product['country_id']);
        }
    }

    /** @test */
    public function it_filters_by_class()
    {
        $result = $this->service->searchCategorized('Shampoo', 'en', null, 3);
        
        foreach ($result['results']['exact'] as $product) {
            $this->assertEquals(3, $product['class']);
        }
    }

    /** @test */
    public function it_includes_execution_time_in_metadata()
    {
        $result = $this->service->searchCategorized('Shampoo', 'en', 34, 3);
        
        $this->assertArrayHasKey('execution_time_ms', $result['metadata']);
        $this->assertGreaterThan(0, $result['metadata']['execution_time_ms']);
    }

    /** @test */
    public function it_validates_language_parameter()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->searchCategorized('Shampoo', 'invalid', 34, 3);
    }

    /** @test */
    public function it_handles_empty_search_term()
    {
        $this->expectException(\Exception::class);
        $this->service->searchCategorized('', 'en', 34, 3);
    }

    /** @test */
    public function it_returns_unique_results_no_duplicates()
    {
        $result = $this->service->searchCategorized('Shampoo', 'en', 34, 3);
        
        $allIds = [];
        foreach ($result['results'] as $category => $products) {
            foreach ($products as $product) {
                $allIds[] = $product['id'];
            }
        }
        
        $uniqueIds = array_unique($allIds);
        $this->assertEquals(count($allIds), count($uniqueIds));
    }

    /** @test */
    public function it_caches_country_lookups()
    {
        // First call
        $country1 = $this->service->findCountryByName('Saudi Arabia');
        
        // Check cache exists
        $cacheKey = 'country_lookup:' . md5(strtolower('Saudi Arabia'));
        $this->assertTrue(Cache::has($cacheKey));
        
        // Second call should use cache
        $country2 = $this->service->findCountryByName('Saudi Arabia');
        
        $this->assertEquals($country1->id, $country2->id);
    }

    /** @test */
    public function it_handles_arabic_text_correctly()
    {
        $result = $this->service->searchCategorized('شامبو', 'ar', 34, 3);
        
        $this->assertNotEmpty($result['results']['exact']);
        $this->assertEquals('ar', $result['metadata']['language']);
    }
}

