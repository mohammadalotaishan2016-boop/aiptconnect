<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POACountryRoute;
use Modules\POA\Entities\POAType;

class POACountryRouteController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:poa-template-list|poa-template-view|poa-admin-manage', ['only' => ['index']]);
        $this->middleware('permission:poa-template-edit|poa-admin-manage', ['only' => ['update']]);
    }

    public function index()
    {
        $routes = POACountryRoute::query()->pluck('type_id', 'country_id');

        return view('poa::admin.country-routes.index', [
            'countries' => DB::table('countries')->whereNull('deleted_at')->orderBy('country_name')->get(['id', 'country_name']),
            'types' => POAType::active()->get(),
            'routes' => $routes,
        ]);
    }

    public function update(Request $request)
    {
        $types = POAType::query()->pluck('id')->all();
        $data = $request->validate([
            'routes' => 'nullable|array',
            'routes.*' => 'nullable|integer',
        ]);

        foreach ($data['routes'] ?? [] as $countryId => $typeId) {
            $countryId = (int) $countryId;
            if (! $typeId) {
                POACountryRoute::where('country_id', $countryId)->delete();
                continue;
            }
            if (! in_array((int) $typeId, $types, true)) {
                continue;
            }
            POACountryRoute::updateOrCreate(
                ['country_id' => $countryId],
                ['type_id' => (int) $typeId]
            );
        }

        return redirect()
            ->route('poa.admin.country-routes.index')
            ->with('success', 'Country POA types saved.');
    }
}
