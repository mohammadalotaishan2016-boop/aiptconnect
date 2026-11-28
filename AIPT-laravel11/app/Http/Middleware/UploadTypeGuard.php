<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

/**
 * Base of the upload middlewares: the named file fields must be one of TYPES, checked by the file name AND by the
 * real type read from the content (an image named shell.php, a PHP file renamed logo.png are rejected). SVG, HTML,
 * PHP, JS… are in no list: a browser or the server would run them.
 *
 * Only the fields given to the middleware are checked: a new upload field needs its name on the route.
 */
abstract class UploadTypeGuard
{
    /** Allowed extensions, set by each middleware. */
    protected const TYPES = [];

    /** How the error names the expected kind of file ("an image", "a document"). */
    protected const LABEL = '';

    public function handle(Request $request, Closure $next, string ...$fields)
    {
        foreach ($fields as $field) {
            foreach (Arr::wrap($request->file($field)) as $file) {
                $real = strtolower((string) $file->guessExtension());          // from the content
                $named = strtolower($file->getClientOriginalExtension());      // from the name

                // the name must be an allowed type and match the content (a small CSV is read as "txt")
                if (in_array($named, static::TYPES, true) && $this->sameType($named, $real)) {
                    continue;
                }

                Log::warning('Upload rejected', [
                    'field' => $field, 'name' => $file->getClientOriginalName(), 'real_type' => $real,
                    'url' => $request->path(), 'user' => auth()->id(),
                ]);
                $message = "The {$field} must be " . static::LABEL . ' (' . implode(', ', static::TYPES) . ').';

                return $request->expectsJson()
                    ? response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422)
                    : back()->withInput()->withErrors([$field => $message]);
            }
        }

        return $next($request);
    }

    private function sameType(string $named, string $real): bool
    {
        $aliases = [['jpg', 'jpeg'], ['csv', 'txt']];   // names that mean the same type

        if ($named === $real) {
            return true;
        }
        foreach ($aliases as $group) {
            if (in_array($named, $group, true) && in_array($real, $group, true)) {
                return true;
            }
        }

        return false;
    }
}
