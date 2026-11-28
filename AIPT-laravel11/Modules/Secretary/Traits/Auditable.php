<?php

namespace Modules\Secretary\Traits;

use Modules\Secretary\Entities\SecretaryTicketActivity;

trait Auditable
{
    protected static function bootAuditable()
    {
        static::created(function ($model) {
            $model->logActivity('created', 'Record created');
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            unset($changes['updated_at']);
            
            if (!empty($changes)) {
                $model->logActivity('updated', 'Record updated', $model->getOriginal(), $changes);
            }
        });

        static::deleted(function ($model) {
            $model->logActivity('deleted', 'Record deleted');
        });
    }

    public function logActivity($action, $description, $oldValues = null, $newValues = null)
    {
        if (method_exists($this, 'activities')) {
            $this->activities()->create([
                'action' => $action,
                'description' => $description,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'performed_by' => auth()->id() ?? 1 // Default to user ID 1 if no auth
            ]);
        }
    }
}
