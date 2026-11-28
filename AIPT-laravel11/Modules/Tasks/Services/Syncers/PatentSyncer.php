<?php

namespace Modules\Tasks\Services\Syncers;

use Modules\Patent\Entities\PatentTicket;
use Modules\Tasks\Entities\Task;

class PatentSyncer extends AbstractSyncer
{
    public function alias(): string
    {
        return 'patent';
    }

    public function label(): string
    {
        return 'Patent Ticket';
    }

    public function fields(): array
    {
        return [
            ['name' => 'application_status', 'label' => 'Application Status', 'type' => 'text'],
            ['name' => 'service_type_id',    'label' => 'Service Type ID',    'type' => 'number'],
            ['name' => 'client_ref',         'label' => 'Client Ref',         'type' => 'text'],
            ['name' => 'application_title',  'label' => 'Application Title',  'type' => 'text'],
        ];
    }

    public function spawn(Task $task, array $payload = []): SpawnResult
    {
        if (! class_exists(PatentTicket::class)) {
            throw new SpawnException('Patent module is not installed.');
        }

        $pt = new PatentTicket();
        $pt->application_status = $payload['application_status'] ?? 'draft';
        $pt->service_type_id    = ! empty($payload['service_type_id']) ? (int) $payload['service_type_id'] : null;
        $pt->client_ref         = $payload['client_ref'] ?? null;
        $pt->aipt_ref           = $task->reference;
        $pt->application_title  = $payload['application_title'] ?? $this->safeTitle($task, 200);
        $pt->added_by           = auth()->id();
        $pt->save();

        return new SpawnResult(
            targetType: \Modules\Patent\Entities\PatentTicket::class,
            targetId: (int) $pt->id,
            targetLabel: 'Patent: ' . ($pt->application_title ?: $pt->aipt_ref),
            meta: ['status' => $pt->application_status],
        );
    }
}
