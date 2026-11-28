<?php

namespace Modules\ClientPortal\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureClientPoaProfile
{
    public function handle(Request $request, Closure $next)
    {
        $client = Auth::guard('client')->user();

        if (! $client || $client->hasPoaProfile() || $this->isAllowed($request)) {
            return $next($request);
        }

        $message = __('clientportal::portal.profile_required');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => $message], 422);
        }

        return redirect()
            ->route('client.profile')
            ->with('error', $message);
    }

    protected function isAllowed(Request $request): bool
    {
        return $request->routeIs(
            'client.profile',
            'client.profile.update',
            'client.profile.logo.update',
            'client.profile.password.change',
            'client.logout',
            'client.updates.index',
            'client.updates.show',
            'client.updates.acknowledge'
        );
    }
}
