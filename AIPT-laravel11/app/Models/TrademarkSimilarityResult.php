<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrademarkSimilarityResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_trademark_id',
        'target_trademark_id',
        'similarity_score',
        'similarity_details',
        'is_manual_review',
        'review_notes'
    ];

    protected $casts = [
        'similarity_score' => 'decimal:4',
        'similarity_details' => 'array',
        'is_manual_review' => 'boolean'
    ];

    /**
     * Get the source trademark
     */
    public function sourceTrademark(): BelongsTo
    {
        return $this->belongsTo(TradeMarkTicket::class, 'source_trademark_id');
    }

    /**
     * Get the target trademark
     */
    public function targetTrademark(): BelongsTo
    {
        return $this->belongsTo(TradeMarkTicket::class, 'target_trademark_id');
    }

    /**
     * Get similarity details as an array
     */
    public function getDetailsArray(): array
    {
        return is_string($this->similarity_details) 
            ? json_decode($this->similarity_details, true) 
            : $this->similarity_details;
    }

    /**
     * Scope for high similarity results
     */
    public function scopeHighSimilarity($query, $threshold = 0.8)
    {
        return $query->where('similarity_score', '>=', $threshold);
    }

    /**
     * Scope for manual review results
     */
    public function scopeNeedsReview($query)
    {
        return $query->where('is_manual_review', true);
    }
}