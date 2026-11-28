<?php

namespace Modules\CompanyTasks\Entities;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TicketTemplate extends Model
{
    use SoftDeletes;

    protected $table = 'ct_ticket_templates';

    protected $fillable = [
        'name',
        'description',
        'department_id',
        'created_by',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(TicketTemplateStep::class, 'template_id')->orderBy('position');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(TicketTemplateChecklist::class, 'template_id')->orderBy('position');
    }
}

