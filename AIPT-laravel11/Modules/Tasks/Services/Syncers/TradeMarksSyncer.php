<?php

namespace Modules\Tasks\Services\Syncers;

use App\Models\TradeMarkTicket;
use Modules\Tasks\Entities\Task;

class TradeMarksSyncer extends AbstractSyncer
{
    public function alias(): string
    {
        return 'trademarks';
    }

    public function label(): string
    {
        return 'Trademark Ticket';
    }

    public function fields(): array
    {
        return [
            ['name' => 'client_id',     'label' => 'Client ID',     'type' => 'number', 'required' => true],
            ['name' => 'country_id',    'label' => 'Country ID',    'type' => 'number'],
            ['name' => 'class',         'label' => 'Class',         'type' => 'text'],
            ['name' => 'trademark_name','label' => 'Trademark Name','type' => 'text'],
            ['name' => 'clientref',     'label' => 'Client Ref',    'type' => 'text'],
        ];
    }

    public function canSpawn(Task $task, array $payload = []): bool
    {
        return ! empty($payload['client_id']);
    }

    public function spawn(Task $task, array $payload = []): SpawnResult
    {
        if (! class_exists(TradeMarkTicket::class)) {
            throw new SpawnException('TradeMarks module is not installed.');
        }
        if (! $this->canSpawn($task, $payload)) {
            throw new SpawnException('client_id is required to spawn a trademark ticket.');
        }

        $tm = new TradeMarkTicket();
        $tm->client_id      = (int) $payload['client_id'];
        $tm->added_by       = auth()->id();
        $tm->country_id     = ! empty($payload['country_id']) ? (int) $payload['country_id'] : null;
        $tm->class          = $payload['class'] ?? null;
        $tm->trademark_name = $payload['trademark_name'] ?? $this->safeTitle($task, 200);
        $tm->clientref      = $payload['clientref'] ?? null;
        $tm->aiptref        = $task->reference;
        $tm->related_TKT    = $task->reference;
        $tm->save();

        return new SpawnResult(
            targetType: \App\Models\TradeMarkTicket::class,
            targetId: (int) $tm->id,
            targetLabel: 'TM: ' . ($tm->trademark_name ?: $tm->aiptref),
            meta: ['country_id' => $tm->country_id, 'class' => $tm->class],
        );
    }
}
