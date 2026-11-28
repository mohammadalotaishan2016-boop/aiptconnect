<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrademarkChangeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'trademark_id',
        'field_name',
        'old_value',
        'new_value',
        'old_values_json',
        'new_values_json',
        'changed_fields',
        'action',
        'effective_at',
        'old_methode_id',
        'new_methode_id',
        'old_procedure_id',
        'new_procedure_id',
        'change_reason',
        'changed_by',
        'ip_address',
        'user_agent',
        'notes'
    ];

    protected $casts = [
        'old_values_json' => 'array',
        'new_values_json' => 'array',
        'changed_fields' => 'array',
        'effective_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Field labels for human-readable display
     */
    public static $fieldLabels = [
        'trademark_name' => 'Trademark Name',
        'client_id' => 'Client',
        'associate_id' => 'Associate',
        'country_id' => 'Country',
        'methode_id' => 'Status/Method',
        'procedure_id' => 'Procedure',
        'assigned_to' => 'Assigned To',
        'applicant_id' => 'Applicant',
        'aiptref' => 'AIPT Reference',
        'clientref' => 'Client Reference',
        'class' => 'Class',
        'register_no' => 'Register Number',
        'filing_no' => 'Filing Number',
        'filing_date' => 'Filing Date',
        'renewal_date' => 'Renewal Date',
        'img_paths' => 'Logo Image',
        'folder_path' => 'Folder Path',
        'client_comments' => 'Client Comments',
        'verified_at' => 'Verified label',
    ];

    // Relationships
    public function trademark()
    {
        return $this->belongsTo(TradeMarkTicket::class, 'trademark_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function oldMethode()
    {
        return $this->belongsTo(Methode::class, 'old_methode_id');
    }

    public function newMethode()
    {
        return $this->belongsTo(Methode::class, 'new_methode_id');
    }

    public function oldProcedure()
    {
        return $this->belongsTo(Procedure::class, 'old_procedure_id');
    }

    public function newProcedure()
    {
        return $this->belongsTo(Procedure::class, 'new_procedure_id');
    }

    /**
     * Get human-readable field label
     */
    public function getFieldLabel()
    {
        return self::$fieldLabels[$this->field_name] ?? ucwords(str_replace('_', ' ', $this->field_name));
    }

    /**
     * Get formatted action name
     */
    public function getActionLabel()
    {
        return ucfirst($this->action);
    }

    /**
     * Scope to get logs for a specific trademark
     */
    public function scopeForTrademark($query, $trademarkId)
    {
        return $query->where('trademark_id', $trademarkId);
    }

    /**
     * Scope to get logs by action type
     */
    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope to get recent logs
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays((int) $days));
    }
}