<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Http\Middleware\SetPatentLocale;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        if (! in_array($locale, SetPatentLocale::ALLOWED, true)) {
            abort(404);
        }

        $request->session()->put(SetPatentLocale::SESSION_KEY, $locale);

        $previous = url()->previous();
        if ($previous && $previous !== $request->fullUrl()) {
            return redirect()->to($previous);
        }

        return redirect()->route('patent.patents');
    }
}
