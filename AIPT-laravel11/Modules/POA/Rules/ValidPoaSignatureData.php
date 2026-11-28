<?php

namespace Modules\POA\Rules;

use Illuminate\Contracts\Validation\Rule;

class ValidPoaSignatureData implements Rule
{
    protected const MAX_BYTES = 512000;

    public function passes($attribute, $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        if (! preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=\s]+)$/u', $value, $matches)) {
            return false;
        }

        $payload = preg_replace('/\s+/', '', $matches[1]);
        $binary = base64_decode($payload, true);

        if ($binary === false || strlen($binary) > self::MAX_BYTES) {
            return false;
        }

        return str_starts_with($binary, "\x89PNG\r\n\x1a\n");
    }

    public function message(): string
    {
        return 'The signature must be a valid PNG image (max 500 KB).';
    }
}
