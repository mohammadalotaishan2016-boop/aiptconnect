<?php

namespace Modules\Litigation\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Litigation\Entities\LiMethode;

class LiMethodeFactory extends Factory
{
    protected $model = LiMethode::class;

    public function definition()
    {
        return [
            '_methode_name' => 'Status ' . $this->faker->unique()->numberBetween(1, 999999),
            'color' => $this->faker->hexColor(),
        ];
    }
}
