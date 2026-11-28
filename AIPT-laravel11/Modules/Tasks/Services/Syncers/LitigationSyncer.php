<?php

namespace Modules\Tasks\Services\Syncers;

use Modules\Litigation\Entities\LiRequests;
use Modules\Tasks\Entities\Task;

class LitigationSyncer extends AbstractSyncer
{
    public function alias(): string
    {
        return 'litigation';
    }

    public function label(): string
    {
        return 'Litigation Request';
    }

    public function fields(): array
    {
        return [
            ['name' => 'name',    'label' => 'Contact Name',  'type' => 'text', 'required' => true],
            ['name' => 'email',   'label' => 'Email',         'type' => 'email'],
            ['name' => 'phone',   'label' => 'Phone',         'type' => 'text'],
            ['name' => 'subject', 'label' => 'Subject',       'type' => 'text'],
            ['name' => 'type',    'label' => 'Request Type',  'type' => 'text'],
        ];
    }

    public function canSpawn(Task $task, array $payload = []): bool
    {
        return ! empty($payload['name']);
    }

    public function spawn(Task $task, array $payload = []): SpawnResult
    {
        if (! class_exists(LiRequests::class)) {
            throw new SpawnException('Litigation module is not installed.');
        }

        if (! $this->canSpawn($task, $payload)) {
            throw new SpawnException('name is required to spawn a litigation request.');
        }

        $req = new LiRequests();
        $req->type        = $payload['type'] ?? 'task_spawn';
        $req->name        = (string) $payload['name'];
        $req->email       = $payload['email'] ?? null;
        $req->phone       = $payload['phone'] ?? null;
        $req->subject     = $payload['subject'] ?? $this->safeTitle($task, 200);
        $req->message     = (string) ($task->description ?: 'Spawned from Task ' . $task->reference);
        $req->added_by    = auth()->id();
        $req->related_TKT = $task->reference;
        $req->save();

        return new SpawnResult(
            targetType: \Modules\Litigation\Entities\LiRequests::class,
            targetId: (int) $req->id,
            targetLabel: 'LI Request: ' . $req->subject,
            meta: ['type' => $req->type],
        );
    }
}
