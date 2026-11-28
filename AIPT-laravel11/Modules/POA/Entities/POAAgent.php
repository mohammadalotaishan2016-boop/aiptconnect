<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POAAgent extends Model
{
    protected $table = 'poa_agents';

    protected $fillable = [
        'code', 'name_en', 'name_ar', 'company_type_en', 'company_type_ar',
        'address_en', 'address_ar', 'civil_record_no', 'country_id',
        'is_active', 'sort_order',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

    public function documents()
    {
        return $this->belongsToMany(POADocument::class, 'poa_document_agents', 'agent_id', 'document_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Appointed on every Signed and Draft POA. Other agents may be added.
     */
    public static function requiredId(): ?int
    {
        $id = static::query()->where('civil_record_no', '1005593569')->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    public static function withRequiredAgent(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $required = static::requiredId();
        if ($required && ! in_array($required, $ids, true)) {
            array_unshift($ids, $required);
        }

        return $ids;
    }

    public function fullNameEn(): string
    {
        $parts = array_filter([$this->name_en, $this->company_type_en ? "({$this->company_type_en})" : null]);

        return implode(' ', $parts);
    }
}
