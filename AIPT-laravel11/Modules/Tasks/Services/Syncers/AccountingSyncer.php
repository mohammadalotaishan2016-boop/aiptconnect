<?php

namespace Modules\Tasks\Services\Syncers;

use Modules\Accounting\Entities\Invoice;
use Modules\Tasks\Entities\Task;

class AccountingSyncer extends AbstractSyncer
{
    public function alias(): string
    {
        return 'accounting';
    }

    public function label(): string
    {
        return 'Accounting Invoice';
    }

    public function fields(): array
    {
        return [
            ['name' => 'client_id',   'label' => 'Client ID',     'type' => 'number', 'required' => true],
            ['name' => 'client_ref',  'label' => 'Client Ref',    'type' => 'text'],
            ['name' => 'gross_amount','label' => 'Gross Amount',  'type' => 'number', 'step' => '0.01', 'required' => true],
            ['name' => 'notes',       'label' => 'Notes',         'type' => 'textarea'],
        ];
    }

    public function canSpawn(Task $task, array $payload = []): bool
    {
        return ! empty($payload['client_id']) && isset($payload['gross_amount']);
    }

    public function spawn(Task $task, array $payload = []): SpawnResult
    {
        if (! class_exists(Invoice::class)) {
            throw new SpawnException('Accounting module is not installed.');
        }

        if (! $this->canSpawn($task, $payload)) {
            throw new SpawnException('client_id and gross_amount are required to spawn an invoice.');
        }

        $invoice = new Invoice();
        $invoice->client_id        = (int) $payload['client_id'];
        $invoice->client_ref       = $payload['client_ref'] ?? null;
        $invoice->aipt_ref         = $task->reference;
        $invoice->invoice_number   = 'TASK-' . $task->reference;
        $invoice->invoice_date     = now()->toDateString();
        $invoice->status           = 'draft';
        $invoice->discount_amount  = 0;
        $invoice->gross_amount     = (float) $payload['gross_amount'];
        $invoice->notes            = $payload['notes'] ?? ('Auto-spawned from Task ' . $task->reference . ': ' . $this->safeTitle($task));
        $invoice->accounting_memo  = 'Spawned from Tasks module';
        $invoice->added_by         = auth()->id();
        $invoice->save();

        return new SpawnResult(
            targetType: \Modules\Accounting\Entities\Invoice::class,
            targetId: (int) $invoice->id,
            targetLabel: 'Invoice ' . $invoice->invoice_number,
            meta: ['status' => $invoice->status, 'gross_amount' => $invoice->gross_amount],
        );
    }
}
