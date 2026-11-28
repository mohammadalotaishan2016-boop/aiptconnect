<?php

namespace Modules\Patent\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatentTransactionComment extends Model
{
    protected $table = 'pt_transaction_comments';

    protected $fillable = [
        'transaction_id',
        'comment',
        'status',
        'file_path',
        'added_by',
        'created_at'
    ];

    protected $casts = [
        'created_at' => 'datetime'
    ];

    /**
     * Get the transaction that owns the comment.
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PatentTransaction::class, 'transaction_id');
    }

    /**
     * Get the user who added the comment.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'added_by');
    }
}
