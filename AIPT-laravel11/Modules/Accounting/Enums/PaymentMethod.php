<?php

namespace Modules\Accounting\Enums;

class PaymentMethod
{
    public const BANK_TRANSFER = 'bank_transfer';
    public const CREDIT_CARD = 'credit_card';
    public const CASH = 'cash';
    public const OTHER = 'other';

    public static function values(): array
    {
        return [
            self::BANK_TRANSFER,
            self::CREDIT_CARD,
            self::CASH,
            self::OTHER,
        ];
    }

    public static function labels(): array
    {
        return [
            self::BANK_TRANSFER => 'Bank Transfer',
            self::CREDIT_CARD => 'Credit Card',
            self::CASH => 'Cash',
            self::OTHER => 'Other',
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