<?php

namespace Modules\Tasks\Services\Syncers;

class SpawnResult
{
    public function __construct(
        public readonly string $targetType,
        public readonly int $targetId,
        public readonly ?string $targetLabel = null,
        public readonly array $meta = [],
    ) {}

    public function toArray(): array
    {
        return [
            'target_type' => $this->targetType,
            'target_id' => $this->targetId,
            'target_label' => $this->targetLabel,
            'meta' => $this->meta,
        ];
    }
}
