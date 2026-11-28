<?php

namespace Modules\TradeMarks\Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\CreatesApplication;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // Additional module-specific setup can go here
        $this->artisan('migrate', ['--database' => 'testing']);
    }

    /**
     * Helper method to create authenticated user
     */
    protected function authenticatedUser($attributes = [])
    {
        $user = \App\Models\User::factory()->create($attributes);
        $this->actingAs($user);
        return $user;
    }

    /**
     * Helper method to create trademark with all required relationships
     */
    protected function createCompleteTrademarkData()
    {
        return [
            'client' => \App\Models\Client::factory()->create(),
            'country' => \App\Models\Country::factory()->create(),
            'procedure' => \App\Models\Procedure::factory()->create(),
            'methode' => \App\Models\Methode::factory()->create(),
            'associate' => \App\Models\Associate::factory()->create(),
            'applicant' => \App\Models\Applicant::factory()->create(),
        ];
    }
}






