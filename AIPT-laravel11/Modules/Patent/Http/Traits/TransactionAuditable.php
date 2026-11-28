<?php

namespace Modules\Patent\Http\Traits;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait TransactionAuditable
{
    /**
     * Boot the trait for the model.
     */
    public static function bootTransactionAuditable()
    {
        // عند إنشاء سجل جديد
        static::created(function ($model) {
            $model->logAudit('create');
        });

        // عند تعديل أي سجل
        static::updating(function ($model) {
            $model->logAudit('update');
        });

        // عند حذف السجل
        static::deleted(function ($model) {
            $model->logAudit('delete');
        });
    }

    /**
     * تسجيل التغييرات في جدول pt_transaction_audits
     */
    protected function logAudit(string $action)
    {
        try {
            $userId = Auth::id();

            // حدد القيم القديمة والجديدة حسب نوع العملية
            $oldValues = $action === 'update' ? $this->getOriginal() : null;
            $newValues = in_array($action, ['create', 'update']) ? $this->getAttributes() : null;

            // سجل في الجدول
            DB::table('pt_transaction_audits')->insert([
                'transaction_id' => $this->id,
                'changed_by' => $userId,
                'action' => $action,
                'old_values' => $oldValues ? json_encode($oldValues) : null,
                'new_values' => $newValues ? json_encode($newValues) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to log transaction audit', [
                'transaction_id' => $this->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
