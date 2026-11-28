<?php

namespace Modules\Litigation\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Litigation\Entities\LiCases;

class LiCasesFactory extends Factory
{
    protected $model = LiCases::class;

    public function definition()
    {
        return [
            'aiptref' => 'LIT-' . $this->faker->unique()->numerify('######'),
            'department' => 4,
            'case_number' => $this->faker->numerify('CN-####'),
            'title' => $this->faker->sentence(3),
            'status' => 'Open',
            'transrelated' => 0,
            'next_procedure_date' => now()->addDays(10),
        ];
    }

    /** A case with a pending procedure, as listed on the dashboard and the deadlines pages. */
    public function withProcedure($procedureId, $date = null): self
    {
        return $this->state(fn () => [
            'procedure_id' => $procedureId,
            'next_procedure_date' => $date ?? now()->addDays(5),
        ]);
    }
}
