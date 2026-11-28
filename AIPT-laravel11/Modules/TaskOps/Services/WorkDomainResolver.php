<?php

namespace Modules\TaskOps\Services;

use Modules\TaskOps\Entities\WorkItem;

/**
 * Maps ERP "slices" (business modules) for TaskOps.
 * Work items can belong to multiple domains; linked subject still suggests a domain.
 */
class WorkDomainResolver
{
    /**
     * Morph map key (subject_type column) → work_domain value.
     */
    public static function domainFromSubjectType(?string $subjectType): ?string
    {
        if ($subjectType === null || $subjectType === '') {
            return null;
        }

        $map = [
            'trademark_ticket' => 'trademarks',
            'patent_ticket' => 'patents',
            'secretary_ticket' => 'secretary',
            'litigation_case' => 'litigation',
        ];

        return $map[$subjectType] ?? null;
    }

    /**
     * Merge subject-derived domain with user-selected domains; dedupe; default "general".
     *
     * @param  array<int, mixed>|null  $requested
     * @return array<int, string>
     */
    public static function resolveMany(?string $subjectType, ?array $requested): array
    {
        $allowed = array_keys(config('taskops.work_domains', []));
        $keys = [];

        $fromSubject = self::domainFromSubjectType($subjectType);
        if ($fromSubject !== null && in_array($fromSubject, $allowed, true)) {
            $keys[] = $fromSubject;
        }

        if (is_array($requested)) {
            foreach ($requested as $d) {
                if (is_string($d) && in_array($d, $allowed, true)) {
                    $keys[] = $d;
                }
            }
        }

        $keys = array_values(array_unique($keys));
        if ($keys === []) {
            return ['general'];
        }

        sort($keys);

        return $keys;
    }

    /**
     * @param  array<int, mixed>|null  $requested
     * @return array<int, string>
     */
    public static function resolveForUpdateMany(?string $subjectType, ?array $requested, WorkItem $existing): array
    {
        $allowed = array_keys(config('taskops.work_domains', []));
        $keys = [];

        $fromSubject = self::domainFromSubjectType($subjectType);
        if ($fromSubject !== null && in_array($fromSubject, $allowed, true)) {
            $keys[] = $fromSubject;
        }

        if (is_array($requested) && $requested !== []) {
            foreach ($requested as $d) {
                if (is_string($d) && in_array($d, $allowed, true)) {
                    $keys[] = $d;
                }
            }
        }

        $keys = array_values(array_unique($keys));
        if ($keys !== []) {
            sort($keys);

            return $keys;
        }

        $existingKeys = $existing->relationLoaded('workDomains')
            ? $existing->workDomains->pluck('domain')->all()
            : $existing->workDomains()->pluck('domain')->all();

        if ($existingKeys !== []) {
            sort($existingKeys);

            return $existingKeys;
        }

        return ['general'];
    }
}
