<?php

namespace Modules\Accounting\Entities;

use App\Models\Country;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Accounting\Enums\ClientType;

class OfficialFee extends Model
{
    protected $table = 'acc_official_fees';

    protected $fillable = [
        'acc_services_id',
        'country_id',
        'client_type',
        'fee',
        'currency',
        'effective_from',
        'effective_to',
        'is_default',
        'notes',
        'added_by',
    ];

    protected $casts = [
        'fee' => 'decimal:2',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_default' => 'boolean',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'acc_services_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function getClientTypeLabelAttribute(): string
    {
        return ClientType::label($this->client_type);
    }

    public function scopeEffectiveOn($query, $date = null)
    {
        $date = $date ? \Carbon\Carbon::parse($date) : now();
        $query->where(function ($q) use ($date) {
            $q->whereNull('effective_from')->orWhere('effective_from', '<=', $date);
        });
        $query->where(function ($q) use ($date) {
            $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date);
        });
        return $query;
    }
}
