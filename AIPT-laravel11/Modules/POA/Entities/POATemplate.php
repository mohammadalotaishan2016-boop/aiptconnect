<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class POATemplate extends Model
{
    use SoftDeletes;

    protected $table = 'poa_templates';

    protected $fillable = [
        'template_name', 'type_id', 'country_id', 'layout',
        'header_en', 'header_ar', 'template_content', 'css_styles',
        'available_variables', 'description', 'is_active', 'is_default',
        'requires_signature', 'signature_field_label', 'signature_instructions',
        'added_by',
    ];

    protected $casts = [
        'available_variables' => 'array',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'requires_signature' => 'boolean',
    ];

    public function type()
    {
        return $this->belongsTo(POAType::class, 'type_id');
    }

    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }

    public function clauses()
    {
        return $this->belongsToMany(POAClause::class, 'poa_template_clauses', 'template_id', 'clause_id')
            ->withPivot('sort_order', 'is_required')
            ->orderBy('poa_template_clauses.sort_order');
    }

    public function actions()
    {
        return $this->belongsToMany(POAAction::class, 'poa_template_actions', 'template_id', 'action_id');
    }

    public function subjectMatters()
    {
        return $this->belongsToMany(
            POASubjectMatter::class,
            'poa_template_subject_matters',
            'template_id',
            'subject_matter_id'
        );
    }

    public function signatures()
    {
        return $this->hasMany(POASignature::class, 'poa_template_id');
    }

    public static function getDefaultForType(int $typeId, ?int $countryId = null): ?self
    {
        $templates = self::getForType($typeId, $countryId);

        return $templates->firstWhere('is_default', true) ?? $templates->first();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function getForType(int $typeId, ?int $countryId = null)
    {
        $query = self::with('country')
            ->where('type_id', $typeId)
            ->where('is_active', true);

        if ($countryId) {
            $query->where(function ($q) use ($countryId) {
                $q->where('country_id', $countryId)->orWhereNull('country_id');
            })->orderByRaw('CASE WHEN country_id = ? THEN 0 WHEN country_id IS NULL THEN 1 ELSE 2 END', [$countryId]);
        }

        return $query->orderByDesc('is_default')->orderBy('template_name')->get();
    }
}
