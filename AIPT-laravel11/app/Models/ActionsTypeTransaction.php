<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Role;

class ActionsTypeTransaction extends Model
{
    use HasFactory;

      protected $fillable = ['name', 'role_ranks', 'department_id','has_bills','draft'];

    protected $casts = [
        'role_ranks' => 'array',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'user_action_type_transaction',
            'actions_type_transaction_id',
            'user_id'
        )->withTimestamps();
    }

    /**
     * Types a user may pick when creating a transaction.
     * Unrestricted users (no assignments) see every type in the department.
     */
    public static function availableForUser($user, ?int $departmentId = null)
    {
        $query = static::query()->orderBy('name');
        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($user) {
            $ids = $user->allowedActionTypeIds($departmentId);
            if ($ids !== null) {
                $query->whereIn('id', $ids ?: [0]);
            }
        }

        return $query->get(['id', 'name']);
    }

    /**
     * Format role_ranks for display: grouped by step (rank) as "Step N: Role A or Role B".
     */
    public function getRoleRanksFormattedAttribute()
    {
        $byRank = [];
        foreach ($this->role_ranks ?? [] as $item) {
            if (!isset($item['role_id'])) continue;
            $rank = isset($item['rank']) ? (int) $item['rank'] : 1;
            $role = Role::find($item['role_id']);
            $name = $role ? $role->name : ('Role #' . $item['role_id']);
            if (!isset($byRank[$rank])) $byRank[$rank] = [];
            $byRank[$rank][] = $name;
        }
        ksort($byRank, SORT_NUMERIC);
        return collect($byRank)->map(function ($names, $rank) {
            return 'Step ' . $rank . ': ' . implode(' or ', $names);
        })->values()->all();
    }


}
