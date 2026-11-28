<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrademarkImageEmbedding extends Model
{
    use HasFactory;

    protected $fillable = [
        'trademark_id',
        'image_path',
        'image_embedding',
        'image_hash',
        'image_features',
        'similarity_threshold'
    ];

    protected $casts = [
        'image_embedding' => 'array',
        'image_features' => 'array',
        'similarity_threshold' => 'decimal:4'
    ];

    /**
     * Get the trademark that owns the embedding
     */
    public function trademark(): BelongsTo
    {
        return $this->belongsTo(TradeMarkTicket::class, 'trademark_id');
    }

    /**
     * Get similarity results where this is the source
     */
    public function sourceSimilarities()
    {
        return $this->hasMany(TrademarkSimilarityResult::class, 'source_trademark_id', 'trademark_id');
    }

    /**
     * Get similarity results where this is the target
     */
    public function targetSimilarities()
    {
        return $this->hasMany(TrademarkSimilarityResult::class, 'target_trademark_id', 'trademark_id');
    }

    /**
     * Get the image embedding as an array
     */
    public function getEmbeddingArray(): array
    {
        return is_string($this->image_embedding) 
            ? json_decode($this->image_embedding, true) 
            : $this->image_embedding;
    }

    /**
     * Get the image features as an array
     */
    public function getFeaturesArray(): array
    {
        return is_string($this->image_features) 
            ? json_decode($this->image_features, true) 
            : $this->image_features;
    }
}