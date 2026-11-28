<?php

namespace Modules\ClientPortal\Entities;

use App\Models\Country;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class PortalClientUpdate extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'section_label',
        'country_id',
        'summary',
        'body',
        'audience',
        'requires_acknowledgement',
        'is_published',
        'published_at',
        'created_by',
    ];

    protected $casts = [
        'requires_acknowledgement' => 'boolean',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(PortalClientUpdateTarget::class, 'portal_client_update_id');
    }

    public function acknowledgements(): HasMany
    {
        return $this->hasMany(PortalClientUpdateAcknowledgement::class, 'portal_client_update_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeRequiresAck($query)
    {
        return $query->where('requires_acknowledgement', true);
    }

    public function scopeVisibleTo($query, PortalClient $client)
    {
        return $query->where(function ($q) use ($client) {
            $q->where('audience', 'all')
                ->orWhere(function ($selected) use ($client) {
                    $selected->where('audience', 'selected')
                        ->whereHas('targets', function ($targets) use ($client) {
                            $targets->where('portal_client_id', $client->id);
                        });
                });
        });
    }

    public function isVisibleTo(PortalClient $client): bool
    {
        if (! $this->is_published || ! $this->published_at || $this->published_at->isFuture()) {
            return false;
        }

        if ($this->audience === 'all') {
            return true;
        }

        return $this->targets()->where('portal_client_id', $client->id)->exists();
    }

    public function isAcknowledgedBy(PortalClient $client): bool
    {
        return $this->acknowledgements()->where('portal_client_id', $client->id)->exists();
    }

    /**
     * Oldest published update this client still has to confirm.
     */
    public static function nextPendingFor(?PortalClient $client): ?self
    {
        if (! $client || ! Schema::hasTable('portal_client_updates')) {
            return null;
        }

        return static::query()
            ->published()
            ->requiresAck()
            ->visibleTo($client)
            ->whereDoesntHave('acknowledgements', function ($q) use ($client) {
                $q->where('portal_client_id', $client->id);
            })
            ->orderBy('published_at')
            ->orderBy('id')
            ->first();
    }
}
