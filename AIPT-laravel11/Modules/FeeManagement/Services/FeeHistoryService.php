<?php

namespace Modules\FeeManagement\Services;

use Modules\FeeManagement\Entities\FeeHistory;
use Illuminate\Support\Facades\Request;

class FeeHistoryService
{
    /**
     * Log a fee change action.
     *
     * @param string $modelType
     * @param int $modelId
     * @param string $action
     * @param array|null $oldValues
     * @param array|null $newValues
     * @param string|null $reason
     * @return FeeHistory
     */
    public static function log(
        string $modelType,
        int $modelId,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null
    ): FeeHistory {
        return FeeHistory::create([
            'model_type' => $modelType,
            'model_id' => $modelId,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'reason' => $reason,
            'performed_by' => auth()->id(),
            'performed_at' => now(),
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Log fee creation.
     *
     * @param string $modelType
     * @param int $modelId
     * @param array $values
     * @return FeeHistory
     */
    public static function logCreation(string $modelType, int $modelId, array $values): FeeHistory
    {
        return self::log($modelType, $modelId, 'created', null, $values);
    }

    /**
     * Log fee update.
     *
     * @param string $modelType
     * @param int $modelId
     * @param array $oldValues
     * @param array $newValues
     * @param string|null $reason
     * @return FeeHistory
     */
    public static function logUpdate(
        string $modelType,
        int $modelId,
        array $oldValues,
        array $newValues,
        ?string $reason = null
    ): FeeHistory {
        return self::log($modelType, $modelId, 'updated', $oldValues, $newValues, $reason);
    }

    /**
     * Log fee activation.
     *
     * @param string $modelType
     * @param int $modelId
     * @return FeeHistory
     */
    public static function logActivation(string $modelType, int $modelId): FeeHistory
    {
        return self::log($modelType, $modelId, 'activated', null, ['status' => 'active']);
    }

    /**
     * Log fee deactivation.
     *
     * @param string $modelType
     * @param int $modelId
     * @param string|null $reason
     * @return FeeHistory
     */
    public static function logDeactivation(string $modelType, int $modelId, ?string $reason = null): FeeHistory
    {
        return self::log($modelType, $modelId, 'deactivated', null, ['status' => 'archived'], $reason);
    }

    /**
     * Log fee supersession.
     *
     * @param string $modelType
     * @param int $oldFeeId
     * @param int $newFeeId
     * @param string|null $reason
     * @return FeeHistory
     */
    public static function logSupersession(
        string $modelType,
        int $oldFeeId,
        int $newFeeId,
        ?string $reason = null
    ): FeeHistory {
        return self::log(
            $modelType,
            $oldFeeId,
            'superseded',
            null,
            ['superseded_by' => $newFeeId, 'status' => 'superseded'],
            $reason
        );
    }

    /**
     * Log fee deletion.
     *
     * @param string $modelType
     * @param int $modelId
     * @param string|null $reason
     * @return FeeHistory
     */
    public static function logDeletion(string $modelType, int $modelId, ?string $reason = null): FeeHistory
    {
        return self::log($modelType, $modelId, 'deleted', null, null, $reason);
    }

    /**
     * Log fee approval.
     *
     * @param string $modelType
     * @param int $modelId
     * @return FeeHistory
     */
    public static function logApproval(string $modelType, int $modelId): FeeHistory
    {
        return self::log($modelType, $modelId, 'approved', null, [
            'approved_by' => auth()->id(),
            'approved_at' => now()->toDateTimeString(),
        ]);
    }

    /**
     * Get history for a specific fee.
     *
     * @param string $modelType
     * @param int $modelId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getHistory(string $modelType, int $modelId)
    {
        return FeeHistory::where('model_type', $modelType)
            ->where('model_id', $modelId)
            ->with('performer')
            ->orderByDesc('performed_at')
            ->get();
    }

    /**
     * Get recent history across all fees.
     *
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getRecentHistory(int $limit = 50)
    {
        return FeeHistory::with('performer')
            ->orderByDesc('performed_at')
            ->limit($limit)
            ->get();
    }
}

