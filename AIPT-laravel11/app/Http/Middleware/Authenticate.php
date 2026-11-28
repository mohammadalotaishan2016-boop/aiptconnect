<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        if ($request->expectsJson()) {
            return null;
        }

        // Client portal routes use the client guard. Sending those guests to the
        // staff login stores /client/* as the intended URL and bounces staff sign-in.
        if ($request->is('client', 'client/*')) {
            return route('client.login');
        }

        return route('login');
    }
}
