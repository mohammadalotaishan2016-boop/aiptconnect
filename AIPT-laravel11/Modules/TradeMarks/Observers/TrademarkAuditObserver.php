<?php

namespace Modules\TradeMarks\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Trademark Audit Observer
 * 
 * Automatically tracks all changes to trademark-related models
 */
class TrademarkAuditObserver
{
    /**
     * Handle the model "created" event.
     */
    public function created(Model $model)
    {
        $this->logActivity($model, 'created', [
            'notes' => class_basename($model) . ' created successfully'
        ]);
    }

    /**
     * Handle the model "updated" event.
     */
    public function updated(Model $model)
    {
        $changedFields = [];
        $oldValues = [];
        $newValues = [];

        foreach ($model->getDirty() as $field => $newValue) {
            $oldValue = $model->getOriginal($field);
            
            // Skip timestamps and sensitive fields
            if (in_array($field, ['updated_at', 'password', 'remember_token'])) {
                continue;
            }

            $changedFields[] = $field;
            $oldValues[$field] = $oldValue;
            $newValues[$field] = $newValue;
        }

        if (count($changedFields) > 0) {
            $this->logActivity($model, 'updated', [
                'changed_fields' => $changedFields,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'notes' => class_basename($model) . ' updated: ' . implode(', ', $changedFields)
            ]);
        }
    }

    /**
     * Handle the model "deleted" event.
     */
    public function deleted(Model $model)
    {
        $event = $model->isForceDeleting() ? 'force_deleted' : 'deleted';
        
        $this->logActivity($model, $event, [
            'notes' => class_basename($model) . ' ' . ($model->isForceDeleting() ? 'permanently deleted' : 'soft deleted')
        ]);
    }

    /**
     * Handle the model "restored" event.
     */
    public function restored(Model $model)
    {
        $this->logActivity($model, 'restored', [
            'notes' => class_basename($model) . ' restored from trash'
        ]);
    }

    /**
     * Log the activity to audit_logs table
     */
    protected function logActivity(Model $model, string $event, array $data = [])
    {
        try {
            AuditLog::create([
                'auditable_type' => get_class($model),
                'auditable_id' => $model->id ?? null,
                'event' => $event,
                'user_id' => Auth::id(),
                'changed_fields' => $data['changed_fields'] ?? null,
                'old_values' => $data['old_values'] ?? null,
                'new_values' => $data['new_values'] ?? null,
                'notes' => $data['notes'] ?? null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'url' => request()->fullUrl(),
                'method' => request()->method(),
                'tags' => ['trademarks', 'module'],
            ]);
        } catch (\Exception $e) {
            // Log error but don't break the application
            \Log::error('Audit logging failed: ' . $e->getMessage());
        }
    }
}






