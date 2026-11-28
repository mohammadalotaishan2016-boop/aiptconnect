<?php

namespace Modules\ClientPortal\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class PortalClient extends Authenticatable
{
    use SoftDeletes, Notifiable;

    protected $fillable = [
        'username',
        'email',
        'password',
        'phone',
        'whatsapp_number',
        'whatsapp_url',
        'whatsapp_enabled',
        'company_name',
        'company_logo',
        'contact_person',
        'address',
        'applicant_name',
        'applicant_address',
        'representative_name',
        'representative_title',
        'country',
        'city',
        'language',
        'status',
        'email_verified',
        'email_verification_token',
        'email_verified_at',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'email_verification_token',
    ];

    protected $casts = [
        'status' => 'boolean',
        'whatsapp_enabled' => 'boolean',
        'email_verified' => 'boolean',
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get all department access records for this client
     */
    public function accessRecords()
    {
        return $this->hasMany(PortalClientAccess::class, 'portal_client_id');
    }

    /**
     * Get active department access records only
     */
    public function activeAccess()
    {
        return $this->hasMany(PortalClientAccess::class, 'portal_client_id')
            ->where('has_access', true);
    }

    /**
     * Get trademark access
     */
    public function trademarkAccess()
    {
        return $this->hasMany(PortalClientAccess::class, 'portal_client_id')
            ->where('department', 'trademark')
            ->where('has_access', true);
    }

    /**
     * Get patent access
     */
    public function patentAccess()
    {
        return $this->hasMany(PortalClientAccess::class, 'portal_client_id')
            ->where('department', 'patent')
            ->where('has_access', true);
    }

    /**
     * Get litigation access
     */
    public function litigationAccess()
    {
        return $this->hasMany(PortalClientAccess::class, 'portal_client_id')
            ->where('department', 'litigation')
            ->where('has_access', true);
    }

    /**
     * Get accounting access (maps to Accounting module acc_clients.id)
     */
    public function accountingAccess()
    {
        return $this->hasMany(PortalClientAccess::class, 'portal_client_id')
            ->where('department', 'accounting')
            ->where('has_access', true);
    }

    /**
     * Get all notes created by or for this client
     */
    public function notes()
    {
        return $this->hasMany(PortalClientNote::class, 'portal_client_id');
    }

    /**
     * Get unresolved notes
     */
    public function unresolvedNotes()
    {
        return $this->hasMany(PortalClientNote::class, 'portal_client_id')
            ->where('is_resolved', false);
    }

    /**
     * Get activity logs
     */
    public function activityLogs()
    {
        return $this->hasMany(PortalActivityLog::class, 'portal_client_id');
    }

    /**
     * Get notifications
     */
    public function notifications()
    {
        return $this->hasMany(PortalNotification::class, 'portal_client_id');
    }

    /**
     * Get unread notifications
     */
    public function unreadNotifications()
    {
        return $this->hasMany(PortalNotification::class, 'portal_client_id')
            ->where('is_read', false);
    }

    /**
     * Applicant name, address, and legal representative are entered once on the profile.
     */
    public function hasPoaProfile(): bool
    {
        foreach (['applicant_name', 'applicant_address', 'representative_name', 'representative_title'] as $field) {
            if (trim((string) $this->{$field}) === '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if client has access to a specific department
     */
    public function hasAccessTo($department)
    {
        return $this->accessRecords()
            ->where('department', $department)
            ->where('has_access', true)
            ->exists();
    }

    /**
     * Get all trademarks this client has access to
     */
    public function getTrademarks()
    {
        $clientIds = $this->trademarkAccess()->pluck('department_client_id');
        if ($clientIds->isEmpty()) {
            return collect();
        }
        
        return \App\Models\TradeMarkTicket::whereIn('client_id', $clientIds)->get();
    }

    /**
     * Get all patents this client has access to
     */
    public function getPatents()
    {
        $ptClientIds = $this->patentAccess()->pluck('department_client_id');
        if ($ptClientIds->isEmpty()) {
            return collect();
        }
        
        // Patents use a many-to-many relationship through pt_clients_fks table
        $patentIds = \DB::table('pt_clients_fks')
            ->whereIn('pt_client_id', $ptClientIds)
            ->where('table_type', 'pt_patent_tkts')
            ->pluck('table_id');
        
        if ($patentIds->isEmpty()) {
            return collect();
        }
        
        return \Modules\Patent\Entities\PatentTicket::whereIn('id', $patentIds)->get();
    }

    /**
     * Get all litigation cases this client has access to
     */
    public function getLitigationCases()
    {
        $clientIds = $this->litigationAccess()->pluck('department_client_id');
        if ($clientIds->isEmpty()) {
            return collect();
        }
        
        return \Modules\Litigation\Entities\LiCases::whereIn('client_id', $clientIds)->get();
    }

    /**
     * Get all accounting statements this client has access to.
     */
    public function getAccountingStatements()
    {
        $accClientIds = $this->accountingAccess()->pluck('department_client_id');
        if ($accClientIds->isEmpty()) {
            return collect();
        }

        return \Modules\Accounting\Entities\Statement::with(['client', 'country', 'statementLines'])
            ->whereIn('client_id', $accClientIds)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeVerified($query)
    {
        return $query->where('email_verified', true);
    }

    /**
     * Accessors
     */
    public function getTotalTrademarksAttribute()
    {
        return $this->getTrademarks()->count();
    }

    public function getTotalPatentsAttribute()
    {
        return $this->getPatents()->count();
    }

    public function getTotalCasesAttribute()
    {
        return $this->getLitigationCases()->count();
    }

    public function getUnreadNotificationsCountAttribute()
    {
        return $this->unreadNotifications()->count();
    }

    public function getUnresolvedNotesCountAttribute()
    {
        return $this->unresolvedNotes()->count();
    }

    /**
     * Get WhatsApp chat URL
     */
    public function getWhatsappChatUrlAttribute()
    {
        if ($this->whatsapp_url) {
            return $this->whatsapp_url;
        }

        if ($this->whatsapp_number) {
            // Remove any non-numeric characters
            $number = preg_replace('/[^0-9]/', '', $this->whatsapp_number);
            return "https://wa.me/{$number}";
        }

        return null;
    }
}

