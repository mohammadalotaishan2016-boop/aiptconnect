<?php

namespace Modules\Secretary\Services;

use Modules\Secretary\Entities\SecretaryTicket;
use Modules\Secretary\Entities\SecretaryTicketActivity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class SecretaryTicketService
{
    /**
     * Create a new ticket
     */
    public function createTicket(array $data)
    {
        return DB::transaction(function () use ($data) {
            $accessUserIds = $this->normalizeAccessUserIds($data['access_user_ids'] ?? null);
            unset($data['access_user_ids']);

            $data['created_by'] = auth()->id();
            $data['last_updated_by'] = auth()->id();

            // Handle file uploads
            if (isset($data['attachments']) && is_array($data['attachments'])) {
                $data['attachments'] = $this->handleFileUploads($data['attachments']);
            }

            $this->normalizeSecretaryPreparationPayload($data);

            $ticket = null;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $data['ticket_number'] = (new SecretaryTicket())->generateTicketNumber();

                try {
                    $ticket = SecretaryTicket::create($data);
                    break;
                } catch (QueryException $e) {
                    $sqlState = (string) ($e->errorInfo[0] ?? '');
                    $driverCode = (int) ($e->errorInfo[1] ?? 0);
                    // MySQL duplicate key: SQLSTATE 23000, driver code 1062
                    if ($sqlState === '23000' && $driverCode === 1062) {
                        continue;
                    }
                    throw $e;
                }
            }

            if (! $ticket) {
                throw new \RuntimeException('Failed to generate a unique ticket number. Please try again.');
            }

            $this->syncTicketAccessUsers($ticket, $accessUserIds);

            // Log activity
            $ticket->activities()->create([
                'action' => 'created',
                'description' => 'Ticket created',
                'performed_by' => auth()->id()
            ]);

            return $ticket;
        });
    }

    /**
     * Update an existing ticket
     */
    public function updateTicket(SecretaryTicket $ticket, array $data)
    {
        return DB::transaction(function () use ($ticket, $data) {
            $oldValues = $ticket->toArray();

            $accessUserIds = $this->normalizeAccessUserIds($data['access_user_ids'] ?? null);
            unset($data['access_user_ids']);
            
            // Handle file uploads
            if (isset($data['attachments']) && is_array($data['attachments'])) {
                $data['attachments'] = $this->handleFileUploads($data['attachments'], $ticket->attachments ?? []);
            }

            $this->normalizeSecretaryPreparationPayload($data);

            $data['last_updated_by'] = auth()->id();
            $ticket->update($data);

            $this->syncTicketAccessUsers($ticket, $accessUserIds);

            // Log activity for significant changes
            $this->logSignificantChanges($ticket, $oldValues, $data);

            return $ticket;
        });
    }

    private function normalizeAccessUserIds($value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return collect($value)
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function syncTicketAccessUsers(SecretaryTicket $ticket, array $accessUserIds): void
    {
        // Always ensure creator can see it via base rules; pivot is only for extra users.
        $creatorId = (int) ($ticket->created_by ?? 0);
        $accessUserIds = array_values(array_filter($accessUserIds, fn ($id) => (int) $id !== $creatorId));

        $pivotData = [];
        $grantedBy = auth()->id();
        foreach ($accessUserIds as $uid) {
            $pivotData[(int) $uid] = ['granted_by' => $grantedBy];
        }

        $ticket->allowedUsers()->sync($pivotData);
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats()
    {
        $base = SecretaryTicket::query()->visibleToUser(auth()->user());

        $stats = [
            'total_tickets' => (clone $base)->count(),
            'open_tickets' => (clone $base)->open()->count(),
            'in_progress_tickets' => (clone $base)->inProgress()->count(),
            'resolved_tickets' => (clone $base)->resolved()->count(),
            'closed_tickets' => (clone $base)->closed()->count(),
            'overdue_tickets' => (clone $base)->overdue()->count(),
            'urgent_tickets' => (clone $base)->byPriority('urgent')->count(),
            'high_priority_tickets' => (clone $base)->byPriority('high')->count(),
        ];

        $stats['tickets_by_status'] = (clone $base)->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $stats['tickets_by_priority'] = (clone $base)->select('priority', DB::raw('count(*) as count'))
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();

        $stats['tickets_by_category'] = $this->countTicketsByCategory($base);

        $stats['recent_activities'] = SecretaryTicketActivity::with('performer', 'ticket')
            ->whereHas('ticket', function ($q) {
                $q->visibleToUser(auth()->user());
            })
            ->latest()
            ->limit(10)
            ->get();

        $stats['overdue_tickets_list'] = (clone $base)->overdue()
            ->with(['creator', 'assignee', 'department'])
            ->latest('due_date')
            ->limit(10)
            ->get();

        return $stats;
    }


    // public function getmangerStats()
    // {
       


    //     $stats = [
    //         'total_tickets' => SecretaryTicket::count(),
    //         'open_tickets' => SecretaryTicket::open()->count(),
    //         'in_progress_tickets' => SecretaryTicket::inProgress()->count(),
    //         'resolved_tickets' => SecretaryTicket::resolved()->count(),
    //         'closed_tickets' => SecretaryTicket::closed()->count(),
    //         'overdue_tickets' => SecretaryTicket::overdue()->count(),
    //         'urgent_tickets' => SecretaryTicket::byPriority('urgent')->count(),
    //         'high_priority_tickets' => SecretaryTicket::byPriority('high')->count(),
    //     ];

    //     // Tickets by status
    //     $stats['tickets_by_status'] = SecretaryTicket::select('status', DB::raw('count(*) as count'))
    //         ->groupBy('status')
    //         ->pluck('count', 'status')
    //         ->toArray();

    //     // Tickets by priority
    //     $stats['tickets_by_priority'] = SecretaryTicket::select('priority', DB::raw('count(*) as count'))
    //         ->groupBy('priority')
    //         ->pluck('count', 'priority')
    //         ->toArray();

    //     // Tickets by category
    //     $stats['tickets_by_category'] = SecretaryTicket::select('category', DB::raw('count(*) as count'))
    //         ->groupBy('category')
    //         ->pluck('count', 'category')
    //         ->toArray();

    //     // Recent activities
    //     $stats['recent_activities'] = SecretaryTicketActivity::with('performer', 'ticket')
    //         ->latest()
    //         ->limit(10)
    //         ->get();

    //     // Overdue tickets
    //     $stats['overdue_tickets_list'] = SecretaryTicket::overdue()
    //         ->with(['creator', 'assignee', 'department'])
    //         ->latest('due_date')
    //         ->limit(10)
    //         ->get();

    //     return $stats;
    // }

    public function getmangerStats()
{
$user = auth()->user();

$query = SecretaryTicket::query()
    ->visibleToUser($user)
    ->whereHas('creator', function ($q) use ($user) {
        $q->where('department_id', $user->department_id);
    });


    $stats = [
        'total_tickets' => (clone $query)->count(),
        'open_tickets' => (clone $query)->open()->count(),
        'in_progress_tickets' => (clone $query)->inProgress()->count(),
        'resolved_tickets' => (clone $query)->resolved()->count(),
        'closed_tickets' => (clone $query)->closed()->count(),
        'overdue_tickets' => (clone $query)->overdue()->count(),
        'urgent_tickets' => (clone $query)->byPriority('urgent')->count(),
        'high_priority_tickets' => (clone $query)->byPriority('high')->count(),
    ];

    $stats['tickets_by_status'] = (clone $query)
        ->select('status', DB::raw('count(*) as count'))
        ->groupBy('status')
        ->pluck('count', 'status')
        ->toArray();

    $stats['tickets_by_priority'] = (clone $query)
        ->select('priority', DB::raw('count(*) as count'))
        ->groupBy('priority')
        ->pluck('count', 'priority')
        ->toArray();

    $stats['tickets_by_category'] = $this->countTicketsByCategory($query);

    $stats['recent_activities'] = SecretaryTicketActivity::with('performer', 'ticket')
        ->whereHas('ticket', function ($q) use ($user) {
            $q->visibleToUser($user)
                ->whereHas('creator', function ($qq) use ($user) {
                    $qq->where('department_id', $user->department_id);
                });
        })
        ->latest()
        ->limit(10)
        ->get();

    $stats['overdue_tickets_list'] = (clone $query)
        ->overdue()
        ->with(['creator', 'assignee', 'department'])
        ->latest('due_date')
        ->limit(10)
        ->get();

    return $stats;
}
    /**
     * Keep JSON + denormalized secretary_prep_team in sync; stamp metadata for auditing.
     *
     * @param  array<string, mixed>  $data
     */
    private function normalizeSecretaryPreparationPayload(array &$data): void
    {
        if (! array_key_exists('secretary_data_preparation', $data)) {
            return;
        }

        $prep = $data['secretary_data_preparation'];
        if ($prep === null) {
            $data['secretary_prep_team'] = null;

            return;
        }

        if (! is_array($prep)) {
            $data['secretary_prep_team'] = null;

            return;
        }

        $team = $prep['team'] ?? null;
        if ($team === '') {
            $team = null;
            $prep['team'] = null;
        }
        if (is_string($team) && in_array($team, ['clients', 'agents', 'general'], true)) {
            $data['secretary_prep_team'] = $team;
        } else {
            $data['secretary_prep_team'] = null;
            $prep['team'] = null;
        }

        $prep['schema_version'] = 1;
        $prep['saved_at'] = now()->toIso8601String();
        if (isset($data['department_id'])) {
            $prep['department_id'] = $data['department_id'];
        }
        if (isset($data['description'])) {
            $prep['ticket_description'] = $data['description'];
        }

        $data['secretary_data_preparation'] = $prep;
    }

    /**
     * Handle file uploads
     */
    private function handleFileUploads(array $files, array $existingFiles = [])
    {
        $uploadedFiles = [];

        foreach ($files as $file) {
            if ($file->isValid()) {
                $path = $file->store('secretary/attachments', 'public');
                $uploadedFiles[] = [
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                    'uploaded_at' => now()->toISOString()
                ];
            }
        }

        return array_merge($existingFiles, $uploadedFiles);
    }

    /**
     * Count visible tickets grouped by the related category name.
     */
    private function countTicketsByCategory($query): array
    {
        return (clone $query)
            ->leftJoin('categories', 'categories.id', '=', 'sec_tickets.category_id')
            ->selectRaw('COALESCE(categories.category_name, "Uncategorized") as category_name, count(*) as count')
            ->groupBy(DB::raw('COALESCE(categories.category_name, "Uncategorized")'))
            ->pluck('count', 'category_name')
            ->toArray();
    }

    /**
     * Log significant changes
     */
    private function logSignificantChanges(SecretaryTicket $ticket, array $oldValues, array $newValues)
    {
        $significantFields = ['status', 'priority', 'category_id', 'assigned_to', 'due_date', 'secretary_prep_team', 'is_private'];
        $changes = [];

        foreach ($significantFields as $field) {
            if (isset($newValues[$field]) && $oldValues[$field] != $newValues[$field]) {
                $changes[$field] = [
                    'old' => $oldValues[$field],
                    'new' => $newValues[$field]
                ];
            }
        }

        if (!empty($changes)) {
            $ticket->activities()->create([
                'action' => 'updated',
                'description' => 'Significant changes made to ticket',
                'old_values' => $changes,
                'new_values' => $changes,
                'performed_by' => auth()->id()
            ]);
        }
    }

    /**
     * Get tickets assigned to current user
     */
    public function getMyTickets($userId)
    {
        return SecretaryTicket::assignedTo($userId)
            ->with(['creator', 'department'])
            ->latest()
            ->paginate(15);
    }

    /**
     * Get tickets created by current user
     */
    public function getCreatedTickets($userId)
    {
        return SecretaryTicket::createdBy($userId)
            ->with(['assignee', 'department'])
            ->latest()
            ->paginate(15);
    }

    /**
     * Search tickets
     */
    public function searchTickets($query, $filters = [])
    {
        $tickets = SecretaryTicket::with(['creator', 'assignee', 'department']);

        if (!empty($query)) {
            $tickets->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('ticket_number', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%");
            });
        }

        foreach ($filters as $field => $value) {
            if (!empty($value)) {
                $tickets->where($field, $value);
            }
        }

        return $tickets->latest()->paginate(15);
    }
}



