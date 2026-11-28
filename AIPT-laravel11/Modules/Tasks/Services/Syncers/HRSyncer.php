<?php

namespace Modules\Tasks\Services\Syncers;

use Modules\HR\Entities\Document;
use Modules\Tasks\Entities\Task;

class HRSyncer extends AbstractSyncer
{
    public function alias(): string
    {
        return 'hr';
    }

    public function label(): string
    {
        return 'HR Document';
    }

    public function fields(): array
    {
        return [
            ['name' => 'category',     'label' => 'Category',     'type' => 'text',   'required' => true],
            ['name' => 'access_level', 'label' => 'Access Level', 'type' => 'text'],
            ['name' => 'description',  'label' => 'Description',  'type' => 'textarea'],
        ];
    }

    public function spawn(Task $task, array $payload = []): SpawnResult
    {
        if (! class_exists(Document::class)) {
            throw new SpawnException('HR module is not installed.');
        }

        $doc = new Document();
        $doc->title             = $this->safeTitle($task, 150);
        $doc->description       = $payload['description'] ?? ($task->description ?: 'Auto-spawned from Task ' . $task->reference);
        $doc->category          = $payload['category'] ?? 'general';
        $doc->status            = 'active';
        $doc->access_level      = $payload['access_level'] ?? 'internal';
        $doc->uploaded_by       = auth()->id();
        $doc->version           = '1.0';
        $doc->is_confidential   = false;
        $doc->save();

        return new SpawnResult(
            targetType: \Modules\HR\Entities\Document::class,
            targetId: (int) $doc->id,
            targetLabel: 'HR Doc: ' . $doc->title,
            meta: ['category' => $doc->category],
        );
    }
}
