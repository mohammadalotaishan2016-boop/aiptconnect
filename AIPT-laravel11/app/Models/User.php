<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasRoles {
        HasRoles::hasRole as spatieHasRole;
    }

    /**
     * Names loaded from role_has_permissions for this user's role_id.
     *
     * @var array<int, string>|null
     */
    protected ?array $legacyRolePermissionNamesCache = null;
  

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'gender',
        'department_id',
        'manger_id',
        'role_id',
        'img_path',
        'status',
        'login_status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Litigation attorneys: users of the department set in config('litigation.attorney_department_id').
     */
    public function scopeLitigationAttorneys($query)
    {
        return $query->where($this->qualifyColumn('department_id'), config('litigation.attorney_department_id'));
    }

    /**
     * Get the department that the user belongs to
     */
    public function department()
    {
        return $this->belongsTo(\App\Models\Department::class);
    }

    public function assignedActionTypes()
    {
        return $this->belongsToMany(
            ActionsTypeTransaction::class,
            'user_action_type_transaction',
            'user_id',
            'actions_type_transaction_id'
        )->withTimestamps();
    }

    /**
     * Whether this user has an explicit type whitelist.
     * No rows = unrestricted (can use every type).
     */
    public function hasActionTypeRestrictions(): bool
    {
        return $this->assignedActionTypes()->exists();
    }

    /**
     * Assigned type IDs, or null when the user is unrestricted.
     *
     * @return int[]|null
     */
    public function allowedActionTypeIds(?int $departmentId = null): ?array
    {
        if (!$this->hasActionTypeRestrictions()) {
            return null;
        }

        $query = $this->assignedActionTypes();
        if ($departmentId) {
            $query->where('actions_type_transactions.department_id', $departmentId);
        }

        return $query->pluck('actions_type_transactions.id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function canUseActionType(int $typeId): bool
    {
        $ids = $this->allowedActionTypeIds();
        return $ids === null || in_array($typeId, $ids, true);
    }

    /**
     * Get the manager that this user reports to
     */
    public function manager()
    {
        return $this->belongsTo(User::class, 'manger_id');
    }

    /**
     * Get the employees that report to this user (if they are a manager)
     */
    public function employees()
    {
        return $this->hasMany(User::class, 'manger_id');
    }

    /**
     * Permission names on users.role_id.
     * Spatie only reads model_has_roles, so a role edited in the admin screen
     * can hold a permission this user still fails can() for.
     *
     * @return array<int, string>
     */
    public function legacyRolePermissionNames(): array
    {
        if (! $this->role_id) {
            return [];
        }

        if (isset($this->legacyRolePermissionNamesCache)) {
            return $this->legacyRolePermissionNamesCache;
        }

        return $this->legacyRolePermissionNamesCache = DB::table('role_has_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('role_has_permissions.role_id', $this->role_id)
            ->where('permissions.guard_name', 'web')
            ->pluck('permissions.name')
            ->all();
    }

    /**
     * Check if user has permission via legacy role_id (when not in model_has_roles).
     * Fixes: users with role_id + role_has_permissions but missing model_has_roles entry.
     */
    public function canViaLegacyRole(string $permission): bool
    {
        return in_array($permission, $this->legacyRolePermissionNames(), true);
    }

    /**
     * Spatie hasRole() only reads model_has_roles. The role screen stores the
     * same role on users.role_id, so both assignments must count.
     *
     * @param  string|int|array|\Spatie\Permission\Contracts\Role|\Illuminate\Support\Collection|\BackedEnum  $roles
     */
    public function hasRole($roles, ?string $guard = null): bool
    {
        if ($this->spatieHasRole($roles, $guard)) {
            return true;
        }

        if (! $this->role_id || (! is_string($roles) && ! is_int($roles) && ! $roles instanceof \BackedEnum)) {
            return false;
        }

        $expected = $roles instanceof \BackedEnum ? $roles->value : $roles;
        if (is_int($expected)) {
            return (int) $expected === (int) $this->role_id;
        }

        $role = $this->role;
        if (! $role || $role->name !== $expected) {
            return false;
        }

        return $guard === null || ($role->guard_name ?? null) === $guard;
    }

    public function canEnterPoa(): bool
    {
        foreach (\Modules\POA\Policies\POADocumentPolicy::ENTRY_PERMISSIONS as $permission) {
            if ($this->can($permission) || $this->canViaLegacyRole($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Spatie only sees model_has_roles. The role screen saves users.role_id,
     * so a granted role permission must count here too.
     *
     * @param  string|int|\Spatie\Permission\Contracts\Permission|\BackedEnum  $permission
     */
    public function hasPermissionTo($permission, $guardName = null): bool
    {
        try {
            $resolved = $this->filterPermission($permission, $guardName);
            if ($this->hasDirectPermission($resolved) || $this->hasPermissionViaRole($resolved)) {
                return true;
            }
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist) {
            $resolved = null;
        }

        $name = $permission instanceof \BackedEnum
            ? (string) $permission->value
            : ($permission instanceof \Spatie\Permission\Contracts\Permission
                ? $permission->name
                : (string) $permission);

        return $this->canViaLegacyRole($name);
    }

    /**
     * Check permission via Spatie OR legacy role_id (production fix for users not in model_has_roles).
     */
    public function canTransaction(string $permission): bool
    {
        return $this->can($permission) || $this->canViaLegacyRole($permission);
    }

    /**
     * Whether the user may view/edit Has Bills on transaction reports.
     * Accounting department (id 9) or users with transaction-toggle-bill permission.
     */
    public function canToggleTransactionBill(): bool
    {
        return $this->department_id == 9 || $this->canTransaction('transaction-toggle-bill');
    }

    /**
     * Get audit logs for this user
     */
    public function auditLogs()
    {
        return $this->hasMany(\Modules\Accounting\Entities\AuditLog::class);
    }

    /**
     * Get HR employee information for this user
     */
    public function hrEmployee()
    {
        return $this->hasOne(\Modules\HR\Entities\Employee::class, 'user_id');
    }

    /**
     * Get HR role of this user
     */
    public function getHrRoleAttribute()
    {
        return $this->hrEmployee?->hr_role ?? null;
    }

    /**
     * Get HR department of this user
     */
    public function getHrDepartmentAttribute()
    {
        return $this->hrEmployee?->department;
    }
}
