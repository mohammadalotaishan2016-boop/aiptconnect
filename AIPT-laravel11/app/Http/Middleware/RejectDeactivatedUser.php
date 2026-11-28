<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RejectDeactivatedUser
{
    /**
     * A user with status 0 must not keep a session past the login screen.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || (int) $user->status !== 0) {
            return $next($request);
        }

        DB::table('users')->where('id', $user->getAuthIdentifier())->update(['login_status' => 0]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = 'your Account was DEACTIVATEED  kindly refer back to adminstrator';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route('login')->withErrors(['msg' => $message]);
    }
}
