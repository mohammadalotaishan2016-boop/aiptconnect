<?php

namespace Modules\Tasks\Services\Syncers;

use Modules\Tasks\Entities\Task;

abstract class AbstractSyncer implements ExternalRecordSyncer
{
    public function canSpawn(Task $task, array $payload = []): bool
    {
        return true;
    }

    public function fields(): array
    {
        return [];
    }

    protected function safeTitle(Task $task, int $max = 200): string
    {
        $t = trim((string) $task->title);
        if ($t === '') {
            $t = 'Task ' . $task->reference;
        }
        return mb_substr($t, 0, $max);
    }
}
