<?php

namespace Modules\Litigation\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Litigation\Entities\LiCaseAuditLog;
use Modules\Litigation\Entities\LiCases;
use App\Models\User;

class LiCaseAuditLogFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = LiCaseAuditLog::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $actions = [
            'created', 'updated', 'deleted', 'status_changed', 
            'assigned', 'procedure_changed', 'file_uploaded', 
            'note_added', 'client_changed', 'associate_changed'
        ];

        $fieldNames = [
            'title', 'case_number', 'case_type', 'status', 
            'client_id', 'associate_id', 'procedure_id', 
            'description', 'priority', 'deadline'
        ];

        $action = $this->faker->randomElement($actions);
        $fieldName = $this->faker->randomElement($fieldNames);

        return [
            'case_id' => 1, // Default case ID, should be replaced with actual case ID
            'user_id' => 1, // Default user ID, should be replaced with actual user ID
            'action' => $action,
            'field_name' => $action === 'updated' ? $fieldName : null,
            'old_value' => $action === 'updated' ? $this->faker->sentence() : null,
            'new_value' => $action === 'updated' ? $this->faker->sentence() : null,
            'description' => $this->faker->sentence(),
            'changes' => $action === 'updated' ? [
                $fieldName => [
                    'old' => $this->faker->sentence(),
                    'new' => $this->faker->sentence()
                ]
            ] : null,
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
        ];
    }

    /**
     * Indicate that the audit log is for a case creation.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function created()
    {
        return $this->state(function (array $attributes) {
            return [
                'action' => 'created',
                'field_name' => null,
                'old_value' => null,
                'new_value' => null,
                'description' => 'Case was created',
            ];
        });
    }

    /**
     * Indicate that the audit log is for a case update.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function updated()
    {
        return $this->state(function (array $attributes) {
            $fieldName = $this->faker->randomElement(['title', 'case_number', 'status', 'description']);
            return [
                'action' => 'updated',
                'field_name' => $fieldName,
                'old_value' => $this->faker->sentence(),
                'new_value' => $this->faker->sentence(),
                'description' => ucfirst($fieldName) . ' was updated',
                'changes' => [
                    $fieldName => [
                        'old' => $this->faker->sentence(),
                        'new' => $this->faker->sentence()
                    ]
                ],
            ];
        });
    }

    /**
     * Indicate that the audit log is for a status change.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function statusChanged()
    {
        return $this->state(function (array $attributes) {
            $statuses = ['pending', 'in_progress', 'completed', 'cancelled', 'on_hold'];
            return [
                'action' => 'status_changed',
                'field_name' => 'status',
                'old_value' => $this->faker->randomElement($statuses),
                'new_value' => $this->faker->randomElement($statuses),
                'description' => 'Case status was changed',
            ];
        });
    }
}
