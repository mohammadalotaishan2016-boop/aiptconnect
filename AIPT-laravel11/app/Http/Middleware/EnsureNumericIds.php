<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Lets the request through only when the named ids are whole numbers (digits only).
 *
 * Usage:  ->middleware('numeric.ids:id,country_id')                          route parameters
 *         ->middleware('numeric.ids:target_client_id,source_client_ids')    form fields (single value or array)
 *
 * Route parameter → 404. Form field → back with an error (JSON requests get 422).
 * A field that is not sent is skipped: "required" stays in the controller validation.
 */
class EnsureNumericIds
{
    public function handle(Request $request, Closure $next, string ...$fields)
    {
        foreach ($fields as $field) {
            $fromRoute = $request->route() && $request->route()->hasParameter($field);
            $value = $fromRoute ? $request->route($field) : $request->input($field);

            if ($value === null) {
                continue;
            }

            foreach ((array) $value as $item) {
                if (is_scalar($item) && ctype_digit((string) $item)) {
                    continue;
                }

                Log::warning('Non-numeric id rejected', [
                    'field' => $field, 'value' => $value, 'url' => $request->path(), 'user' => auth()->id(),
                ]);

                if ($fromRoute) {
                    abort(404);
                }

                return $request->expectsJson()
                    ? response()->json(['message' => "The {$field} must be a number."], 422)
                    : back()->withInput()->with('error', "The {$field} must be a number.");
            }
        }

        return $next($request);
    }
}
