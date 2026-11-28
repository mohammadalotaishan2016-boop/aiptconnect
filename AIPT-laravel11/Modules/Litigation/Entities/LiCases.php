<?php

namespace Modules\Litigation\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiCases extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'li_cases';

    protected $fillable = [
        'aiptref', 'department', 'case_number', 'title',
        'client_id', 'attorney_id', 'associate_id', 'country_id', 'methode_id', 'procedure_id',
        'case_type', 'status', 'filing_date', 'closing_date', 'next_procedure_date',
        'description', 'img_path', 'added_by', 'transrelated',
    ];

    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\LiCasesFactory::new();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(LiClient::class, 'client_id');
    }

    public function attorney(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attorney_id');
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function associate(): BelongsTo
    {
        return $this->belongsTo(LiAssociate::class, 'associate_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(LiCountry::class, 'country_id');
    }

    public function methode(): BelongsTo
    {
        return $this->belongsTo(LiMethode::class, 'methode_id');
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(LiProcedure::class, 'procedure_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(LiCaseNote::class, 'case_id');
    }

    public function hearings(): HasMany
    {
        return $this->hasMany(LiCourtHearing::class, 'case_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LiDocument::class, 'case_id');
    }
}
