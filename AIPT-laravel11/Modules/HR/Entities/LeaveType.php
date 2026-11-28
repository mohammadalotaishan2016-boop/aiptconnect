<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Leave type definition (Leave Types & Allowance Guide).
 *
 * Plain Model rather than BaseEntity: BaseEntity's global "active" scope would hide
 * inactive (legacy) types, which old leave requests still need for their names.
 */
class LeaveType extends Model
{
    protected $table = 'hr_leave_types';

    public const ANNUAL = 'vacation';

    protected $fillable = [
        'code',
        'name_en',
        'name_ar',
        'category',
        'balance_mode',
        'yearly_cap',
        'max_per_request',
        'max_per_request_unit',
        'day_count',
        'is_paid',
        'requires_attachment',
        'once_per_service',
        'min_service_years',
        'gender',
        'description_en',
        'description_ar',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'yearly_cap' => 'decimal:2',
        'max_per_request' => 'integer',
        'is_paid' => 'boolean',
        'requires_attachment' => 'boolean',
        'once_per_service' => 'boolean',
        'min_service_years' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public const CATEGORIES = [
        'standard' => ['en' => 'Standard & Annual Leaves', 'ar' => 'الإجازات الاعتيادية والدورية'],
        'family' => ['en' => 'Family & Personal Event Leaves', 'ar' => 'إجازات المناسبات العائلية والشخصية'],
        'medical' => ['en' => 'Medical & Health Leaves', 'ar' => 'الإجازات المرضية والصحية'],
        'academic' => ['en' => 'Academic & Military Leaves', 'ar' => 'الإجازات الأكاديمية والعسكرية'],
        'administrative' => ['en' => 'Administrative & Special Leaves', 'ar' => 'الإجازات الإدارية والخاصة'],
    ];

    /** Request-level cache; types are read on every leave screen. */
    private static ?Collection $all = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::$all = null);
        static::deleted(fn () => static::$all = null);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name_en');
    }

    /**
     * All types keyed by code (including inactive ones).
     */
    public static function allByCode(): Collection
    {
        return static::$all ??= static::query()->ordered()->get()->keyBy('code');
    }

    public static function findByCode(?string $code): ?self
    {
        return $code ? static::allByCode()->get($code) : null;
    }

    /**
     * Display name for a stored leave_type value, falling back to a readable form of the code.
     */
    public static function labelFor(?string $code): string
    {
        $type = static::findByCode($code);

        return $type ? $type->display_name : ucfirst(str_replace('_', ' ', (string) $code));
    }

    public function getDisplayNameAttribute(): string
    {
        return "{$this->name_en} | {$this->name_ar}";
    }

    public function getCategoryNameAttribute(): string
    {
        $category = self::CATEGORIES[$this->category] ?? null;

        return $category ? "{$category['en']} | {$category['ar']}" : (string) $this->category;
    }

    public function getAllowanceTextAttribute(): string
    {
        if ($this->balance_mode === 'annual') {
            return '15 / 21 / 30 days a year (accrued monthly)';
        }

        if ($this->balance_mode === 'granted') {
            return 'Day for day';
        }

        $parts = [];
        if ($this->max_per_request) {
            $parts[] = $this->max_per_request . ' ' . ($this->max_per_request_unit === 'months' ? 'month(s)' : 'day(s)') . ' per request';
        }
        if ($this->yearly_cap !== null) {
            $parts[] = rtrim(rtrim((string) $this->yearly_cap, '0'), '.') . ' days a year';
        }

        return $parts ? implode(', ', $parts) : 'Per policy / approval';
    }

    public function tracksAnnualBalance(): bool
    {
        return in_array($this->balance_mode, ['annual', 'annual_deduct'], true);
    }

    public function countsWorkingDays(): bool
    {
        return $this->day_count === 'working';
    }

    /**
     * Validation rule fragment for a leave_type submitted on a request.
     */
    public static function activeCodesRule(): string
    {
        return 'in:' . static::allByCode()->where('is_active', true)->keys()->implode(',');
    }
}
