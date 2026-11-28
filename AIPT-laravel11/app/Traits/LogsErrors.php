<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

trait LogsErrors
{
    /**
     * Writes the error to the log with a reference and returns the reference.
     * $extra = the data that changes from place to place (case_id, trace, …).
     */
    protected function logError(\Throwable $e, string $message, array $extra = []): string
    {
        $ref = strtoupper(Str::random(8));

        Log::error($message, array_merge([
            'ref'   => $ref,
            'error' => $e->getMessage(),
            'file'  => $e->getFile() . ':' . $e->getLine(),
        ], $extra));

        return $ref;
    }
}
