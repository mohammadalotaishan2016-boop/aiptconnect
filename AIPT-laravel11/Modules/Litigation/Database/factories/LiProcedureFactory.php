<?php

namespace Modules\Litigation\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Litigation\Entities\LiProcedure;

class LiProcedureFactory extends Factory
{
    protected $model = LiProcedure::class;

    public function definition()
    {
        return [
            'procedure_name' => 'Procedure ' . $this->faker->unique()->numberBetween(1, 999999),
        ];
    }
}
