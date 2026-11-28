<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POASubjectMatter extends Model
{
    protected $table = 'poa_subject_matters';

    protected $fillable = ['code', 'label_en', 'label_ar', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function actions()
    {
        return $this->belongsToMany(
            POAAction::class,
            'poa_action_subject_matter',
            'subject_matter_id',
            'action_id'
        );
    }

    public function documents()
    {
        return $this->belongsToMany(POADocument::class, 'poa_document_subjects', 'subject_matter_id', 'document_id');
    }

    public function templates()
    {
        return $this->belongsToMany(
            POATemplate::class,
            'poa_template_subject_matters',
            'subject_matter_id',
            'template_id'
        );
    }
}
