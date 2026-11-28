<?php

namespace Modules\TradeMarks\Services;

use App\Models\TrademarkChangeLog;

class TrademarkAuditLogService
{
    public function getFormattedLogs(int $ticketId): array
    {
        $changeLogs = TrademarkChangeLog::where('trademark_id', $ticketId)
            ->with(['changedBy', 'oldMethode', 'newMethode', 'oldProcedure', 'newProcedure'])
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->formatChangeLogs($changeLogs);
    }

    public function formatChangeLogs(iterable $changeLogs): array
    {
        $groupedLogs = [];
        foreach ($changeLogs as $log) {
            $timestamp = $log->created_at->format('Y-m-d H:i:s');

            if (!isset($groupedLogs[$timestamp])) {
                $groupedLogs[$timestamp] = [
                    'id' => $log->id,
                    'action' => $log->action,
                    'formatted_date' => $log->created_at->format('M d, Y \a\t g:i A'),
                    'user_name' => $log->changedBy ? $log->changedBy->name : 'System',
                    'user_email' => $log->changedBy ? $log->changedBy->email : '',
                    'ip_address' => $log->ip_address,
                    'notes' => $log->notes,
                    'badge_class' => $this->badgeClass($log->action),
                    'changes' => [],
                    'changed_fields' => $log->changed_fields ?? [],
                ];
            }

            if ($log->field_name) {
                $groupedLogs[$timestamp]['changes'][] = [
                    'field' => $log->getFieldLabel(),
                    'field_name' => $log->field_name,
                    'old_value' => $log->old_value ?? 'N/A',
                    'new_value' => $log->new_value ?? 'N/A',
                ];
            }
        }

        return array_values($groupedLogs);
    }

    public function badgeClass(?string $action): string
    {
        return [
            'created' => 'badge-success',
            'updated' => 'badge-primary',
            'deleted' => 'badge-danger',
            'restored' => 'badge-info',
        ][$action] ?? 'badge-secondary';
    }
}
