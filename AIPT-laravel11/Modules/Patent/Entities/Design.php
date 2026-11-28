<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class Design extends Model
{
    use HasFactory;

    protected $table = 'pt_design_tkts';

    protected $fillable = [
        'service_type_id',
        'application_status',
        'client_ref',
        'aipt_ref',
        'design_title',
        'filing_no',
        'filing_date',
        'registration_no',
        'registration_date',
        'procedure_id',
        'methode_id',
        'assigned_to',
        'added_by',
    ];

    protected $casts = [
        'filing_date' => 'date',
        'registration_date' => 'date',
    ];

    /**
     * Get the user who added this design.
     */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * Get the user assigned to this design.
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the procedure.
     */
    public function procedure()
    {
        return $this->belongsTo(\DB::table('pt_procedures')->where('table_type', 'pt_design_tkts'), 'procedure_id');
    }

    /**
     * Get the method/status.
     */
    public function method()
    {
        return $this->belongsTo(\DB::table('pt_methodes')->where('table_type', 'pt_design_tkts'), 'methode_id');
    }

    /**
     * Get country details for this design.
     */
    public function countryDetails()
    {
        return \DB::table('pt_country_details_tkts')
            ->where('table_id', $this->id)
            ->where('table_type', 'pt_design_tkts')
            ->get();
    }

    /**
     * Get transactions for this design.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(PatentTransaction::class, 'patent_id')
            ->where('patent_id', $this->id);
    }

    /**
     * Get clients for this design.
     */
    public function clients()
    {
        return \DB::table('pt_clients')
            ->join('pt_clients_fks', 'pt_clients.id', '=', 'pt_clients_fks.pt_client_id')
            ->where('pt_clients_fks.table_id', $this->id)
            ->where('pt_clients_fks.table_type', 'pt_design_tkts')
            ->select('pt_clients.*')
            ->get();
    }

    /**
     * Get applicants for this design.
     */
    public function applicants()
    {
        return \DB::table('pt_applicants')
            ->join('pt_applicants_fks', 'pt_applicants.id', '=', 'pt_applicants_fks.pt_applicant_id')
            ->where('pt_applicants_fks.table_id', $this->id)
            ->where('pt_applicants_fks.table_type', 'pt_design_tkts')
            ->select('pt_applicants.*')
            ->get();
    }

    /**
     * Get countries for this design.
     */
    public function countries()
    {
        return \DB::table('pt_countries')
            ->join('pt_country_fks', 'pt_countries.id', '=', 'pt_country_fks.country_id')
            ->where('pt_country_fks.table_id', $this->id)
            ->where('pt_country_fks.table_type', 'pt_design_tkts')
            ->select('pt_countries.*')
            ->get();
    }

    /**
     * Get service types for this design.
     */
    public function serviceTypes()
    {
        return \DB::table('pt_service_types')
            ->join('pt_service_types_fks', 'pt_service_types.id', '=', 'pt_service_types_fks.pt_service_type_id')
            ->where('pt_service_types_fks.table_id', $this->id)
            ->where('pt_service_types_fks.table_type', 'pt_design_tkts')
            ->select('pt_service_types.*')
            ->get();
    }

    /**
     * Get associates for this design.
     */
    public function associates()
    {
        return \DB::table('pt_associates')
            ->join('pt_associates_fks', 'pt_associates.id', '=', 'pt_associates_fks.associate_id')
            ->where('pt_associates_fks.table_id', $this->id)
            ->where('pt_associates_fks.table_type', 'pt_design_tkts')
            ->select('pt_associates.*')
            ->get();
    }

    /**
     * Scope a query to filter by status.
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('application_status', $status);
    }


    /**
     * Scope a query to search across multiple fields.
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('design_title', 'LIKE', "%{$search}%")
              ->orWhere('client_ref', 'LIKE', "%{$search}%")
              ->orWhere('aipt_ref', 'LIKE', "%{$search}%")
              ->orWhere('filing_no', 'LIKE', "%{$search}%")
              ->orWhere('registration_no', 'LIKE', "%{$search}%");
        });
    }
}

