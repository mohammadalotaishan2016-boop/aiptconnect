<?php

namespace Modules\Litigation\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Litigation\Entities\LiCourtHearing;
use Modules\Litigation\Entities\LiCases;

class LiCourtHearingFactory extends Factory
{
    protected $model = LiCourtHearing::class;

    public function definition()
    {
        return [
            'case_id' => LiCases::factory(),
            'hearing_date' => now()->addDays(7),
            'court_name' => $this->faker->city() . ' Court',
            'judge_name' => $this->faker->name(),
            'status' => 'Scheduled',
        ];
    }

    public function completed($userId = null): self
    {
        return $this->state(fn () => ['completed_at' => now(), 'completed_by' => $userId]);
    }
}
