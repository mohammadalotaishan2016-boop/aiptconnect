<?php

namespace App\Http\Middleware;

use App\Models\SystemUpdate;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class SharePendingSystemUpdate
{
    public function handle(Request $request, Closure $next)
    {
        $pending = null;

        if (auth()->check()
            && !$request->ajax()
            && !$request->expectsJson()
            && !$this->shouldSkip($request)
        ) {
            try {
                $pending = SystemUpdate::nextPendingAcknowledgementFor(auth()->user());
            } catch (\Throwable $e) {
                $pending = null;
            }
        }

        View::share('pendingSystemUpdate', $pending);

        return $next($request);
    }

    private function shouldSkip(Request $request): bool
    {
        if ($request->routeIs([
            'system-updates.acknowledge',
            'custom.logout',
            'logout',
            'login',
            'custom.login',
        ])) {
            return true;
        }

        $path = trim($request->path(), '/');

        return in_array($path, ['login', 'login-action', 'custom-logout'], true);
    }
}
