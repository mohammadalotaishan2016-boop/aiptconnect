<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSearchSelection extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_search_selections';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'search_term',
        'search_language',
        'country_id',
        'class',
        'selected_product_id',
        'match_type',
        'confidence_score',
        'user_id',
        'session_id',
        'import_batch_id',
        'excel_row_number',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'class' => 'integer',
        'confidence_score' => 'float',
        'excel_row_number' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that made the selection.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the selected product.
     */
    public function selectedProduct(): BelongsTo
    {
        return $this->belongsTo(ProductsRecogniser::class, 'selected_product_id');
    }

    /**
     * Get the country.
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Get the import batch if this selection is from an Excel import.
     */
    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ExcelImportBatch::class, 'import_batch_id', 'batch_id');
    }

    /**
     * Scope to get selections by user.
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to get selections by search term.
     */
    public function scopeBySearchTerm($query, string $searchTerm)
    {
        return $query->where('search_term', 'LIKE', "%{$searchTerm}%");
    }

    /**
     * Scope to get selections by match type.
     */
    public function scopeByMatchType($query, string $matchType)
    {
        return $query->where('match_type', $matchType);
    }

    /**
     * Scope to get recent selections.
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays((int) $days));
    }
}

