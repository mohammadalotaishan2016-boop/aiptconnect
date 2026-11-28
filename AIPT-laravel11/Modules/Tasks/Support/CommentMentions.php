<?php

namespace Modules\Tasks\Support;

use Illuminate\Support\Collection;

final class CommentMentions
{
    /**
     * Extract user IDs mentioned as @Full Name in comment text.
     *
     * @param  Collection<int, object{ id: int, name: string }>  $users
     * @return list<int>
     */
    public static function parseUserIdsFromBody(?string $body, Collection $users): array
    {
        if ($body === null || trim($body) === '') {
            return [];
        }

        $ids = [];
        $sorted = $users->sortByDesc(fn ($u) => mb_strlen((string) ($u->name ?? '')));

        foreach ($sorted as $user) {
            $name = trim((string) ($user->name ?? ''));
            if ($name === '') {
                continue;
            }
            $pattern = '/@' . preg_quote($name, '/') . '(?=\s|$|[.,!?;:])/u';
            if (preg_match($pattern, $body)) {
                $ids[] = (int) $user->id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  Collection<int, object{ id: int, name: string }>  $users
     */
    public static function formatBody(?string $body, Collection $users): string
    {
        if ($body === null || $body === '') {
            return '';
        }

        $escaped = e($body);
        $sorted = $users->sortByDesc(fn ($u) => mb_strlen((string) ($u->name ?? '')));

        foreach ($sorted as $user) {
            $name = trim((string) ($user->name ?? ''));
            if ($name === '') {
                continue;
            }
            $needle = '@' . e($name);
            $replacement = '<span class="tk-mention" title="Mentioned user">@' . e($name) . '</span>';
            $escaped = str_replace($needle, $replacement, $escaped);
        }

        return nl2br($escaped, false);
    }

    /**
     * @param  list<int>|null  $fromRequest
     * @param  Collection<int, object{ id: int, name: string }>  $users
     * @return list<int>
     */
    public static function mergeMentionIds(?array $fromRequest, ?string $body, Collection $users): array
    {
        $parsed = self::parseUserIdsFromBody($body, $users);
        $fromRequest = collect($fromRequest ?? [])->map(fn ($v) => (int) $v)->filter()->all();

        return array_values(array_unique(array_merge($fromRequest, $parsed)));
    }
}
