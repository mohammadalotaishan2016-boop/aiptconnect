<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

/**
 * Rejects any uploaded file whose client-side name ends in a server- or browser-executable
 * extension ("run.sh", "page.html"), or carries a PHP extension anywhere ("x.php.jpg").
 *
 * Several controllers keep the client's original name or extension and store the
 * file under public/, so this is checked for every request before any controller runs.
 */
class RejectExecutableUploads
{
    private const PHP = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phps', 'phar', 'pgif'];

    private const BLOCKED_LAST = [
        'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'asp', 'aspx', 'jsp', 'jspx', 'cfm',
        'html', 'htm', 'xhtml', 'shtml', 'js', 'mjs',
        'exe', 'bat', 'cmd', 'msi', 'dll', 'scr', 'vbs', 'ps1',
    ];

    public function handle(Request $request, Closure $next)
    {
        foreach (Arr::dot($request->allFiles()) as $key => $file) {
            if (! $file instanceof UploadedFile || ! $this->isBlocked($file->getClientOriginalName())) {
                continue;
            }

            // files.1 -> files, so a list of uploads highlights the field the form uses
            $field = preg_replace('/\.\d+$/', '', (string) $key);
            $message = 'This file type is not allowed.';

            Log::warning('Executable upload rejected', [
                'field' => $field, 'name' => $file->getClientOriginalName(),
                'url' => $request->path(), 'user' => auth()->id(), 'ip' => $request->ip(),
            ]);

            return $request->expectsJson()
                ? response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422)
                : back()->withInput()->withErrors([$field => $message]);
        }

        return $next($request);
    }

    private function isBlocked(string $name): bool
    {
        $name = strtolower(rtrim(trim($name), '. '));

        if (in_array($name, ['.htaccess', '.htpasswd', '.user.ini'], true) || str_ends_with($name, '.user.ini')) {
            return true;
        }

        $parts = explode('.', $name);
        array_shift($parts);
        if ($parts === []) {
            return false;
        }

        // Apache handler mappings can run "x.php.jpg" as PHP, so PHP extensions count anywhere in the name.
        return array_intersect($parts, self::PHP) !== []
            || in_array(end($parts), self::BLOCKED_LAST, true);
    }
}
