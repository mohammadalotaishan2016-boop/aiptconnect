<?php

namespace Modules\Patent\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Patent\Entities\ApplicationChange;
use Carbon\Carbon;

class ApplicationChangeFactory extends Factory
{
    protected $model = ApplicationChange::class;

    public function definition()
    {
        $changeTypes = [
            'create', 'update', 'delete', 'status_change', 
            'client_added', 'client_removed', 'applicant_added', 
            'applicant_removed', 'country_added', 'country_removed',
            'country_details_updated', 'assignment_changed', 
            'deadline_updated', 'attachment_uploaded', 'comment_added'
        ];

        $sections = [
            'basic_info', 'client_info', 'applicant_info', 'country_info',
            'financial_info', 'deadline_info', 'attachment_info', 'status_info'
        ];

        $severities = ['low', 'medium', 'high', 'critical'];

        $changeType = $this->faker->randomElement($changeTypes);
        $fieldName = $this->faker->randomElement([
            'application_title', 'aipt_ref', 'client_ref', 'pct_no', 
            'pct_date', 'application_status', 'annual_fee_status',
            'assigned_to', 'associate_id', 'procedure_id'
        ]);

        return [
            'application_id' => $this->faker->numberBetween(1, 100),
            'application_type' => 'pt_patent_tkts',
            'change_type' => $changeType,
            'field_name' => $this->faker->optional(0.8)->randomElement([$fieldName, null]),
            'old_value' => $this->faker->optional(0.7)->sentence(5),
            'new_value' => $this->faker->optional(0.7)->sentence(5),
            'metadata' => $this->generateMetadata($changeType),
            'section' => $this->faker->randomElement($sections),
            'severity' => $this->faker->randomElement($severities),
            'description' => $this->faker->optional(0.6)->sentence(10),
            'is_system_change' => $this->faker->boolean(20),
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
            'changed_by' => $this->faker->numberBetween(1, 10),
            'changed_at' => $this->faker->dateTimeBetween('-6 months', 'now'),
        ];
    }

    public function create()
    {
        return $this->state(function (array $attributes) {
            return [
                'change_type' => 'create',
                'field_name' => null,
                'old_value' => null,
                'new_value' => null,
                'severity' => 'low',
                'is_system_change' => false,
            ];
        });
    }

    public function update()
    {
        return $this->state(function (array $attributes) {
            return [
                'change_type' => 'update',
                'field_name' => $this->faker->randomElement([
                    'application_title', 'aipt_ref', 'client_ref', 'pct_no'
                ]),
                'old_value' => $this->faker->sentence(3),
                'new_value' => $this->faker->sentence(3),
                'severity' => $this->faker->randomElement(['low', 'medium']),
            ];
        });
    }

    public function statusChange()
    {
        return $this->state(function (array $attributes) {
            return [
                'change_type' => 'status_change',
                'field_name' => 'application_status',
                'old_value' => $this->faker->randomElement(['Pending', 'Active']),
                'new_value' => $this->faker->randomElement(['Active', 'Granted', 'Abandoned']),
                'severity' => $this->faker->randomElement(['medium', 'high']),
            ];
        });
    }

    public function critical()
    {
        return $this->state(function (array $attributes) {
            return [
                'severity' => 'critical',
                'change_type' => $this->faker->randomElement(['status_change', 'delete']),
                'is_system_change' => false,
            ];
        });
    }

    public function systemChange()
    {
        return $this->state(function (array $attributes) {
            return [
                'is_system_change' => true,
                'changed_by' => 1, // System user
                'severity' => 'low',
            ];
        });
    }

    public function recent()
    {
        return $this->state(function (array $attributes) {
            return [
                'changed_at' => $this->faker->dateTimeBetween('-7 days', 'now'),
            ];
        });
    }

    public function forApplication($applicationId)
    {
        return $this->state(function (array $attributes) use ($applicationId) {
            return [
                'application_id' => $applicationId,
            ];
        });
    }

    public function inSection($section)
    {
        return $this->state(function (array $attributes) use ($section) {
            return [
                'section' => $section,
            ];
        });
    }

    private function generateMetadata($changeType)
    {
        $metadata = [
            'change_type' => $changeType,
            'timestamp' => now()->toISOString(),
        ];

        switch ($changeType) {
            case 'client_added':
            case 'client_removed':
                $metadata['client_id'] = $this->faker->numberBetween(1, 100);
                break;
            case 'applicant_added':
            case 'applicant_removed':
                $metadata['applicant_id'] = $this->faker->numberBetween(1, 100);
                break;
            case 'country_added':
            case 'country_removed':
                $metadata['country_id'] = $this->faker->numberBetween(1, 50);
                break;
            case 'attachment_uploaded':
                $metadata['file_name'] = $this->faker->word() . '.' . $this->faker->fileExtension();
                $metadata['file_size'] = $this->faker->numberBetween(1024, 10485760); // 1KB to 10MB
                break;
            case 'assignment_changed':
                $metadata['old_assigned_to'] = $this->faker->numberBetween(1, 10);
                $metadata['new_assigned_to'] = $this->faker->numberBetween(1, 10);
                break;
        }

        return $metadata;
    }
}
