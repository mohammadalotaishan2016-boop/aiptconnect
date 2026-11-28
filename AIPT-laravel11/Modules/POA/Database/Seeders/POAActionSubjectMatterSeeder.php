<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\POA\Entities\POAAction;
use Modules\POA\Entities\POASubjectMatter;

class POAActionSubjectMatterSeeder extends Seeder
{
    public function run(): void
    {
        $actionIds = POAAction::pluck('id');
        $subjectIds = POASubjectMatter::pluck('id');

        foreach ($actionIds as $actionId) {
            $action = POAAction::find($actionId);
            if ($action) {
                $action->subjectMatters()->sync($subjectIds);
            }
        }
    }
}
