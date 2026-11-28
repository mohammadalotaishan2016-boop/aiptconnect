<?php

namespace Modules\Secretary\Entities;

use App\Models\User;
use App\Notifications\SecretaryTicketResolvedNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Secretary\Traits\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SecretaryTicket extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    /**
     * Determine whether the given user should be able to see tickets across all departments.
     *
     * Business rule (per request): non-secretary users are restricted to their own department tickets.
     */
    public static function userCanSeeAllTickets(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        // Secretary access is role-based (Spatie). In this codebase there is at least a `Secretary` role.
        // The "Secretary" department was renamed to "Atty Mohamed Mangment department"; new Atty* roles
        // (e.g. `AttyMangmentAccountant`) are treated as full-visibility roles, equivalent to Secretary*.
        // We intentionally do NOT use permission-only fallbacks here because many users can inherit
        // broad permissions via legacy role bridges, which would leak cross-department visibility.
        if (method_exists($user, 'getRoleNames')) {
            foreach ($user->getRoleNames() as $roleName) {
                $roleName = (string) $roleName;
                if ($roleName === 'Secretary' || str_starts_with($roleName, 'Secretary ')) {
                    return true;
                }
                if (str_starts_with($roleName, 'Atty')) {
                    return true;
                }
            }
        }

        if (method_exists($user, 'hasRole') && ($user->hasRole('Secretary') || $user->hasRole('Secretary Admin') || $user->hasRole('Secretary Manager') || $user->hasRole('Secretary Agent') || $user->hasRole('Secretary Viewer') || $user->hasRole('SecretaryAccount') || $user->hasRole('Secretarypatent') || $user->hasRole('AttyMangmentAccountant'))) {
            return true;
        }

        return false;
    }

    /**
     * Users granted explicit access to this ticket.
     */
    public function allowedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'sec_ticket_user_access', 'ticket_id', 'user_id')
            ->withPivot(['granted_by'])
            ->withTimestamps();
    }

    /**
     * Scope tickets visible to a user.
     *
     * Private tickets are limited to the creator, the assignee, and users on
     * sec_ticket_user_access. Secretary, Atty, manager, and department visibility
     * do not apply to those tickets.
     *
     * Other tickets:
     * - Secretary / Atty* team (role-based) => all non-private tickets
     * - Creator, assignee, creator's manager, department manager, or explicitly allowed users
     */
    public function scopeVisibleToUser($query, ?User $user)
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $userId = (int) $user->id;
        $seesAll = static::userCanSeeAllTickets($user);
        $userDepartmentId = (int) ($user->department_id ?? 0);
        $canSeeDepartmentTickets = method_exists($user, 'can') && $user->can('secretary-manager-tickets');

        return $query->where(function ($outer) use ($userId, $seesAll, $userDepartmentId, $canSeeDepartmentTickets) {
            $outer->where(function ($private) use ($userId) {
                $private->where('is_private', true)
                    ->where(function ($named) use ($userId) {
                        $named->where('created_by', $userId)
                            ->orWhere('assigned_to', $userId)
                            ->orWhereHas('allowedUsers', function ($qq) use ($userId) {
                                $qq->where('users.id', $userId);
                            });
                    });
            });

            if ($seesAll) {
                $outer->orWhere(function ($open) {
                    $open->where('is_private', false)->orWhereNull('is_private');
                });

                return;
            }

            $outer->orWhere(function ($open) use ($userId, $userDepartmentId, $canSeeDepartmentTickets) {
                $open->where(function ($flag) {
                    $flag->where('is_private', false)->orWhereNull('is_private');
                })->where(function ($q) use ($userId, $userDepartmentId, $canSeeDepartmentTickets) {
                    $q->where('created_by', $userId)
                        ->orWhere('assigned_to', $userId)
                        ->orWhereHas('creator', function ($qq) use ($userId) {
                            // `manger_id` is the field name in this codebase.
                            $qq->where('manger_id', $userId);
                        })
                        ->when($canSeeDepartmentTickets && $userDepartmentId > 0, function ($q) use ($userDepartmentId) {
                            return $q->orWhereHas('creator', function ($qq) use ($userDepartmentId) {
                                $qq->where('department_id', $userDepartmentId);
                            });
                        })
                        ->orWhereHas('allowedUsers', function ($qq) use ($userId) {
                            $qq->where('users.id', $userId);
                        });
                });
            });
        });
    }

    /**
     * Check if this ticket is visible to the given user.
     */
    public function isVisibleToUser(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->is_private) {
            return $this->userIsCreatorAssigneeOrAllowed($user);
        }

        if (static::userCanSeeAllTickets($user)) {
            return true;
        }

        $userId = (int) $user->id;

        if ((int) $this->created_by === $userId) {
            return true;
        }

        if ((int) ($this->assigned_to ?? 0) === $userId) {
            return true;
        }

        // Creator's manager
        if ($this->relationLoaded('creator')) {
            $creator = $this->getRelation('creator');
        } else {
            $creator = $this->creator()->first();
        }
        if ($creator && (int) ($creator->manger_id ?? 0) === $userId) {
            return true;
        }
        if ($user->can('secretary-manager-tickets')) {
            $creatorDepartmentId = $creator?->department_id;

            if ($creatorDepartmentId && $creatorDepartmentId === $user->department_id) {
                return true;
            }
        }

        return $this->allowedUsers()->where('users.id', $userId)->exists();
    }

    /**
     * Creator, assignee, or a user granted access on this ticket.
     */
    public function userIsCreatorAssigneeOrAllowed(User $user): bool
    {
        $userId = (int) $user->id;

        if ((int) $this->created_by === $userId) {
            return true;
        }

        if ((int) ($this->assigned_to ?? 0) === $userId) {
            return true;
        }

        if ($this->relationLoaded('allowedUsers')) {
            return $this->allowedUsers->contains('id', $userId);
        }

        return $this->allowedUsers()->where('users.id', $userId)->exists();
    }

    /**
     * Ticket IDs that transitioned to resolved in the current request (for notifying creator once).
     *
     * @var array<int, true>
     */
    protected static array $pendingResolvedCreatorNotify = [];

    protected $table = 'sec_tickets';

    protected static function booted(): void
    {
        static::updating(function (SecretaryTicket $ticket) {
            if (
                $ticket->isDirty('status')
                && $ticket->status === 'resolved'
                && $ticket->getOriginal('status') !== 'resolved'
            ) {
                static::$pendingResolvedCreatorNotify[$ticket->getKey()] = true;
            }
        });

        static::updated(function (SecretaryTicket $ticket) {
            $id = $ticket->getKey();
            if (empty(static::$pendingResolvedCreatorNotify[$id])) {
                return;
            }
            unset(static::$pendingResolvedCreatorNotify[$id]);

            $resolver = auth()->user();
            if (! $resolver) {
                return;
            }

            $creator = $ticket->created_by
                ? User::query()->find($ticket->created_by)
                : null;

            $resolverIsCreator = $creator && (int) $creator->id === (int) $resolver->id;

            if ($resolverIsCreator) {
                // Same user created and resolved: one combined in-app (and mail) notification
                $resolver->notify(new SecretaryTicketResolvedNotification($ticket, 'resolver_self'));

                return;
            }

            if ($creator) {
                $creator->notify(new SecretaryTicketResolvedNotification($ticket, 'creator'));
            }

            // Person who marked resolved always gets a DB notification (so /notifications shows it)
            $resolver->notify(new SecretaryTicketResolvedNotification($ticket, 'resolver'));
        });
    }

    protected $fillable = [
        'ticket_number',
        'title',
        'is_private',
        'description',
        'suggested_solutions',
        'priority',
        'status',
        'category_id',
        'created_by',
        'assigned_to',
        'department_id',
        'related_trademark_id',
        'related_litigation_id',
        'related_patent_id',
        'related_patent_country_detail_id',
        'due_date',
        'resolved_at',
        'closed_at',
        'resolution_notes',
        'atty_instructions',
        'atty_instruction_recordings',
        'estimated_hours',
        'actual_hours',
        'estimated_cost',
        'actual_cost',
        'attachments',
        'secretary_data_preparation',
        'secretary_prep_team',
        'last_updated_by'
    ];

    protected $casts = [
        'is_private' => 'boolean',
        'due_date' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'attachments' => 'array',
        'atty_instruction_recordings' => 'array',
        'suggested_solutions' => 'array',
        'secretary_data_preparation' => 'array',
        'estimated_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
    ];

    /**
     * Saved solutions as text plus a checked flag.
     * Older rows stored plain strings; those stay unchecked until someone ticks them.
     *
     * @return array<int, array{text: string, checked: bool}>
     */
    /**
     * Rich-text HTML for the suggested solutions editor and ticket page.
     * Older tickets stored a list of lines; those are shown as paragraphs.
     */
    public function suggestedSolutionsHtml(): string
    {
        $raw = $this->suggested_solutions;

        if (is_string($raw)) {
            return $raw;
        }

        if (! is_array($raw)) {
            return '';
        }

        $parts = [];
        foreach ($raw as $line) {
            $text = '';
            if (is_string($line)) {
                $text = trim($line);
            } elseif (is_array($line)) {
                $text = trim((string) ($line['text'] ?? ''));
            }
            if ($text !== '') {
                $parts[] = '<p>'.e($text).'</p>';
            }
        }

        return implode('', $parts);
    }

    public function suggestedSolutionItems(): array
    {
        $raw = $this->suggested_solutions;
        if (! is_array($raw)) {
            return [];
        }
        $items = [];

        foreach ($raw as $line) {
            if (is_string($line)) {
                $text = trim($line);
                if ($text === '') {
                    continue;
                }
                $items[] = ['text' => $text, 'checked' => false];
                continue;
            }

            if (! is_array($line)) {
                continue;
            }

            $text = trim((string) ($line['text'] ?? ''));
            if ($text === '') {
                continue;
            }

            $items[] = [
                'text' => $text,
                'checked' => filter_var($line['checked'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return array_values($items);
    }

    /**
     * Keep the saved wording and apply which boxes are ticked.
     *
     * @param  array<int, mixed>  $checks
     * @return array<int, array{text: string, checked: bool}>
     */
    public function withSuggestedSolutionChecks(array $checks): array
    {
        $checked = [];
        foreach ($checks as $index) {
            if (is_numeric($index)) {
                $checked[(int) $index] = true;
            }
        }

        $items = $this->suggestedSolutionItems();
        foreach ($items as $index => $item) {
            $items[$index]['checked'] = isset($checked[$index]);
        }

        return $items;
    }

    // Relationships
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function assignee()
    {
        return $this->belongsTo(\App\Models\User::class, 'assigned_to');
    }

    public function department()
    {
        return $this->belongsTo(\App\Models\Department::class, 'department_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function lastUpdatedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'last_updated_by');
    }

    public function relatedTrademark()
    {
        return $this->belongsTo(\App\Models\TradeMarkTicket::class, 'related_trademark_id');
    }

    public function relatedLitigation()
    {
        return $this->belongsTo(\Modules\Litigation\Entities\LiCases::class, 'related_litigation_id');
    }

    public function relatedPatent()
    {
        return $this->belongsTo(\Modules\Patent\Entities\PatentTicket::class, 'related_patent_id');
    }

    public function comments()
    {
        return $this->hasMany(SecretaryTicketComment::class, 'ticket_id')->orderBy('created_at')->orderBy('id');
    }

    public function activities()
    {
        return $this->hasMany(SecretaryTicketActivity::class, 'ticket_id');
    }

    /**
     * Which secretary prep screen applies: clients | agents | general.
     * Uses the DB column, then JSON `team`. An explicit empty team means nothing
     * was selected. Older rows with no team key are inferred from filled blocks.
     */
    public function resolveSecretaryPrepTeam(): ?string
    {
        if (filled($this->secretary_prep_team)) {
            return $this->secretary_prep_team;
        }

        $p = $this->secretary_data_preparation;
        if (! is_array($p)) {
            return null;
        }

        $t = $p['team'] ?? null;
        if (is_string($t) && in_array($t, ['clients', 'agents', 'general'], true)) {
            return $t;
        }

        // Saved after the team dropdown existed. Null/blank means the user left
        // "Select team" empty. Do not guess — every hidden form still stores
        // Reminders as "0", which would otherwise look like Clients Team data.
        if (array_key_exists('team', $p)) {
            return null;
        }

        $hasValues = static function (?array $block): bool {
            if ($block === null || $block === []) {
                return false;
            }
            foreach ($block as $key => $v) {
                if ($key === 'reminders' && ($v === 0 || $v === '0' || $v === 0.0 || $v === '0.0')) {
                    continue;
                }
                if (is_string($v) && trim($v) !== '') {
                    return true;
                }
                if (is_numeric($v) && (float) $v !== 0.0) {
                    return true;
                }
            }

            return false;
        };

        if ($hasValues($p['c'] ?? null)) {
            return 'clients';
        }
        if ($hasValues($p['a'] ?? null)) {
            return 'agents';
        }
        if ($hasValues($p['g'] ?? null)) {
            return 'general';
        }

        return null;
    }

    // Scopes
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeResolved($query)
    {
        return $query->where('status', 'resolved');
    }

    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeAssignedTo($query, $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    public function scopeCreatedBy($query, $userId)
    {
        return $query->where('created_by', $userId);
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())->whereNotIn('status', ['resolved', 'closed', 'cancelled']);
    }

    // Accessors & Mutators
    public function getPriorityColorAttribute()
    {
        return match($this->priority) {
            'urgent' => 'danger',
            'high' => 'warning',
            'medium' => 'info',
            'low' => 'success',
            default => 'secondary'
        };
    }

    public function getStatusColorAttribute()
    {
        return match($this->status) {
            'open' => 'primary',
            'in_progress' => 'info',
            'pending' => 'warning',
            'resolved' => 'success',
            'closed' => 'secondary',
            'cancelled' => 'danger',
            default => 'secondary'
        };
    }

    public function getIsOverdueAttribute()
    {
        return $this->due_date && $this->due_date < now() && !in_array($this->status, ['resolved', 'closed', 'cancelled']);
    }

    public function getDaysOpenAttribute()
    {
        return (int) $this->created_at->diffInDays(now(), true);
    }

    // Methods
    public function generateTicketNumber()
    {
        $prefix = 'SEC';
        $year = date('Y');
        $month = date('m');

        // Important: include soft-deleted rows so numbers are never reused.
        $prefixYm = $prefix . $year . $month;

        $maxSeq = (int) static::withTrashed()
            ->where('ticket_number', 'like', $prefixYm . '%')
            ->selectRaw('MAX(CAST(RIGHT(ticket_number, 4) AS UNSIGNED)) as max_seq')
            ->value('max_seq');

        $sequence = $maxSeq > 0 ? $maxSeq + 1 : 1;

        return $prefixYm . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function assignTo($userId, $assignedBy = null)
    {
        $this->update([
            'assigned_to' => $userId,
            'last_updated_by' => $assignedBy ?? auth()->id()
        ]);

        $this->activities()->create([
            'action' => 'assigned',
            'description' => 'Ticket assigned to ' . \App\Models\User::find($userId)->name,
            'performed_by' => $assignedBy ?? auth()->id()
        ]);
    }

    public function updateStatus($status, $updatedBy = null)
    {
        $oldStatus = $this->status;
        $this->update([
            'status' => $status,
            'last_updated_by' => $updatedBy ?? auth()->id()
        ]);

        if ($status === 'resolved') {
            $this->update(['resolved_at' => now()]);
        } elseif ($status === 'closed') {
            $this->update(['closed_at' => now()]);
        }

        $this->activities()->create([
            'action' => 'status_changed',
            'description' => "Status changed from {$oldStatus} to {$status}",
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $status],
            'performed_by' => $updatedBy ?? auth()->id()
        ]);
    }
}
