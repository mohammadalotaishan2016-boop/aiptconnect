<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NiceClassification extends Model
{
    use HasFactory;

    protected $fillable = [
        'country_id',
        'class_number',
        'language',
        'title',
        'description',
        'examples',
        'icon',
        'color',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'class_number' => 'integer',
    ];

    /**
     * Get the country that owns the classification
     */
    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Get examples as array
     */
    public function getExamplesArrayAttribute()
    {
        if (empty($this->examples)) {
            return [];
        }
        return array_filter(array_map('trim', explode(',', $this->examples)));
    }

    /**
     * Check if this is international (default) version
     */
    public function isInternational()
    {
        return is_null($this->country_id);
    }

    /**
     * Scope to filter by country
     */
    public function scopeForCountry($query, $countryId)
    {
        if (is_null($countryId)) {
            return $query->whereNull('country_id');
        }
        return $query->where('country_id', $countryId);
    }

    /**
     * Scope to filter by class number
     */
    public function scopeForClass($query, $classNumber)
    {
        return $query->where('class_number', $classNumber);
    }

    /**
     * Scope to filter by language
     */
    public function scopeForLanguage($query, $language = 'en')
    {
        return $query->where('language', $language);
    }

    /**
     * Scope to get active only
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
