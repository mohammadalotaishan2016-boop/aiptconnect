<?php

namespace Modules\TaskOps\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTaskOpsAssistantAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        if ($user->can('taskops-assistant-use') || $user->can('taskops-work-item-list')) {
            return $next($request);
        }

        abort(403, 'You do not have access to TaskOps Assistant.');
    }
}
