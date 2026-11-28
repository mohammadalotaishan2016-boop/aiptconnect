<?php

namespace Modules\TaskOps\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeResponsibility extends Model
{
    use SoftDeletes;

    protected $table = 'task_ops_employee_responsibilities';

    protected $fillable = [
        'employee_user_id',
        'title',
        'description',
        'weight',
        'is_active',
        'created_by_user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'weight' => 'integer',
    ];

    public function employeeUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function weeklyEvaluations(): HasMany
    {
        return $this->hasMany(EmployeeResponsibilityWeeklyEvaluation::class, 'responsibility_id');
    }
}

