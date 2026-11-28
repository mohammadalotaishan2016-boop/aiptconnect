<?php

namespace Modules\Secretary\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_name',
        'description',
        'color',
        'is_active',
        'sort_order'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer'
    ];

    /**
     * Get the color badge class
     */
    public function getColorBadgeAttribute()
    {
        return 'badge-' . $this->color;
    }

    /**
     * Scope for active categories
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for ordered categories
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('category_name');
    }

    public function tickets()
    {
        return $this->hasMany(SecretaryTicket::class, 'category_id');
    }

    /**
     * Check if category has associated tickets
     */
    public function hasTickets()
    {
        return $this->tickets()->exists();
    }
}