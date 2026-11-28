<?php

namespace Modules\Tasks\Services;

use Illuminate\Support\Facades\DB;
use Modules\Tasks\Entities\SyncLog;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\TaskLink;
use Modules\Tasks\Services\Syncers\ExternalRecordSyncer;
use Modules\Tasks\Services\Syncers\SpawnException;
use Modules\Tasks\Services\Syncers\SpawnResult;

class TaskSyncService
{
    /** @var array<string, ExternalRecordSyncer> */
    protected array $syncers = [];

    public function register(string $alias, ExternalRecordSyncer $syncer): void
    {
        $this->syncers[$alias] = $syncer;
    }

    public function aliases(): array
    {
        return array_keys($this->syncers);
    }

    public function syncer(string $alias): ?ExternalRecordSyncer
    {
        return $this->syncers[$alias] ?? null;
    }

    /**
     * Spawn a record in a target module from this task. Records a TaskLink + SyncLog.
     * @throws SpawnException
     */
    public function spawn(Task $task, string $targetModule, array $payload = []): TaskLink
    {
        $syncer = $this->syncer($targetModule);
        if (! $syncer) {
            throw new SpawnException("No syncer registered for module [{$targetModule}].");
        }

        $start = microtime(true);
        $error = null;
        $result = null;
        $status = 'success';

        try {
            $result = DB::transaction(function () use ($syncer, $task, $payload) {
                return $syncer->spawn($task, $payload);
            });
        } catch (\Throwable $e) {
            $status = 'failed';
            $error = $e->getMessage();
            \Log::warning('Tasks sync spawn failed', [
                'task_id' => $task->id, 'module' => $targetModule, 'err' => $e->getMessage(),
            ]);
        }

        $durationMs = (int) round((microtime(true) - $start) * 1000);

        SyncLog::create([
            'task_id'      => $task->id,
            'target_module'=> $targetModule,
            'action'       => 'spawn',
            'status'       => $status,
            'payload'      => $payload,
            'response'     => $result?->toArray(),
            'error'        => $error,
            'duration_ms'  => $durationMs,
            'attempted_by' => auth()->id(),
            'created_at'   => now(),
        ]);

        if ($status === 'failed' || ! $result) {
            throw new SpawnException($error ?: 'Unknown error spawning external record.');
        }

        $link = TaskLink::create([
            'task_id'      => $task->id,
            'target_module'=> $targetModule,
            'target_type'  => $result->targetType,
            'target_id'    => $result->targetId,
            'target_label' => $result->targetLabel,
            'was_spawned'  => true,
            'spawn_meta'   => $result->meta,
            'created_by'   => auth()->id(),
        ]);

        app(HistoryRecorder::class)->record($task, 'spawned', [
            'field' => 'sync',
            'new_value' => $targetModule,
            'meta' => [
                'target_type' => $result->targetType,
                'target_id'   => $result->targetId,
                'label'       => $result->targetLabel,
            ],
        ]);

        return $link;
    }

    /** Pure link without creating a remote record. */
    public function link(Task $task, string $targetModule, string $targetType, int $targetId, ?string $label = null): TaskLink
    {
        $link = TaskLink::firstOrCreate(
            ['task_id' => $task->id, 'target_type' => $targetType, 'target_id' => $targetId],
            [
                'target_module' => $targetModule,
                'target_label'  => $label,
                'was_spawned'   => false,
                'created_by'    => auth()->id(),
            ]
        );

        SyncLog::create([
            'task_id'      => $task->id,
            'target_module'=> $targetModule,
            'action'       => 'link',
            'status'       => 'success',
            'payload'      => ['target_type' => $targetType, 'target_id' => $targetId, 'label' => $label],
            'attempted_by' => auth()->id(),
            'created_at'   => now(),
        ]);

        app(HistoryRecorder::class)->record($task, 'linked', [
            'field' => 'sync',
            'new_value' => $targetModule,
            'meta' => ['target_type' => $targetType, 'target_id' => $targetId, 'label' => $label],
        ]);

        return $link;
    }

    public function unlink(TaskLink $link): void
    {
        $task = $link->task;
        $module = $link->target_module;
        $payload = ['target_type' => $link->target_type, 'target_id' => $link->target_id];

        $link->delete();

        SyncLog::create([
            'task_id'      => $task?->id ?? 0,
            'target_module'=> $module,
            'action'       => 'unlink',
            'status'       => 'success',
            'payload'      => $payload,
            'attempted_by' => auth()->id(),
            'created_at'   => now(),
        ]);

        if ($task) {
            app(HistoryRecorder::class)->record($task, 'unlinked', [
                'field' => 'sync',
                'old_value' => $module,
                'meta' => $payload,
            ]);
        }
    }
}
