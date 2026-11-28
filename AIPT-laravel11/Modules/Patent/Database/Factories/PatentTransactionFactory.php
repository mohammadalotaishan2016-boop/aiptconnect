<?php

namespace Modules\Patent\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Patent\Entities\PatentTransaction;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Entities\Country;

class PatentTransactionFactory extends Factory
{
    protected $model = PatentTransaction::class;

    public function definition()
    {
        return [
            'patent_id' => PatentTicket::factory(),
            'transaction_type_id' => $this->faker->numberBetween(1, 10),
            'aipt_ref' => $this->faker->regexify('[A-Z]{3}-[0-9]{6}'),
            'country' => $this->faker->countryCode,
            'amount' => $this->faker->randomFloat(2, 100, 10000),
            'currency' => $this->faker->randomElement(['USD', 'EUR', 'GBP', 'JPY', 'CAD']),
            'exchange_rate' => $this->faker->randomFloat(4, 0.5, 2.0),
            'transaction_date' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'deadline' => $this->faker->dateTimeBetween('now', '+1 year'),
            'bill_deadline' => $this->faker->dateTimeBetween('now', '+6 months'),
            'description' => $this->faker->sentence,
            'payment_method' => $this->faker->randomElement(['Bank Transfer', 'Credit Card', 'Check', 'Cash']),
            'transaction_reference' => $this->faker->regexify('[A-Z0-9]{10}'),
            'invoice_no' => $this->faker->regexify('INV-[0-9]{6}'),
            'status' => $this->faker->randomElement(['pending', 'approved', 'rejected', 'paid', 'overdue']),
            'bill_status' => $this->faker->randomElement(['not_billed', 'billed', 'paid', 'overdue']),
            'has_bills' => $this->faker->boolean,
            'stages' => json_encode([
                'stage1' => $this->faker->word,
                'stage2' => $this->faker->word,
            ]),
            'role_ranks' => json_encode([
                'manager' => 1,
                'director' => 2,
                'ceo' => 3,
            ]),
            'created_by' => null,
            'approved_by' => $this->faker->optional()->numberBetween(1, 5),
            'approved_at' => $this->faker->optional()->dateTimeBetween('-6 months', 'now'),
        ];
    }

    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'pending',
                'bill_status' => 'not_billed',
                'approved_by' => null,
                'approved_at' => null,
            ];
        });
    }

    public function approved()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'approved',
                'bill_status' => 'billed',
                'approved_by' => 1,
                'approved_at' => now(),
            ];
        });
    }

    public function paid()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'paid',
                'bill_status' => 'paid',
                'approved_by' => 1,
                'approved_at' => now()->subDays(30),
            ];
        });
    }

    public function rejected()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'rejected',
                'bill_status' => 'not_billed',
                'approved_by' => 1,
                'approved_at' => now(),
            ];
        });
    }

    public function overdue()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'overdue',
                'bill_status' => 'pending',
                'deadline' => now()->subDays(30),
                'bill_deadline' => now()->subDays(15),
            ];
        });
    }

    public function highAmount()
    {
        return $this->state(function (array $attributes) {
            return [
                'amount' => $this->faker->randomFloat(2, 50000, 100000),
                'amount_usd' => $this->faker->randomFloat(2, 50000, 100000),
            ];
        });
    }

    public function withHighAmount()
    {
        return $this->highAmount();
    }
}
