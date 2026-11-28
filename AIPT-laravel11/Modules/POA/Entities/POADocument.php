<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class POADocument extends Model
{
    use SoftDeletes;

    protected $table = 'poa_documents';

    protected $fillable = [
        'reference', 'type_id', 'template_id',
        'applicant_name', 'applicant_name_ar', 'applicant_address', 'applicant_address_ar',
        'representative_name', 'representative_title',
        'jointly_or_separately',
        'duration_type_id', 'duration_years',
        'rendered_content_en', 'rendered_content_ar', 'rendered_payload', 'rendered_html_snapshot',
        'status', 'source_module', 'linkable_type', 'linkable_id',
        'client_id', 'portal_client_id', 'applicant_id', 'created_by', 'signed_at',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
        'duration_years' => 'integer',
        'rendered_payload' => 'array',
    ];

    public function type()
    {
        return $this->belongsTo(POAType::class, 'type_id');
    }

    public function template()
    {
        return $this->belongsTo(POATemplate::class, 'template_id');
    }

    public function durationType()
    {
        return $this->belongsTo(POADurationType::class, 'duration_type_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function agents()
    {
        return $this->belongsToMany(POAAgent::class, 'poa_document_agents', 'document_id', 'agent_id');
    }

    public function actions()
    {
        return $this->belongsToMany(POAAction::class, 'poa_document_actions', 'document_id', 'action_id');
    }

    public function subjectMatters()
    {
        return $this->belongsToMany(POASubjectMatter::class, 'poa_document_subjects', 'document_id', 'subject_matter_id');
    }

    public function legalPowers()
    {
        return $this->belongsToMany(POALegalPower::class, 'poa_document_legal_powers', 'document_id', 'legal_power_id');
    }

    public function countries()
    {
        return $this->belongsToMany(\App\Models\Country::class, 'poa_document_countries', 'document_id', 'country_id');
    }

    public function signature()
    {
        return $this->hasOne(POASignature::class, 'poa_document_id');
    }

    public function linkable()
    {
        return $this->morphTo();
    }

    public static function generateReference(): string
    {
        return 'POA-' . strtoupper(uniqid()) . '-' . now()->format('Ymd');
    }

    public function isLegalized(): bool
    {
        return $this->type && $this->type->code === 'legalized';
    }

    public function isSigned(): bool
    {
        return $this->status === 'signed';
    }
}
