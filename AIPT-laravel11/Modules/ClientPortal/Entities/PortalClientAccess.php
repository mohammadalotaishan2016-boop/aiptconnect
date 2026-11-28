<?php

namespace Modules\ClientPortal\Entities;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class PortalClientAccess extends Model
{
    protected $table = 'portal_client_access';

    protected $fillable = [
        'portal_client_id',
        'department',
        'department_client_id',
        'has_access',
        'access_notes',
        'access_granted_at',
        'access_revoked_at',
        'granted_by',
    ];

    protected $casts = [
        'has_access' => 'boolean',
        'access_granted_at' => 'datetime',
        'access_revoked_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the portal client
     */
    public function portalClient()
    {
        return $this->belongsTo(PortalClient::class, 'portal_client_id');
    }

    /**
     * Get the staff user who granted access
     */
    public function grantedBy()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    /**
     * Get the department-specific client
     * This is a polymorphic-like relationship based on department
     */
    public function getDepartmentClient()
    {
        switch ($this->department) {
            case 'trademark':
                return \App\Models\Client::find($this->department_client_id);
            case 'patent':
                return \Modules\Patent\Entities\Client::find($this->department_client_id);
            case 'litigation':
                return \Modules\Litigation\Entities\LiClient::find($this->department_client_id);
            case 'accounting':
                return \Modules\Accounting\Entities\Client::find($this->department_client_id);
            default:
                return null;
        }
    }

    /**
     * Get all items (trademarks/patents/cases) for this access
     */
    public function getAccessibleItems()
    {
        if (!$this->has_access) {
            return collect();
        }

        switch ($this->department) {
            case 'trademark':
                return \App\Models\TradeMarkTicket::where('client_id', $this->department_client_id)->get();
            case 'patent':
                // Patents use pt_clients_fks junction table
                $patentIds = \DB::table('pt_clients_fks')
                    ->where('pt_client_id', $this->department_client_id)
                    ->where('table_type', 'pt_patent_tkts')
                    ->pluck('table_id');
                
                if ($patentIds->isEmpty()) {
                    return collect();
                }
                
                return \Modules\Patent\Entities\PatentTicket::whereIn('id', $patentIds)->get();
            case 'litigation':
                return \Modules\Litigation\Entities\LiCases::where('client_id', $this->department_client_id)->get();
            case 'accounting':
                return \Modules\Accounting\Entities\Statement::where('client_id', $this->department_client_id)->get();
            default:
                return collect();
        }
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('has_access', true);
    }

    public function scopeForDepartment($query, $department)
    {
        return $query->where('department', $department);
    }

    public function scopeTrademarks($query)
    {
        return $query->where('department', 'trademark');
    }

    public function scopePatents($query)
    {
        return $query->where('department', 'patent');
    }

    public function scopeLitigation($query)
    {
        return $query->where('department', 'litigation');
    }

    /**
     * Grant access
     */
    public function grantAccess($userId = null)
    {
        $this->has_access = true;
        $this->access_granted_at = now();
        $this->access_revoked_at = null;
        $this->granted_by = $userId ?? auth()->id();
        $this->save();
    }

    /**
     * Revoke access
     */
    public function revokeAccess()
    {
        $this->has_access = false;
        $this->access_revoked_at = now();
        $this->save();
    }
}

