<?php

namespace Modules\TradeMarks\Observers;

use App\Models\AuditLog;
use App\Models\TrademarkChangeLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class TrademarkChangeLogObserver
{
    public function updating(TrademarkChangeLog $log): void
    {
        if (
            !$log->isDirty('effective_at')
            || empty($log->new_methode_id)
            || (string) $log->old_methode_id === (string) $log->new_methode_id
        ) {
            return;
        }

        $oldDate = $log->getOriginal('effective_at');
        $newDate = $log->effective_at;

        try {
            AuditLog::create([
                'auditable_type' => get_class($log),
                'auditable_id' => $log->id,
                'event' => 'status_date_updated',
                'user_id' => Auth::id(),
                'changed_fields' => ['effective_at'],
                'old_values' => [
                    'effective_at' => $oldDate ? Carbon::parse($oldDate)->toDateTimeString() : null,
                ],
                'new_values' => [
                    'effective_at' => $newDate ? $newDate->toDateTimeString() : null,
                ],
                'notes' => 'Trademark status action date updated',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'url' => request()->fullUrl(),
                'method' => request()->method(),
                'tags' => ['trademarks', 'status-date'],
            ]);
        } catch (\Throwable $exception) {
            Log::error('Failed to audit trademark status date update', [
                'change_log_id' => $log->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
