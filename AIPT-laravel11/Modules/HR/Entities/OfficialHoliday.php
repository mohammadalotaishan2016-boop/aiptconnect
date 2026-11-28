<?php

namespace Modules\HR\Entities;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Official (national / religious) holidays. Paid days off that are not deducted from leave.
 */
class OfficialHoliday extends Model
{
    protected $table = 'hr_official_holidays';

    protected $fillable = [
        'name_en',
        'name_ar',
        'start_date',
        'end_date',
        'notes',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOverlapping($query, Carbon $from, Carbon $to)
    {
        return $query->whereDate('start_date', '<=', $to)->whereDate('end_date', '>=', $from);
    }

    public function getDaysCountAttribute(): int
    {
        return (int) $this->start_date->diffInDays($this->end_date, true) + 1;
    }

    /**
     * Holiday dates (Y-m-d => true) inside the range, for day counting.
     */
    public static function datesBetween(Carbon $from, Carbon $to): array
    {
        $dates = [];

        foreach (static::active()->overlapping($from, $to)->get(['start_date', 'end_date']) as $holiday) {
            $day = $holiday->start_date->copy()->max($from->copy()->startOfDay());
            $last = $holiday->end_date->copy()->min($to->copy()->startOfDay());
            for (; $day->lte($last); $day->addDay()) {
                $dates[$day->toDateString()] = true;
            }
        }

        return $dates;
    }
}
