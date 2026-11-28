<?php

namespace Modules\TaskOps\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\TaskOps\Entities\ChecklistTemplate;
use Modules\TaskOps\Entities\ChecklistTemplateLine;
use Modules\TaskOps\Entities\TaskTemplate;
use Modules\TaskOps\Entities\TaskTemplateChecklistLine;

class TaskOpsChecklistTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $tm = ChecklistTemplate::firstOrCreate(
            ['slug' => 'trademark-filing'],
            ['name' => 'Trademark filing']
        );
        if ($tm->lines()->count() === 0) {
            foreach ([
                'Client details verified',
                'Classes and goods confirmed',
                'POA / documents collected',
                'Filing submitted',
            ] as $i => $label) {
                ChecklistTemplateLine::create([
                    'template_id' => $tm->id,
                    'label' => $label,
                    'position' => $i,
                ]);
            }
        }

        $pt = ChecklistTemplate::firstOrCreate(
            ['slug' => 'patent-deadline'],
            ['name' => 'Patent deadline / annuity']
        );
        if ($pt->lines()->count() === 0) {
            foreach ([
                'Matter identified and docket checked',
                'Fees and instructions confirmed',
                'Action completed and file updated',
            ] as $i => $label) {
                ChecklistTemplateLine::create([
                    'template_id' => $pt->id,
                    'label' => $label,
                    'position' => $i,
                ]);
            }
        }

        $sec = ChecklistTemplate::firstOrCreate(
            ['slug' => 'secretary-prep'],
            ['name' => 'Secretary data preparation']
        );
        if ($sec->lines()->count() === 0) {
            foreach ([
                'Data preparation form complete',
                'PDF / attachments checked',
                'Handoff to attorney noted',
            ] as $i => $label) {
                ChecklistTemplateLine::create([
                    'template_id' => $sec->id,
                    'label' => $label,
                    'position' => $i,
                ]);
            }
        }

        $ttTm = TaskTemplate::firstOrCreate(
            ['name' => 'Trademark filing (default)'],
            [
                'department_id' => null,
                'default_title' => 'Trademark filing — review & submit',
                'default_description' => "Confirm classes and client details; complete checklist before filing.",
                'default_priority' => 'high',
                'default_work_domain' => 'trademarks',
                'due_relative_minutes' => 2880,
                'require_assignee' => true,
                'checklist_template_id' => $tm->id,
                'is_active' => true,
                'sort_order' => 10,
            ]
        );
        if ($ttTm->checklistLines()->count() === 0) {
            foreach (['Client sign-off recorded', 'Filing receipt attached to matter'] as $pos => $label) {
                TaskTemplateChecklistLine::create([
                    'task_template_id' => $ttTm->id,
                    'label' => $label,
                    'position' => $pos,
                ]);
            }
        }

        $ttPt = TaskTemplate::firstOrCreate(
            ['name' => 'Patent deadline follow-up'],
            [
                'department_id' => null,
                'default_title' => 'Patent / annuity action',
                'default_description' => 'Verify docket dates and client instructions.',
                'default_priority' => 'urgent',
                'default_work_domain' => 'patents',
                'due_relative_minutes' => 1440,
                'require_assignee' => true,
                'checklist_template_id' => $pt->id,
                'is_active' => true,
                'sort_order' => 20,
            ]
        );
        if ($ttPt->checklistLines()->count() === 0) {
            TaskTemplateChecklistLine::create([
                'task_template_id' => $ttPt->id,
                'label' => 'Confirm annuity amount with finance',
                'position' => 0,
            ]);
        }

        $ttSec = TaskTemplate::firstOrCreate(
            ['name' => 'Secretary handoff'],
            [
                'department_id' => null,
                'default_title' => 'Secretary preparation & handoff',
                'default_description' => null,
                'default_priority' => 'medium',
                'default_work_domain' => 'secretary',
                'due_relative_minutes' => null,
                'require_assignee' => false,
                'checklist_template_id' => $sec->id,
                'is_active' => true,
                'sort_order' => 30,
            ]
        );
        if ($ttSec->checklistLines()->count() === 0) {
            foreach (['Notify attorney when package is ready', 'Archive reference copy'] as $pos => $label) {
                TaskTemplateChecklistLine::create([
                    'task_template_id' => $ttSec->id,
                    'label' => $label,
                    'position' => $pos,
                ]);
            }
        }
    }
}
