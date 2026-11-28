<?php

namespace Modules\TradeMarks\Database\Factories;

use Modules\TradeMarks\Entities\POATemplate;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Country;
use App\Models\User;

class POATemplateFactory extends Factory
{
    protected $model = POATemplate::class;

    public function definition()
    {
        return [
            'template_name' => $this->faker->sentence(4),
            'country_id' => Country::factory(),
            'template_content' => '<p>I, {client_name}, authorize {associate_name} to register {trademark_name} in {country_name}.</p>',
            'available_variables' => ['client_name', 'associate_name', 'trademark_name', 'country_name'],
            'description' => $this->faker->sentence(),
            'is_active' => true,
            'requires_signature' => false,
            'signature_field_label' => 'Authorized Signature',
            'signature_instructions' => null,
            'added_by' => User::factory(),
        ];
    }

    public function withSignature()
    {
        return $this->state(function (array $attributes) {
            return [
                'requires_signature' => true,
                'signature_field_label' => 'Client Signature',
                'signature_instructions' => 'Please sign below to authorize',
            ];
        });
    }

    public function inactive()
    {
        return $this->state(function (array $attributes) {
            return [
                'is_active' => false,
            ];
        });
    }
}






