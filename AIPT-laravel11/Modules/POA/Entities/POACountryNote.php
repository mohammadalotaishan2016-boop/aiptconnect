<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POACountryNote extends Model
{
    protected $table = 'poa_country_notes';

    protected $fillable = [
        'country_id', 'title_en', 'title_ar', 'body_en', 'body_ar',
        'is_active', 'sort_order',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

    /**
     * Plain notes stay escaped. Word-editor HTML is stored already sanitized.
     */
    public function renderedBody(string $field): string
    {
        $html = trim((string) $this->{$field});
        if ($html === '') {
            return '';
        }

        if ($html === strip_tags($html)) {
            return nl2br(e($html));
        }

        return $html;
    }
};
