<?php

namespace Modules\TaskOps\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeResponsibilityWeeklyEvaluation extends Model
{
    protected $table = 'task_ops_employee_responsibility_weekly_evaluations';

    protected $fillable = [
        'responsibility_id',
        'employee_user_id',
        'reviewer_user_id',
        'week_start_date',
        'score',
        'comment',
    ];

    protected $casts = [
        'week_start_date' => 'date',
        'score' => 'integer',
    ];

    public function responsibility(): BelongsTo
    {
        return $this->belongsTo(EmployeeResponsibility::class, 'responsibility_id');
    }

    public function employeeUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }
}

