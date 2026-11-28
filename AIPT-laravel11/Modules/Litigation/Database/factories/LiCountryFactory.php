<?php

namespace Modules\Litigation\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Litigation\Entities\LiCountry;

class LiCountryFactory extends Factory
{
    protected $model = LiCountry::class;

    public function definition()
    {
        return [
            'name' => $this->faker->unique()->country() . ' ' . $this->faker->unique()->numberBetween(1, 999999),
            'code' => strtoupper($this->faker->unique()->lexify('???')),
        ];
    }
}
