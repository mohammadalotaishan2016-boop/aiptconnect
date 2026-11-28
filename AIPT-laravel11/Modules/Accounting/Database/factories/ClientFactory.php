<?php

namespace Modules\Accounting\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Accounting\Entities\Client;
use App\Models\Country;
use App\Models\User;

class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition()
    {
        $firstName = $this->faker->firstName();
        $lastName = $this->faker->lastName();
        $companyName = $this->faker->company();
        
        return [
            'reference' => strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1) . $this->faker->unique()->numberBetween(1000, 9999)),
            'name' => $this->faker->randomElement([
                $firstName . ' ' . $lastName,
                $companyName,
                $firstName . ' ' . $lastName . ' & Associates',
                $companyName . ' LLC'
            ]),
            'email' => $this->faker->optional(0.8)->safeEmail(),
            'phone' => $this->faker->optional(0.7)->phoneNumber(),
            'billing_address' => $this->faker->optional(0.6)->address(),
            'country_id' => Country::inRandomOrder()->first()?->id ?? Country::first()?->id,
            'added_by' => User::inRandomOrder()->first()?->id ?? User::first()?->id,
        ];
    }

    /**
     * Indicate that the client is a company.
     */
    public function company()
    {
        return $this->state(function (array $attributes) {
            return [
                'name' => $this->faker->company(),
                'email' => $this->faker->companyEmail(),
            ];
        });
    }

    /**
     * Indicate that the client is an individual.
     */
    public function individual()
    {
        return $this->state(function (array $attributes) {
            return [
                'name' => $this->faker->name(),
                'email' => $this->faker->safeEmail(),
            ];
        });
    }
} 