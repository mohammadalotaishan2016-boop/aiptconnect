<?php

namespace Modules\TradeMarks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class POATemplate extends Model
{
    use SoftDeletes, HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Modules\TradeMarks\Database\Factories\POATemplateFactory::new();
    }

    protected $table = 'poa_templates';

    protected $fillable = [
        'template_name',
        'country_id',
        'template_content',
        'available_variables',
        'description',
        'is_active',
        'requires_signature',
        'signature_field_label',
        'signature_instructions',
        'added_by',
    ];

    protected $casts = [
        'available_variables' => 'array',
        'is_active' => 'boolean',
        'requires_signature' => 'boolean',
    ];

    /**
     * Get the country that owns the template
     */
    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

    /**
     * Get the user who created the template
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }

    /**
     * Get all signatures for this template
     */
    public function signatures()
    {
        return $this->hasMany(\Modules\TradeMarks\Entities\POASignature::class, 'poa_template_id');
    }

    /**
     * Extract variables from template content
     * Variables format: {variable_name}
     */
    public function extractVariables()
    {
        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $this->template_content, $matches);
        return array_unique($matches[1]);
    }

    /**
     * Replace variables in template with actual values
     */
    public function renderTemplate(array $variables)
    {
        $content = $this->template_content;
        
        foreach ($variables as $key => $value) {
            $content = str_replace('{' . $key . '}', $value, $content);
        }
        
        return $content;
    }

    /**
     * Get templates by country
     */
    public static function getByCountry($countryId)
    {
        return self::where('country_id', $countryId)
                   ->where('is_active', true)
                   ->orderBy('template_name')
                   ->get();
    }
}

