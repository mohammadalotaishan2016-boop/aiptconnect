<?php

namespace Modules\FeeManagement\Observers;

use Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Modules\FeeManagement\Entities\FeeHistory;

class FeeObserver
{
    public function created($model)
    {        
       
        $this->storeHistory($model, 'created', null, $model->toArray());

    }

    public function updated($model)
    {
        $changes = $model->getChanges();
        $old = [];
        foreach ($changes as $key => $value) {
            $old[$key] = $model->getOriginal($key);
        }

        $this->storeHistory($model, 'updated', $old, $changes);
    }

    public function deleted($model)
    {
        $this->storeHistory($model, 'deleted', $model->toArray(), null);
    }

    public function restored($model)
    {
        $this->storeHistory($model, 'restored', null, $model->toArray());
    }

    public function forceDeleted($model)
    {
        $this->storeHistory($model, 'force_deleted', $model->toArray(), null);
    }

    /**
     * Store a history record
     *
     * @param $model
     * @param string $action
     * @param array|null $oldValues
     * @param array|null $newValues
     * @return void
     */
 public function storeHistory($model, string $action, $oldValues = null, $newValues = null)
{
    try {
        // ✅ امنع تسجيل history على نفسه
        if ($model instanceof \Modules\FeeManagement\Entities\FeeHistory) {
            return;
        }

        FeeHistory::create([
            'model_type'   => get_class($model),
            'model_id'     => $model->getKey() ?? null,
            'action'       => $action,
            'old_values'   => $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
            'new_values'   => $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            'performed_by' => Auth::id() ?? 0,
            'performed_at' => now(),
            'ip_address'   => Request::ip(),
            'user_agent'   => Request::userAgent(),
        ]);

    } catch (\Throwable $e) {
        // ❌ احذف dd() عشان ما توقفش النظام
        Log::error('FeeObserver::storeHistory error: ' . $e->getMessage());
    }
}

}
