<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'department_name',
    ];

    /**
     * Get the users that belong to this department
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Actions type transactions for this department.
     */
    public function actionsTypeTransactions(): HasMany
    {
        return $this->hasMany(ActionsTypeTransaction::class);
    }

    /**
     * Get the department name (alias for department_name)
     */
    public function getNameAttribute(): string
    {
        return $this->department_name ?? '';
    }
}
 