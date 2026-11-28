<?php

namespace Modules\Patent\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetPatentLocale
{
    public const SESSION_KEY = 'patent_locale';

    public const DEFAULT_LOCALE = 'ar';

    public const ALLOWED = ['ar', 'en'];

    /**
     * Apply the user's Patent UI locale (Arabic or English).
     */
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get(self::SESSION_KEY, self::DEFAULT_LOCALE);

        if (! in_array($locale, self::ALLOWED, true)) {
            $locale = self::DEFAULT_LOCALE;
            $request->session()->put(self::SESSION_KEY, $locale);
        }

        App::setLocale($locale);

        return $next($request);
    }
}
