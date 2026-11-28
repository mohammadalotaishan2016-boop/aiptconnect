<?php

namespace Modules\Patent\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Patent\Entities\ServiceType;

class ServiceTypeFactory extends Factory
{
    protected $model = ServiceType::class;

    public function definition()
    {
        return [
            'service_name' => $this->faker->randomElement([
                'Patent Filing',
                'Patent Prosecution',
                'Patent Maintenance',
                'Patent Search',
                'Patent Analysis',
                'Patent Opposition',
                'Patent Appeal',
                'Patent Renewal',
            ]),
            'table_type' => 'pt_patent_tkts',
            'added_by' => 1,
        ];
    }
}
