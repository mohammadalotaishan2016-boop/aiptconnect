<?php

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany; // Correct namespace
use Illuminate\Database\Eloquent\Relations\BelongsTo; // Correct namespace
use Illuminate\Database\Eloquent\Relations\MorphMany; // Correct namespace

class Client extends Model
{
    use SoftDeletes, HasFactory;

    protected $table = 'acc_clients';

    protected $fillable = [
        'reference',
        'name',
        'email',
        'phone',
        'billing_address',
        'country_id',
        'client_type',
        'added_by'
    ];

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\Modules\Accounting\Database\factories\ClientFactory::new();
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Country::class);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function statements(): HasMany
    {
        return $this->hasMany(Statement::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * When client is soft-deleted, soft-delete all related records (invoices, statements, attachments).
     */
    protected static function booted(): void
    {
        static::deleting(function (Client $client) {
            if ($client->isForceDeleting()) {
                return;
            }
            $client->invoices()->get()->each->delete();
            $client->statements()->get()->each->delete();
            $client->attachments()->get()->each->delete();
        });
    }
}
