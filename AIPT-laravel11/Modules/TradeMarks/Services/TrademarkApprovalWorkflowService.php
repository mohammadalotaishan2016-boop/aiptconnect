<?php

namespace Modules\TradeMarks\Services;

use App\Models\TradeMarkTicket;
use App\Models\TrademarkChangeLog;
use App\Models\TrademarkTicketHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use App\Support\IdentityMasker;

class TrademarkApprovalWorkflowService
{
    private const PENDING_FIELDS = [
        'filing_no',
        'filing_date',
        'renewal_date',
        'procedure_id',
        'methode_id',
    ];

    public function searchPendingClients(string $query, int $limit, bool $canSeeNames): array
    {
        $clients = DB::table('clients')
            ->select('id', 'client_name', 'code')
            ->whereNull('deleted_at');

        if ($canSeeNames) {
            $clients->where(function ($builder) use ($query) {
                $builder->where('client_name', 'like', '%' . $query . '%')
                    ->orWhere('code', 'like', '%' . $query . '%');
            });
        } else {
            $clients->where('code', 'like', '%' . $query . '%');
        }

        return $clients->orderBy('code', 'asc')
            ->limit($limit)
            ->get()
            ->map(fn ($client) => [
                'id' => $client->id,
                'text' => IdentityMasker::client($client->client_name, $client->code, $client->id),
            ])
            ->values()
            ->all();
    }

    public function updatePendingField(int $trademarkId, string $field, mixed $value): array
    {
        if (!in_array($field, self::PENDING_FIELDS, true)) {
            throw new InvalidArgumentException('Unsupported pending trademark field.');
        }

        $ticket = DB::table('trade_mark_tickets')
            ->select('id', 'approval_status')
            ->where('id', $trademarkId)
            ->whereNull('deleted_at')
            ->first();

        if (!$ticket) {
            return ['success' => false, 'message' => 'Trademark not found', 'status' => 404];
        }
        if (($ticket->approval_status ?? null) !== 'pending') {
            return ['success' => false, 'message' => 'Trademark is not pending', 'status' => 422];
        }

        [$update, $display, $meta] = $this->pendingFieldUpdate($field, $value);
        $update['updated_at'] = now();
        DB::table('trade_mark_tickets')->where('id', $trademarkId)->update($update);
        $this->clearPendingCache();

        return [
            'success' => true,
            'field' => $field,
            'display' => $display,
            'meta' => $meta,
            'status' => 200,
        ];
    }

    /**
     * @return array{0: array<string, mixed>, 1: string, 2: array<string, mixed>}
     */
    public function pendingFieldUpdate(string $field, mixed $value): array
    {
        if (in_array($field, ['filing_date', 'renewal_date'], true)) {
            $parsed = null;
            if ($value !== null && $value !== '') {
                try {
                    $parsed = Carbon::parse($value)->toDateString();
                } catch (\Exception) {
                    throw new InvalidArgumentException('Invalid date');
                }
            }

            return [
                [$field => $parsed],
                $parsed ? Carbon::parse($parsed)->format('M d, Y') : '',
                ['value' => $parsed],
            ];
        }

        if ($field === 'filing_no') {
            $filingNumber = $value !== null ? trim((string) $value) : null;
            if ($filingNumber !== null && mb_strlen($filingNumber) > 255) {
                throw new InvalidArgumentException('Filing no too long');
            }
            $filingNumber = $filingNumber === '' ? null : $filingNumber;

            return [[$field => $filingNumber], $filingNumber ?? '', ['value' => $filingNumber]];
        }

        if ($field === 'procedure_id') {
            $procedureId = $value !== null && $value !== '' ? (int) $value : null;
            if ($procedureId !== null && !DB::table('procedures')->where('id', $procedureId)->whereNull('deleted_at')->exists()) {
                throw new InvalidArgumentException('Invalid procedure');
            }

            $name = $procedureId
                ? DB::table('procedures')->where('id', $procedureId)->value('procedure_name')
                : '';

            return [
                ['procedure_id' => $procedureId],
                $name ?? '',
                ['value' => $procedureId],
            ];
        }

        $methodeId = $value !== null && $value !== '' ? (int) $value : null;
        if ($methodeId !== null && !DB::table('methodes')->where('id', $methodeId)->whereNull('deleted_at')->exists()) {
            throw new InvalidArgumentException('Invalid status');
        }

        $methode = $methodeId
            ? DB::table('methodes')->where('id', $methodeId)->first(['_methode_name', 'color'])
            : null;

        return [
            ['methode_id' => $methodeId],
            $methode->_methode_name ?? '',
            [
                'value' => $methodeId,
                'color' => $methode->color ?? '#6c757d',
            ],
        ];
    }

    public function approve(int $trademarkId, int $userId, string $userName): array
    {
        if (!Schema::hasColumn('trade_mark_tickets', 'approval_status')) {
            return ['status' => 'uninitialized'];
        }

        $trademark = DB::table('trade_mark_tickets')->where('id', $trademarkId)->first();
        if (!$trademark) {
            return ['status' => 'not_found'];
        }
        if ($trademark->approval_status !== 'pending') {
            return ['status' => 'not_pending'];
        }

        DB::table('trade_mark_tickets')
            ->where('id', $trademarkId)
            ->update([
                'approval_status' => 'approved',
                'approved_by' => $userId,
                'approved_at' => now(),
                'updated_at' => now(),
            ]);

        Log::info('Trademark approved', [
            'trademark_id' => $trademarkId,
            'trademark_name' => $trademark->trademark_name ?? 'N/A',
            'approved_by' => $userName,
            'approved_at' => now(),
        ]);

        TrademarkTicketHistory::create([
            'type' => 'approval',
            'comment' => 'Trademark approved by ' . $userName,
            'status' => 'approved',
            'related_TKT' => $trademarkId,
            'added_by' => $userId,
            'created_at' => now(),
        ]);

        if (class_exists(TrademarkChangeLog::class)) {
            TrademarkChangeLog::create([
                'trademark_id' => $trademarkId,
                'changed_by' => $userId,
                'action' => 'approved',
                'field_name' => 'approval_status',
                'old_value' => 'pending',
                'new_value' => 'approved',
                'notes' => 'Trademark approved by ' . $userName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->clearApprovalCaches($trademark->added_by);

        return [
            'status' => 'approved',
            'trademark_name' => $trademark->trademark_name ?? 'ID: ' . $trademarkId,
        ];
    }

    public function reject(int $trademarkId, int $userId, string $userName): array
    {
        if (!Schema::hasColumn('trade_mark_tickets', 'approval_status')) {
            return ['status' => 'uninitialized'];
        }

        $trademark = TradeMarkTicket::find($trademarkId);
        if (!$trademark) {
            return ['status' => 'not_found'];
        }
        if ($trademark->approval_status !== 'pending') {
            return ['status' => 'not_pending'];
        }

        $trademarkName = $trademark->trademark_name ?? 'N/A';
        $addedBy = $trademark->added_by;

        $trademark->update([
            'approval_status' => 'rejected',
            'approved_by' => $userId,
            'approved_at' => now(),
        ]);

        Log::info('Trademark rejected and soft deleted', [
            'trademark_id' => $trademarkId,
            'trademark_name' => $trademarkName,
            'rejected_by' => $userName,
            'rejected_at' => now(),
        ]);

        TrademarkTicketHistory::create([
            'type' => 'rejection',
            'comment' => 'Trademark rejected and soft deleted by ' . $userName,
            'status' => 'rejected',
            'related_TKT' => $trademarkId,
            'added_by' => $userId,
            'created_at' => now(),
        ]);

        if (class_exists(TrademarkChangeLog::class)) {
            try {
                TrademarkChangeLog::create([
                    'trademark_id' => $trademarkId,
                    'changed_by' => $userId,
                    'action' => 'rejected',
                    'field_name' => 'approval_status',
                    'old_value' => 'pending',
                    'new_value' => 'rejected (soft deleted)',
                    'notes' => 'Trademark rejected and soft deleted by ' . $userName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Exception $exception) {
                Log::warning('Could not create change log for rejection: ' . $exception->getMessage());
            }
        }

        $trademark->delete();
        $this->clearApprovalCaches($addedBy, true);

        return ['status' => 'rejected', 'trademark_name' => $trademarkName];
    }

    public function clearPendingCache(): void
    {
        for ($page = 1; $page <= 10; $page++) {
            Cache::forget('trademarkstkts_pending_page_' . $page);
        }
    }

    private function clearApprovalCaches($addedBy, bool $includeTrashed = false): void
    {
        for ($page = 1; $page <= 10; $page++) {
            Cache::forget('trademarkstkts_pending_page_' . $page);
            Cache::forget('trademarkstkts_index_page_' . $page);
            Cache::forget('trademarkstkts_index_user_' . $addedBy . '_page_' . $page);
            if ($includeTrashed) {
                Cache::forget('trademarkstkts_trashed_page_' . $page);
            }
        }
    }
}
