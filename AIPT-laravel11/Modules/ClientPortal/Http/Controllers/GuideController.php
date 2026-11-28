<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\ClientPortal\Support\Guide;

class GuideController extends Controller
{
    public function show()
    {
        return view('clientportal::guide.index', [
            'sections' => Guide::sections(),
            'client' => Auth::guard('client')->user(),
        ]);
    }
}
