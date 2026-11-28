<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class POADraft extends Model
{
    use SoftDeletes;

    protected $table = 'poa_drafts';

    protected $fillable = [
        'title', 'body_en', 'body_ar', 'is_active', 'added_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function countries()
    {
        return $this->belongsToMany(\App\Models\Country::class, 'poa_draft_countries', 'draft_id', 'country_id');
    }

    public function author()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }
}
