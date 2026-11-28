<?php

namespace Modules\Tasks\Services\Syncers;

use Modules\Tasks\Entities\Task;

interface ExternalRecordSyncer
{
    public function alias(): string;

    public function label(): string;

    /** Validate that this task can spawn a record now (e.g., needed fields present). */
    public function canSpawn(Task $task, array $payload = []): bool;

    /** Form fields the UI should present to the user before spawning. */
    public function fields(): array;

    /** @throws SpawnException */
    public function spawn(Task $task, array $payload = []): SpawnResult;
}
