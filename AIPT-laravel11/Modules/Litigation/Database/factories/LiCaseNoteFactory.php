<?php

namespace Modules\Litigation\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Litigation\Entities\LiCaseNote;
use Modules\Litigation\Entities\LiCases;

class LiCaseNoteFactory extends Factory
{
    protected $model = LiCaseNote::class;

    public function definition()
    {
        return [
            'case_id' => LiCases::factory(),
            'note' => $this->faker->sentence(),
        ];
    }

    public function deleted($userId = null): self
    {
        return $this->state(fn () => ['deleted_at' => now(), 'deleted_by' => $userId]);
    }
}
