<?php

namespace Modules\TaskOps\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

class SubjectResolver
{
    /**
     * @return array{0: class-string|null, 1: int|null}
     */
    public static function resolve(?string $typeKey, $subjectId): array
    {
        if (! $typeKey || $subjectId === null || $subjectId === '') {
            return [null, null];
        }

        $map = Relation::morphMap();
        if (! isset($map[$typeKey])) {
            return [null, null];
        }

        $class = $map[$typeKey];
        $id = (int) $subjectId;
        $model = $class::query()->find($id);

        if (! $model instanceof Model) {
            return [null, null];
        }

        return [$class, $id];
    }
}
