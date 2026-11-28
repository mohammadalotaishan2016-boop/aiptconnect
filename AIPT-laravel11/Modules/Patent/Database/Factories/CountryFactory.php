<?php

namespace Modules\Patent\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Patent\Entities\Country;

class CountryFactory extends Factory
{
    protected $model = Country::class;

    public function definition()
    {
        return [
            'name' => $this->faker->country,
            'code' => $this->faker->countryCode,
        ];
    }
}
