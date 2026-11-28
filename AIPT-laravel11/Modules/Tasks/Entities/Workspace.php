<?php

namespace Modules\Tasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Workspace extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tasks_workspaces';

    protected $fillable = [
        'name', 'slug', 'description', 'color', 'icon',
        'owner_id', 'settings', 'archived_at',
    ];

    protected $casts = [
        'settings' => 'array',
        'archived_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(WorkspaceMember::class, 'workspace_id');
    }

    public function statusColumns(): HasMany
    {
        return $this->hasMany(StatusColumn::class, 'workspace_id')->orderBy('position');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'workspace_id');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class, 'workspace_id');
    }

    public function isMember(int $userId): bool
    {
        if ((int) $this->owner_id === $userId) {
            return true;
        }
        return $this->members()->where('user_id', $userId)->exists();
    }

    public function memberRole(int $userId): ?string
    {
        if ((int) $this->owner_id === $userId) {
            return 'owner';
        }
        $row = $this->members()->where('user_id', $userId)->first();
        return $row?->role;
    }

    public function scopeAccessibleBy($query, int $userId)
    {
        return $query->whereNull('archived_at')->where(function ($q) use ($userId) {
            $q->where('owner_id', $userId)
              ->orWhereHas('members', fn ($m) => $m->where('user_id', $userId));
        });
    }
}
