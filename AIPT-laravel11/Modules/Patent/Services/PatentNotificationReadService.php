<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PatentNotificationReadService
{
    private const GENERATION_KEY = 'patent.nav.unread_count.generation';

    public function getUnreadCount(?int $userId = null): int
    {
        $userId = $userId ?? Auth::id();
        if (! $userId) {
            return 0;
        }

        return (int) Cache::remember(
            $this->cacheKey($userId),
            5,
            fn () => $this->unreadQuery($userId)->count('e.id')
        );
    }

    public function getRecentUnread(?int $userId = null, int $limit = 5): Collection
    {
        $userId = $userId ?? Auth::id();
        if (! $userId) {
            return collect();
        }

        return $this->unreadQuery($userId)
            ->orderByDesc('e.created_at')
            ->limit($limit)
            ->get();
    }

    public function getUserNotifications(?int $userId = null, int $perPage = 25)
    {
        $userId = $userId ?? Auth::id();

        return DB::table('pt_patent_notification_events as e')
            ->leftJoin('pt_patent_notification_reads as r', function ($join) use ($userId) {
                $join->on('r.event_id', '=', 'e.id')
                    ->where('r.user_id', '=', $userId);
            })
            ->select('e.*', 'r.read_at as user_read_at')
            ->orderByDesc('e.created_at')
            ->paginate($perPage);
    }

    public function recordRead(?int $eventId, User $user): void
    {
        if (! $eventId) {
            return;
        }

        try {
            DB::table('pt_patent_notification_reads')->updateOrInsert(
                [
                    'event_id' => $eventId,
                    'user_id' => $user->id,
                ],
                [
                    'user_name' => $user->name,
                    'user_role' => $this->resolveUserRoleName($user),
                    'read_at' => now(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $this->clearUnreadCache($user->id);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Mark every currently-unread event as read for a user in one
     * bulk upsert, instead of one updateOrInsert() per event.
     *
     * REQUIRES a unique index on
     * pt_patent_notification_reads(event_id, user_id) for the upsert
     * to behave as an upsert rather than inserting duplicates — check
     * the migration and add one if it's missing.
     */
    public function markAllRead(?int $userId = null): void
    {
        $userId = $userId ?? Auth::id();
        $user = User::find($userId);

        if (! $user) {
            return;
        }

        $unreadIds = $this->unreadQuery($userId)->pluck('e.id');

        if ($unreadIds->isEmpty()) {
            return;
        }

        $now = now();
        $roleName = $this->resolveUserRoleName($user);

        $rows = $unreadIds->map(fn ($eventId) => [
            'event_id' => $eventId,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $roleName,
            'read_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        try {
            DB::table('pt_patent_notification_reads')->upsert(
                $rows,
                ['event_id', 'user_id'],
                ['user_name', 'user_role', 'read_at', 'updated_at']
            );

            $this->clearUnreadCache($user->id);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function findEvent(int $eventId): ?object
    {
        return DB::table('pt_patent_notification_events')->where('id', $eventId)->first();
    }

    public function openEvent(int $eventId, User $user): ?string
    {
        $event = $this->findEvent($eventId);
        if (! $event) {
            return null;
        }

        $this->recordRead($eventId, $user);

        return $event->url;
    }

    public function getReadsGroupedByRole(int $eventId): array
    {
        $reads = DB::table('pt_patent_notification_reads')
            ->where('event_id', $eventId)
            ->orderBy('read_at')
            ->get();

        return $reads
            ->groupBy(fn ($read) => $read->user_role ?: __('User'))
            ->map(fn ($group) => $group->values())
            ->toArray();
    }

    /**
     * Read receipts of several events at once: [event_id => Collection grouped by role].
     */
    public function getReadsByEventGroupedByRole(Collection $eventIds): array
    {
        if ($eventIds->isEmpty()) {
            return [];
        }

        $reads = DB::table('pt_patent_notification_reads')
            ->whereIn('event_id', $eventIds)
            ->orderBy('read_at')
            ->get()
            ->groupBy('event_id');

        $readsByEvent = [];
        foreach ($reads as $eventId => $group) {
            $readsByEvent[$eventId] = $group->groupBy(fn ($read) => $read->user_role ?: __('User'));
        }

        return $readsByEvent;
    }

    public function canViewReadReceipts(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return (int) $user->role_id === 1
            || (int) $user->department_id === 1
            || $user->hasRole('SuperAdmin');
    }

    /**
     * Invalidate unread-count cache.
     *
     * - With a $userId: forgets just that one cache key (cheap, unchanged).
     * - Without one (a new event was created and could affect every
     *   user's count): bumps a shared generation counter instead of
     *   loading every active user and forgetting N individual keys.
     *   Because cacheKey() folds the generation into the key itself,
     *   every previously-cached per-user count naturally misses on
     *   the next read — no enumeration needed.
     */
    public function clearUnreadCache(?int $userId = null): void
    {
        if ($userId) {
            Cache::forget($this->cacheKey($userId));
            return;
        }

        if (! Cache::add(self::GENERATION_KEY, 1)) {
            Cache::increment(self::GENERATION_KEY);
        }
    }

    private function unreadQuery(int $userId)
    {
        return DB::table('pt_patent_notification_events as e')
            ->leftJoin('pt_patent_notification_reads as r', function ($join) use ($userId) {
                $join->on('r.event_id', '=', 'e.id')
                    ->where('r.user_id', '=', $userId);
            })
            ->select('e.*')
            ->whereNull('r.id')
            // Don't count a user's own action as unread for themselves.
            ->where(function ($q) use ($userId) {
                $q->whereNull('e.actor_id')
                    ->orWhere('e.actor_id', '!=', $userId);
            });
    }

    private function cacheKey(int $userId): string
    {
        $generation = (int) Cache::get(self::GENERATION_KEY, 1);

        return 'patent.nav.unread_count.' . $userId . '.' . $generation;
    }

    private function resolveUserRoleName(User $user): string
    {
        $roleName = $user->getRoleNames()->first();
        if ($roleName) {
            return (string) $roleName;
        }

        if ($user->role_id) {
            $legacyRole = DB::table('roles')->where('id', $user->role_id)->value('name');
            if ($legacyRole) {
                return (string) $legacyRole;
            }
        }

        return __('User');
    }
}