<?php

namespace Modules\Tasks\Services\Syncers;

use Modules\TeamWatch\Entities\Draft;
use Modules\Tasks\Entities\Task;

class TeamWatchSyncer extends AbstractSyncer
{
    public function alias(): string
    {
        return 'teamwatch';
    }

    public function label(): string
    {
        return 'TeamWatch Draft';
    }

    public function fields(): array
    {
        return [
            ['name' => 'status',         'label' => 'Status',         'type' => 'text'],
            ['name' => 'class',          'label' => 'Class',          'type' => 'text'],
            ['name' => 'filing_no',      'label' => 'Filing No.',     'type' => 'text'],
            ['name' => 'Applicant',      'label' => 'Applicant',      'type' => 'text'],
        ];
    }

    public function spawn(Task $task, array $payload = []): SpawnResult
    {
        if (! class_exists(Draft::class)) {
            throw new SpawnException('TeamWatch module is not installed.');
        }

        $d = new Draft();
        $d->status      = $payload['status'] ?? 'draft';
        $d->related_TKT = $task->reference;
        $d->class       = $payload['class'] ?? null;
        $d->filing_no   = $payload['filing_no'] ?? null;
        $d->Applicant   = $payload['Applicant'] ?? null;
        $d->save();

        return new SpawnResult(
            targetType: \Modules\TeamWatch\Entities\Draft::class,
            targetId: (int) $d->id,
            targetLabel: 'Draft #' . $d->id,
            meta: ['status' => $d->status],
        );
    }
}
