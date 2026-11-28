<?php

namespace Modules\Patent\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Patent\Entities\AnnualFeeDeadline;
use Carbon\Carbon;

class AnnualFeeDeadlineFactory extends Factory
{
    protected $model = AnnualFeeDeadline::class;

    public function definition()
    {
        $currencies = ['USD', 'EUR', 'GBP', 'EGP', 'AED'];
        $currency = $this->faker->randomElement($currencies);
        $feeAmount = $this->faker->randomFloat(2, 100, 5000);
        $dueDate = $this->faker->dateTimeBetween('now', '+1 year');

        return [
            'patent_id' => $this->faker->numberBetween(1, 100),
            'country_id' => $this->faker->numberBetween(1, 50),
            'fee_year' => $this->faker->numberBetween(1, 20),
            'due_date' => $dueDate,
            'fee_amount' => $feeAmount,
            'currency' => $currency,
            'status' => $this->faker->randomElement(['pending', 'paid', 'overdue', 'waived']),
            'paid_date' => $this->faker->optional(0.3)->dateTimeBetween('-6 months', 'now'),
            'paid_amount' => $this->faker->optional(0.3)->randomFloat(2, 100, 5000),
            'late_fees' => $this->faker->randomFloat(2, 0, 500),
            'total_amount_due' => $feeAmount + $this->faker->randomFloat(2, 0, 500),
            'invoice_id' => $this->faker->optional(0.4)->numberBetween(1, 1000),
            'notes' => $this->faker->optional(0.6)->sentence(15),
            'added_by' => $this->faker->numberBetween(1, 10),
            'client_confirmation_status' => $this->faker->randomElement(['pending', 'confirmed', 'rejected', 'under_review']),
            'client_confirmation_date' => $this->faker->optional(0.4)->dateTimeBetween('-3 months', 'now'),
            'client_confirmation_notes' => $this->faker->optional(0.3)->sentence(10),
            'reminder_sent_count' => $this->faker->numberBetween(0, 5),
            'last_reminder_sent' => $this->faker->optional(0.5)->dateTimeBetween('-1 month', 'now'),
        ];
    }

    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'pending',
                'client_confirmation_status' => 'pending',
                'paid_date' => null,
                'paid_amount' => null,
            ];
        });
    }

    public function paid()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'paid',
                'client_confirmation_status' => 'confirmed',
                'paid_date' => $this->faker->dateTimeBetween('-3 months', 'now'),
                'paid_amount' => $attributes['fee_amount'] + ($attributes['late_fees'] ?? 0),
            ];
        });
    }

    public function overdue()
    {
        return $this->state(function (array $attributes) {
            $overdueDays = $this->faker->numberBetween(1, 180);
            $lateFees = $this->calculateLateFees($attributes['fee_amount'], $overdueDays);
            
            return [
                'status' => 'overdue',
                'due_date' => Carbon::now()->subDays((int) $overdueDays),
                'late_fees' => $lateFees,
                'total_amount_due' => $attributes['fee_amount'] + $lateFees,
            ];
        });
    }

    public function waived()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'waived',
                'client_confirmation_status' => 'rejected',
                'paid_date' => null,
                'paid_amount' => null,
            ];
        });
    }

    public function needsConfirmation()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'pending',
                'client_confirmation_status' => 'pending',
                'due_date' => Carbon::now()->addDays($this->faker->numberBetween(1, 30)),
            ];
        });
    }

    public function withLateFees()
    {
        return $this->state(function (array $attributes) {
            $overdueDays = $this->faker->numberBetween(31, 180);
            $lateFees = $this->calculateLateFees($attributes['fee_amount'], $overdueDays);
            
            return [
                'due_date' => Carbon::now()->subDays((int) $overdueDays),
                'late_fees' => $lateFees,
                'total_amount_due' => $attributes['fee_amount'] + $lateFees,
            ];
        });
    }

    public function highPriority()
    {
        return $this->state(function (array $attributes) {
            return [
                'due_date' => Carbon::now()->addDays($this->faker->numberBetween(1, 7)),
                'status' => 'pending',
            ];
        });
    }

    public function critical()
    {
        return $this->state(function (array $attributes) {
            return [
                'due_date' => Carbon::now()->subDays($this->faker->numberBetween(1, 30)),
                'status' => 'overdue',
                'client_confirmation_status' => 'rejected',
            ];
        });
    }

    private function calculateLateFees($baseAmount, $overdueDays)
    {
        if ($overdueDays <= 30) {
            return $baseAmount * 0.10; // 10% for first 30 days
        } elseif ($overdueDays <= 90) {
            return $baseAmount * 0.25; // 25% for 31-90 days
        } elseif ($overdueDays <= 180) {
            return $baseAmount * 0.50; // 50% for 91-180 days
        } else {
            return $baseAmount * 1.00; // 100% for over 180 days
        }
    }
}
