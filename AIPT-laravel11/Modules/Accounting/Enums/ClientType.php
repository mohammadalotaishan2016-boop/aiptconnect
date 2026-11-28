<?php

namespace Modules\Accounting\Enums;

class ClientType
{
    public const CORPORATE = 'corporate';
    public const INDIVIDUAL = 'individual';
    public const OTHER = 'other';

    public static function values(): array
    {
        return [self::CORPORATE, self::INDIVIDUAL, self::OTHER];
    }

    public static function labels(): array
    {
        return [
            self::CORPORATE => 'Corporate',
            self::INDIVIDUAL => 'Individual',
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
