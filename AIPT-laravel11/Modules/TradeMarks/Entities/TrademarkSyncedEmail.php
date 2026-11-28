<?php

namespace Modules\TradeMarks\Entities;

use App\Models\TradeMarkTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrademarkSyncedEmail extends Model
{
    protected $table = 'trademark_synced_emails';

    protected $fillable = [
        'graph_message_id',
        'internet_message_id',
        'conversation_id',
        'subject',
        'body_preview',
        'body_text',
        'body_html',
        'from_email',
        'from_name',
        'to_emails',
        'cc_emails',
        'received_at',
        'aiptref',
        'filing_no',
        'matched_by',
        'extracted_matches',
        'trademark_id',
        'processing_status',
        'suggested_methode_id',
        'suggested_procedure_id',
        'applied_methode_id',
        'applied_procedure_id',
        'analysis_summary',
        'processing_notes',
        'error_message',
        'auto_applied',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'to_emails' => 'array',
        'cc_emails' => 'array',
        'extracted_matches' => 'array',
        'received_at' => 'datetime',
        'processed_at' => 'datetime',
        'auto_applied' => 'boolean',
        'trademark_id' => 'integer',
    ];

    public function trademark(): BelongsTo
    {
        return $this->belongsTo(TradeMarkTicket::class, 'trademark_id');
    }

    public function processedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function isActionable(): bool
    {
        $hasMatches = collect($this->extracted_matches ?? [])
            ->contains(fn ($m) => !empty($m['trademark_id']));

        return in_array($this->processing_status, ['matched', 'needs_review'], true)
            && ($hasMatches || $this->trademark_id)
            && ($this->suggested_methode_id || $this->suggested_procedure_id);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function resolvedMatches(): array
    {
        return array_values(array_filter(
            (array) ($this->extracted_matches ?? []),
            fn ($m) => !empty($m['trademark_id'])
        ));
    }
}
