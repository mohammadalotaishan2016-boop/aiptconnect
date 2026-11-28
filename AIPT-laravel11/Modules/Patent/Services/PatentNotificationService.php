<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Entities\ApplicationChange;

class PatentNotificationService
{
    /**
     * Fallback store used only when there is no bound request
     * (console commands, queued jobs). Kept static so it still
     * collapses duplicate calls made from the same process.
     */
    private static array $fallbackUpdateState = [];

    public function __construct(
        protected PatentNotificationReadService $readService
    ) {}

    public function notifyFromChange(ApplicationChange $change): void
    {
        try {
            $actorName = $change->user?->name ?? $this->resolveActorName($change->changed_by);
            $actorRole = $this->resolveUserRoleName($change->changed_by);
            $applicationLabel = $this->resolveApplicationLabel(
                $change->application_id,
                $change->application_type
            );

            $detail = $change->description ?: $this->humanizeChangeType($change->change_type);
            if ($change->field_name) {
                $detail .= ' (' . $change->field_name . ')';
            }

            $this->createEvent(
                type: 'update',
                title: __('Patent update') . ': ' . $applicationLabel,
                detail: $detail,
                applicationId: $change->application_id,
                applicationType: $change->application_type,
                actorId: $change->changed_by,
                actorName: $actorName,
                actorRole: $actorRole,
                url: $this->resolveUrl($change->application_id, $change->application_type),
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function notifyFromHistory(
        int $tableId,
        string $tableType,
        string $historyType,
        ?string $comment = null,
        ?int $actorId = null
    ): void {
        try {
            $applicationId = $tableId;
            $applicationType = $tableType;
            $urlId = $tableId;

            if ($tableType === 'pt_country_details_tkts') {
                $parentId = DB::table('pt_country_details_tkts')
                    ->where('id', $tableId)
                    ->value('table_id');

                if ($parentId) {
                    $applicationId = (int) $parentId;
                    $applicationType = 'pt_patent_tkts';
                }
            }

            $applicationLabel = $this->resolveApplicationLabel($applicationId, $applicationType);
            $actorName = $this->resolveActorName($actorId ?? Auth::id());
            $actorRole = $this->resolveUserRoleName($actorId ?? Auth::id());
            $detail = $comment ?: $this->humanizeChangeType(strtolower(str_replace(' ', '_', $historyType)));

            $this->createEvent(
                type: 'update',
                title: __('Patent update') . ': ' . $applicationLabel,
                detail: $detail,
                applicationId: $applicationId,
                applicationType: $applicationType,
                actorId: $actorId ?? Auth::id(),
                actorName: $actorName,
                actorRole: $actorRole,
                url: $this->resolveUrl($urlId, $tableType),
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function notifyDeadlineReminder(array $deadline): void
    {
        try {
            $deadlineFkId = (int) ($deadline['deadline_fk_id'] ?? 0);
            $deadlineDate = $deadline['deadline_date'] ?? null;

            if (! $deadlineFkId || ! $deadlineDate) {
                return;
            }

            $alreadySent = DB::table('pt_patent_notification_events')
                ->where('type', 'deadline_reminder')
                ->where('deadline_fk_id', $deadlineFkId)
                ->whereDate('deadline_date', $deadlineDate)
                ->exists();

            if ($alreadySent) {
                return;
            }

            $applicationLabel = $deadline['aipt_ref']
                ?? ('#' . ($deadline['ticket_id'] ?? ''));

            $today = now()->startOfDay();
            $deadlineDay = Carbon::parse($deadlineDate)->startOfDay();
            $daysRemaining = (int) $today->diffInDays($deadlineDay, false);

            // NOTE: as long as collectUpcomingDeadlines() only returns rows
            // where deadlineDate === targetDate (today + $daysBefore), this
            // will always resolve to the same branch for a given cron run.
            // The "today" / "N days ago" branches are effectively unreachable
            // unless collectUpcomingDeadlines() is changed to also surface
            // overdue/today rows as separate reminder types. Left as-is here
            // since fixing that is a separate (Should-fix) change.
            if ($daysRemaining > 1) {
                $daysText = __('in :days days', ['days' => $daysRemaining]);
            } elseif ($daysRemaining === 1) {
                $daysText = __('in 1 day');
            } elseif ($daysRemaining === 0) {
                $daysText = __('is today');
            } elseif ($daysRemaining === -1) {
                $daysText = __('was 1 day ago');
            } else {
                $daysText = __('was :days days ago', ['days' => abs($daysRemaining)]);
            }

            $this->createEvent(
                type: 'deadline_reminder',
                title: __('Deadline reminder') . ': ' . $applicationLabel,
                detail: __('Deadline :days_text for :ref — :method (:country) on :date', [
                    'days_text' => $daysText,
                    'ref' => $applicationLabel,
                    'method' => $deadline['method'] ?? '-',
                    'country' => $deadline['country'] ?? '-',
                    'date' => $deadlineDate,
                ]),
                applicationId: (int) ($deadline['ticket_id'] ?? 0),
                applicationType: 'pt_patent_tkts',
                url: isset($deadline['country_detail_id'])
                    ? route('patent.applications.country-details.edit', $deadline['country_detail_id'])
                    : route('patent.deadlines.index'),
                deadlineDate: $deadlineDate,
                deadlineFkId: $deadlineFkId,
                metadata: array_merge($deadline, ['days_remaining' => $daysRemaining]),
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function notifyAllUsers(
        string $type,
        int $applicationId,
        string $applicationType,
        string $title,
        string $detail,
        ?int $actorId = null,
        ?string $url = null,
        ?string $actorName = null,
        ?string $actorRole = null,
        ?string $deadlineDate = null,
        ?int $deadlineFkId = null,
        array $metadata = [],
    ): void {
        $this->createEvent(
            type: $type,
            title: $title,
            detail: $detail,
            applicationId: $applicationId,
            applicationType: $applicationType,
            actorId: $actorId,
            actorName: $actorName,
            actorRole: $actorRole,
            url: $url,
            deadlineDate: $deadlineDate,
            deadlineFkId: $deadlineFkId,
            metadata: $metadata,
        );
    }

    /**
     * Create (or extend) a notification event.
     *
     * For type === 'update', this now collapses every call for the
     * same application + actor *within the current request* into a
     * single row, and appends each new detail to that row's message
     * instead of silently dropping it. The dedup key lives on the
     * current Request object (request()->attributes), not on $this,
     * so it survives across multiple instances of this service being
     * resolved during the same HTTP request — no singleton binding
     * required for the fix to work.
     */
    public function createEvent(
        string $type,
        string $title,
        string $detail,
        ?int $applicationId = null,
        string $applicationType = 'pt_patent_tkts',
        ?int $actorId = null,
        ?string $actorName = null,
        ?string $actorRole = null,
        ?string $url = null,
        ?string $deadlineDate = null,
        ?int $deadlineFkId = null,
        array $metadata = [],
    ): ?int {
        try {
            $actorId = $actorId ?? Auth::id();
            $actorName = $actorName ?? $this->resolveActorName($actorId);
            $actorRole = $actorRole ?? $this->resolveUserRoleName($actorId);

            if ($type === 'update' && $applicationId) {
                $key = implode(':', [$applicationType, $applicationId, $actorId ?? 0]);
                $state = $this->getUpdateState($key);

                if ($state) {
                    $state['details'][] = $detail;
                    $this->setUpdateState($key, $state);

                    DB::table('pt_patent_notification_events')
                        ->where('id', $state['event_id'])
                        ->update([
                            'message' => $this->buildUpdateMessage($actorName, $actorRole, $state['details']),
                            'updated_at' => now(),
                        ]);

                    // Cache was already invalidated when the row was first
                    // created; no need to bump it again for an update-in-place.
                    return $state['event_id'];
                }
            }

            $message = $type === 'update'
                ? $this->buildUpdateMessage($actorName, $actorRole, [$detail])
                : $detail;

            $eventId = DB::table('pt_patent_notification_events')->insertGetId([
                'type' => $type,
                'application_id' => $applicationId ?: null,
                'application_type' => $applicationType,
                'deadline_fk_id' => $deadlineFkId,
                'title' => $title,
                'message' => $message,
                'actor_id' => $actorId,
                'actor_name' => $actorName,
                'actor_role' => $actorRole,
                'url' => $url,
                'deadline_date' => $deadlineDate,
                'metadata' => $metadata ? json_encode($metadata) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($type === 'update' && $applicationId) {
                $key = implode(':', [$applicationType, $applicationId, $actorId ?? 0]);
                $this->setUpdateState($key, [
                    'event_id' => $eventId,
                    'details' => [$detail],
                ]);
            }

            $this->readService->clearUnreadCache();

            return $eventId;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    private function buildUpdateMessage(?string $actorName, ?string $actorRole, array $details): string
    {
        return __('Patent was updated by :name (:role): :details', [
            'name' => $actorName ?: __('System'),
            'role' => $actorRole ?: __('User'),
            'details' => implode('; ', array_unique($details)),
        ]);
    }

    private function getUpdateState(string $key): ?array
    {
        try {
            return request()->attributes->get('patent_update_notifications.' . $key);
        } catch (\Throwable) {
            return self::$fallbackUpdateState[$key] ?? null;
        }
    }

    private function setUpdateState(string $key, array $value): void
    {
        try {
            request()->attributes->set('patent_update_notifications.' . $key, $value);
        } catch (\Throwable) {
            self::$fallbackUpdateState[$key] = $value;
        }
    }

    public function collectUpcomingDeadlines(int $daysBefore = 2): array
    {
        $targetDate = now()->startOfDay()->addDays((int) $daysBefore);

        $rawDeadlines = DB::table('pt_method_deadline_fks as d')
            ->join('pt_country_details_tkts as cd', 'd.table_id', '=', 'cd.id')
            ->join('pt_countries as c', 'd.country_id', '=', 'c.id')
            ->join('pt_methodes as m', 'd.method_id', '=', 'm.id')
            ->join('pt_patent_tkts as t', 'cd.table_id', '=', 't.id')
            ->where(function ($q) {
                $q->where('d.is_done', 0)
                    ->orWhereNull('d.is_done');
            })
            ->select(
                'd.id as deadline_fk_id',
                'cd.id as country_detail_id',
                't.id as ticket_id',
                't.aipt_ref',
                'c.name as country',
                'm.methode_name as method',
                'd.date',
                'd.deadline_add',
                'd.method_id',
                'd.country_id'
            )
            ->get();

        $methodIds = $rawDeadlines->pluck('method_id')->filter()->unique()->values();
        $countryIds = $rawDeadlines->pluck('country_id')->filter()->unique()->values();

        $deadlineRules = $methodIds->isEmpty() || $countryIds->isEmpty()
            ? collect()
            : DB::table('pt_country_deadlines')
                ->select('methode_id', 'country_id', 'deadline_value')
                ->whereIn('methode_id', $methodIds)
                ->whereIn('country_id', $countryIds)
                ->get()
                ->keyBy(fn ($rule) => $rule->methode_id . ':' . $rule->country_id);

        $results = [];

        foreach ($rawDeadlines as $row) {
            if (empty($row->date) && empty($row->deadline_add)) {
                continue;
            }

            if (! empty($row->deadline_add)) {
                $deadlineDate = Carbon::parse($row->deadline_add)->startOfDay();
            } else {
                $ruleKey = $row->method_id . ':' . $row->country_id;
                $deadlineInfo = $deadlineRules->get($ruleKey);

                if (! $deadlineInfo || empty($deadlineInfo->deadline_value)) {
                    continue;
                }

                preg_match('/(\d+)/', $deadlineInfo->deadline_value, $matches);
                $days = isset($matches[1]) ? (int) $matches[1] : 0;

                if ($days <= 0) {
                    continue;
                }

                $deadlineDate = Carbon::parse($row->date)->addDays((int) $days)->startOfDay();
            }

            if (! $deadlineDate->equalTo($targetDate)) {
                continue;
            }

            $results[] = [
                'deadline_fk_id' => (int) $row->deadline_fk_id,
                'country_detail_id' => (int) $row->country_detail_id,
                'ticket_id' => (int) $row->ticket_id,
                'aipt_ref' => $row->aipt_ref,
                'country' => $row->country,
                'method' => $row->method,
                'deadline_date' => $deadlineDate->toDateString(),
                'days_remaining' => $daysBefore,
            ];
        }

        return $results;
    }

    private function resolveUrl(int $id, string $tableType): string
    {
        if ($tableType === 'pt_country_details_tkts') {
            return route('patent.applications.country-details.edit', $id);
        }

        return route('patent.applications.edit', $id);
    }

    private function resolveApplicationLabel(int $applicationId, string $applicationType): string
    {
        if ($applicationType === 'pt_patent_tkts') {
            $application = DB::table('pt_patent_tkts')
                ->where('id', $applicationId)
                ->first(['aipt_ref', 'pct_no', 'application_title']);

            if ($application) {
                return $application->aipt_ref
                    ?: ($application->pct_no ?: ($application->application_title ?: '#' . $applicationId));
            }
        }

        return '#' . $applicationId;
    }

    private function resolveActorName(?int $actorId): ?string
    {
        if (! $actorId) {
            return null;
        }

        return DB::table('users')->where('id', $actorId)->value('name');
    }

    private function resolveUserRoleName(?int $userId): string
    {
        if (! $userId) {
            return __('System');
        }

        $user = User::find($userId);
        if (! $user) {
            return __('User');
        }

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

    private function humanizeChangeType(string $changeType): string
    {
        return ucfirst(str_replace('_', ' ', $changeType));
    }
}