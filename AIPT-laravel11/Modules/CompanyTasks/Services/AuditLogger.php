<?php

namespace Modules\CompanyTasks\Services;

use Illuminate\Http\Request;
use Modules\CompanyTasks\Entities\SystemLog;
use Modules\CompanyTasks\Entities\Ticket;
use Modules\CompanyTasks\Entities\TicketLog;

class AuditLogger
{
    public function ticket(Ticket $ticket, string $action, ?array $oldValues = null, ?array $newValues = null, ?int $actorUserId = null, ?Request $request = null): TicketLog
    {
        $req = $request ?? request();
        $actorId = $actorUserId ?? (auth()->check() ? (int) auth()->id() : null);

        return TicketLog::create([
            'ticket_id' => $ticket->id,
            'actor_user_id' => $actorId,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
            'url' => $req?->fullUrl(),
            'method' => $req?->method(),
        ]);
    }

    public function system(string $action, ?string $entityType = null, ?int $entityId = null, ?array $oldValues = null, ?array $newValues = null, ?int $actorUserId = null, ?Request $request = null): SystemLog
    {
        $req = $request ?? request();
        $actorId = $actorUserId ?? (auth()->check() ? (int) auth()->id() : null);

        return SystemLog::create([
            'actor_user_id' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
            'url' => $req?->fullUrl(),
            'method' => $req?->method(),
        ]);
    }
}

