<?php

namespace Modules\Patent\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Patent\Entities\PatentTicket;

class PatentTicketFactory extends Factory
{
    protected $model = PatentTicket::class;

    public function definition()
    {
        return [
            'application_status' => $this->faker->randomElement(['Active', 'Pending', 'Approved', 'Rejected']),
            'service_type_id' => $this->faker->numberBetween(1, 5),
            'client_ref' => $this->faker->optional()->regexify('CLIENT-[0-9]{3}'),
            'aipt_ref' => 'TEST-' . $this->faker->unique()->numberBetween(10000, 99999),
            'application_title' => $this->faker->sentence(6),
            'pct_no' => $this->faker->optional()->regexify('PCT/[A-Z]{2}[0-9]{4}/[0-9]{6}'),
            'pct_date' => $this->faker->optional()->dateTimeBetween('-2 years', 'now'),
            'annual_fees' => $this->faker->randomFloat(2, 100, 5000),
            'next_annual_fee_date' => $this->faker->optional()->dateTimeBetween('now', '+1 year'),
            'annual_fee_year' => $this->faker->numberBetween(2020, 2030),
            'annual_fee_status' => $this->faker->randomElement(['pending', 'paid', 'overdue', 'waived']),
            'total_annual_fees_paid' => $this->faker->randomFloat(2, 0, 5000),
            'last_annual_fee_paid_date' => $this->faker->optional()->dateTimeBetween('-1 year', 'now'),
            'associate_id' => $this->faker->numberBetween(1, 5),
            'procedure_id' => $this->faker->numberBetween(1, 5),
            'methode_id' => $this->faker->numberBetween(1, 3),
            'attachment' => $this->faker->optional()->url,
            'added_by' => 1,
        ];
    }

    public function active()
    {
        return $this->state(function (array $attributes) {
            return [
                'application_status' => 'Active',
                'legal_status' => 'Filed',
            ];
        });
    }

    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'application_status' => 'Pending',
                'legal_status' => 'Published',
            ];
        });
    }

    public function approved()
    {
        return $this->state(function (array $attributes) {
            return [
                'application_status' => 'Approved',
                'legal_status' => 'Granted',
                'grant_date' => now()->subDays(30),
            ];
        });
    }

    public function rejected()
    {
        return $this->state(function (array $attributes) {
            return [
                'application_status' => 'Rejected',
                'legal_status' => 'Filed',
            ];
        });
    }
}
