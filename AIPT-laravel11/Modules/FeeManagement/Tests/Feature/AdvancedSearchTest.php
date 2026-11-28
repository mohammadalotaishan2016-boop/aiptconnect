<?php

namespace Modules\FeeManagement\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdvancedSearchTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();

        // 🧹 تفريغ الجداول قبل كل اختبار لتجنب التكرار
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('countries')->truncate();
        DB::table('fee_categories')->truncate();
        DB::table('fee_types')->truncate();
        DB::table('official_fees')->truncate();
        DB::table('attorney_fees')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /** @test */
    public function it_returns_official_fees_only_when_fee_type_is_official()
    {

            $this->actingAs(\App\Models\User::factory()->create()); // 🔹 تسجيل دخول وهمي

        DB::table('countries')->insert(['id' => 1, 'country_name' => 'Egypt']);
        DB::table('fee_categories')->insert(['id' => 1, 'name' => 'Filing']);
        DB::table('fee_types')->insert(['id' => 1, 'name' => 'Application', 'category_id' => 1]);
        DB::table('official_fees')->insert([
            'id' => 1,
            'country_id' => 1,
            'fee_type_id' => 1,
            'base_amount' => 100,
            'currency' => 'USD',
            'status' => 'active',
        ]);

        $response = $this->json('POST', 'fee-management/search-advanced', [
            'country_id' => 1,
            'fee_type' => 'official',
        ]);

        $response->assertStatus(200);
        $response->assertJsonFragment(['fee_type' => 'Official']);
        $response->assertJsonMissing(['fee_type' => 'Attorney']);
    }

    /** @test */
    public function it_returns_attorney_fees_only_when_fee_type_is_attorney()
    {
            $this->actingAs(\App\Models\User::factory()->create()); // 🔹 تسجيل دخول وهمي

        DB::table('countries')->insert(['id' => 1, 'country_name' => 'Egypt']);
        DB::table('fee_categories')->insert(['id' => 1, 'name' => 'Renewal']);
        DB::table('fee_types')->insert(['id' => 1, 'name' => 'Renewal', 'category_id' => 1]);
        DB::table('attorney_fees')->insert([
            'id' => 1,
            'country_id' => 1,
            'fee_type_id' => 1,
            'base_amount' => 200,
            'currency' => 'EUR',
            'status' => 'active',
        ]);

        $response = $this->json('POST', 'fee-management/search-advanced', [
            'country_id' => 1,
            'fee_type' => 'attorney',
        ]);

        $response->assertStatus(200);
        $response->assertJsonFragment(['fee_type' => 'Attorney']);
        $response->assertJsonMissing(['fee_type' => 'Official']);
    }

    /** @test */
    public function it_returns_both_official_and_attorney_when_fee_type_is_both()
    {
            $this->actingAs(\App\Models\User::factory()->create()); // 🔹 تسجيل دخول وهمي

        DB::table('countries')->insert(['id' => 1, 'country_name' => 'Egypt']);
        DB::table('fee_categories')->insert(['id' => 1, 'name' => 'General']);
        DB::table('fee_types')->insert(['id' => 1, 'name' => 'Trademark', 'category_id' => 1]);

        DB::table('official_fees')->insert([
            'id' => 1,
            'country_id' => 1,
            'fee_type_id' => 1,
            'base_amount' => 150,
            'currency' => 'USD',
            'status' => 'active',
        ]);

        DB::table('attorney_fees')->insert([
            'id' => 1,
            'country_id' => 1,
            'fee_type_id' => 1,
            'base_amount' => 250,
            'currency' => 'EUR',
            'status' => 'active',
        ]);

        $response = $this->json('POST', 'fee-management/search-advanced', [
            'country_id' => 1,
            'fee_type' => 'both',
        ]);

        $response->assertStatus(200);
        $response->assertJsonFragment(['fee_type' => 'Official']);
        $response->assertJsonFragment(['fee_type' => 'Attorney']);
    }
}
