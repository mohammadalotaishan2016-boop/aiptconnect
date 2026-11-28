<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Modules\ClientPortal\Support\WorldLanguages;

class LanguageController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'language' => ['required', 'string', Rule::in(array_keys(WorldLanguages::all()))],
        ]);

        $request->session()->put('client_locale', $data['language']);

        $client = Auth::guard('client')->user();
        if ($client) {
            $client->language = $data['language'];
            $client->save();
        }

        return redirect()->back();
    }
}
