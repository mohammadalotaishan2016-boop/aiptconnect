<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class SystemUpdate extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'summary',
        'body',
        'module_label',
        'requires_acknowledgement',
        'is_published',
        'published_at',
        'created_by',
    ];

    protected $casts = [
        'module_label' => 'array',
        'requires_acknowledgement' => 'boolean',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    /**
     * Normalized list of module labels for display.
     */
    public function moduleLabels(): array
    {
        $labels = $this->module_label;

        if (is_string($labels) && $labels !== '') {
            $decoded = json_decode($labels, true);
            $labels = is_array($decoded) ? $decoded : [$labels];
        }

        if (!is_array($labels)) {
            return [];
        }

        return array_values(array_filter(array_map(function ($label) {
            return trim((string) $label);
        }, $labels), function ($label) {
            return $label !== '';
        }));
    }

    /**
     * Options for the Module label multi-select.
     */
    public static function availableModuleOptions(): array
    {
        $options = ['System-wide'];

        $moduleDirs = glob(base_path('Modules/*'), GLOB_ONLYDIR) ?: [];
        foreach ($moduleDirs as $dir) {
            $options[] = basename($dir);
        }

        $options = array_values(array_unique($options));
        sort($options);

        // Keep System-wide first
        usort($options, function ($a, $b) {
            if ($a === 'System-wide') {
                return -1;
            }
            if ($b === 'System-wide') {
                return 1;
            }

            return strcasecmp($a, $b);
        });

        return $options;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function acknowledgements(): HasMany
    {
        return $this->hasMany(SystemUpdateAcknowledgement::class);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeRequiresAck($query)
    {
        return $query->where('requires_acknowledgement', true);
    }

    /**
     * Oldest unpublished-ack update the user must confirm (if any).
     */
    public static function nextPendingAcknowledgementFor(?User $user): ?self
    {
        if (!$user || !Schema::hasTable('system_updates')) {
            return null;
        }

        return static::query()
            ->published()
            ->requiresAck()
            ->whereDoesntHave('acknowledgements', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->orderBy('published_at')
            ->orderBy('id')
            ->first();
    }

    public function isAcknowledgedBy(User $user): bool
    {
        return $this->acknowledgements()->where('user_id', $user->id)->exists();
    }
}
