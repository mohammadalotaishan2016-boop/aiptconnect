<?php 

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
  use Illuminate\Database\Eloquent\Relations\HasMany; // Correct namespace
use Illuminate\Database\Eloquent\Relations\BelongsTo; // Correct namespace
use Illuminate\Database\Eloquent\Relations\MorphMany; // Correct namespace
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Statement extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'acc_statements';

    protected $fillable = [
        'client_id',
        'country_id',
        'added_by',
        'period_start',
        'period_end',
        'opening_balance_usd',
        'opening_balance_sar'
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'opening_balance_usd' => 'decimal:2',
        'opening_balance_sar' => 'decimal:2'
    ];

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\Modules\Accounting\Database\factories\StatementFactory::new();
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function lines()
    {
        return $this->hasMany(StatementLine::class, 'statement_id');
    }

    public function statementLines(): HasMany
    {
        return $this->hasMany(StatementLine::class, 'statement_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function addedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }

    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

     public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    /**
     * When statement is soft-deleted, soft-delete all related statement lines and attachments.
     */
    protected static function booted(): void
    {
        static::deleting(function (Statement $statement) {
            if ($statement->isForceDeleting()) {
                return;
            }
            $statement->statementLines()->get()->each->delete();
            $statement->attachments()->get()->each->delete();
        });
    }



}
