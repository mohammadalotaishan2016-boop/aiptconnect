<?php

namespace Modules\Litigation\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Litigation\Entities\LiDocument;
use Modules\Litigation\Entities\LiCases;

class LiDocumentFactory extends Factory
{
    protected $model = LiDocument::class;

    public function definition()
    {
        return [
            'case_id' => LiCases::factory(),
            'document_name' => $this->faker->sentence(3),
            'document_type' => 'attach',
            'file_path' => uniqid() . '.pdf',
        ];
    }

    public function deleted($userId = null): self
    {
        return $this->state(fn () => ['deleted_at' => now(), 'deleted_by' => $userId]);
    }
}
