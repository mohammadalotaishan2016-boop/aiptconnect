<?php

namespace Modules\Accounting\Enums;

class InvoiceStatus
{
    public const DRAFT = 'draft';
    public const ISSUED = 'issued';
    public const PAID = 'paid';
    public const CANCELLED = 'cancelled';
    public const PAID_PARTIAL = 'paid_partial';
    public const NON_PAID = 'non_paid';

    public static function values(): array
    {
        return [
            self::DRAFT,
            self::ISSUED,
            self::PAID,
            self::CANCELLED,
            self::PAID_PARTIAL,
            self::NON_PAID,
        ];
    }

    public static function labels(): array
    {
        return [
            self::DRAFT => 'Draft',
            self::ISSUED => 'Issued',
            self::PAID => 'Paid',
            self::CANCELLED => 'Cancelled',
            self::PAID_PARTIAL => 'Paid Partial',
            self::NON_PAID => 'Non-Paid',
        ];
    }

    public static function label(string $value): string
    {
        $labels = self::labels();
        return $labels[$value] ?? $value;
    }

    public static function isValid(string $value): bool
    {
        return in_array($value, self::values());
    }
}