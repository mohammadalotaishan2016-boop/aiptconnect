<?php

namespace Modules\Litigation\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Litigation\Entities\LiClient;

class LiClientFactory extends Factory
{
    protected $model = LiClient::class;

    public function definition()
    {
        return [
            'client_name' => $this->faker->company(),
            'email' => $this->faker->safeEmail(),
        ];
    }
}
