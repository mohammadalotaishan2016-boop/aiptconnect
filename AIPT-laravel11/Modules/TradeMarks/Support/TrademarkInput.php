<?php

namespace Modules\TradeMarks\Support;

/**
 * Request-style accessors over a plain input array, so services can take
 * `$request->all()` instead of depending on the HTTP Request object.
 * Semantics mirror Illuminate\Http\Request::input()/filled()/has().
 */
final class TrademarkInput
{
    public static function get(array $input, string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $input) ? $input[$key] : $default;
    }

    public static function has(array $input, string $key): bool
    {
        return array_key_exists($key, $input);
    }

    public static function filled(array $input, string $key): bool
    {
        $value = $input[$key] ?? null;

        return is_bool($value) || is_array($value) || trim((string) $value) !== '';
    }
}
