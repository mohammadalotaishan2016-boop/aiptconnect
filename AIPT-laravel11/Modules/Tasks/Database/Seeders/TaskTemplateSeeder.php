<?php

namespace Modules\Tasks\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Tasks\Entities\TaskTemplate;

class TaskTemplateSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('tasks.seed_demo_templates', false)) {
            return;
        }

        TaskTemplate::query()->updateOrCreate(
            ['workspace_id' => null, 'slug' => 'filing-tm'],
            [
                'name'       => 'Filing TM',
                'sort_order' => 10,
                'definition' => [
                    'default_title'       => 'Trademark filing',
                    'default_description' => 'Standard checklist for filing a trademark application.',
                    'checklists'          => [
                        [
                            'title' => 'Trademark filing',
                            'items' => [
                                ['label' => 'Run availability / clearance search'],
                                ['label' => 'Confirm classes and goods/services wording'],
                                ['label' => 'Collect applicant details and logo / mark specimen'],
                                ['label' => 'Prepare filing forms and POA (if required)'],
                                ['label' => 'Internal review and client approval'],
                                ['label' => 'Submit application to IP office'],
                                ['label' => 'Track filing receipt and application number'],
                                ['label' => 'Respond to formalities / examination actions'],
                                ['label' => 'Monitor publication / opposition window'],
                                ['label' => 'Record registration certificate and renewals calendar'],
                            ],
                        ],
                    ],
                ],
            ]
        );
    }
}
