<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POAAction extends Model
{
    protected $table = 'poa_actions';

    protected $fillable = ['code', 'label_en', 'label_ar', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function subjectMatters()
    {
        return $this->belongsToMany(
            POASubjectMatter::class,
            'poa_action_subject_matter',
            'action_id',
            'subject_matter_id'
        );
    }

    public function documents()
    {
        return $this->belongsToMany(POADocument::class, 'poa_document_actions', 'action_id', 'document_id');
    }

    public function templates()
    {
        return $this->belongsToMany(POATemplate::class, 'poa_template_actions', 'action_id', 'template_id');
    }

    public function scopeForSubjectMatters($query, array $subjectMatterIds)
    {
        if (empty($subjectMatterIds)) {
            return $query;
        }

        return $query->whereHas('subjectMatters', function ($q) use ($subjectMatterIds) {
            $q->whereIn('poa_subject_matters.id', $subjectMatterIds);
        });
    }
}
