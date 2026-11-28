<?php

namespace Modules\Tasks\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    protected $table = 'tasks_notification_prefs';

    protected $fillable = ['user_id', 'event_type', 'database_enabled', 'beams_enabled', 'email_enabled'];

    protected $casts = [
        'database_enabled' => 'boolean',
        'beams_enabled' => 'boolean',
        'email_enabled' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
