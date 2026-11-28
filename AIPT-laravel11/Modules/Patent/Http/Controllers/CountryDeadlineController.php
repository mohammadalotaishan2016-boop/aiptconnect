<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\Patent\Services\CountryDeadlineService;

class CountryDeadlineController extends Controller
{
    public function __construct(protected CountryDeadlineService $countryDeadlineService)
    {
        // Permissions are still disabled (known issue P-04).
        $this->middleware('permission:patents-countryDeadline-list', ['only' => ['index', 'data']]);
        $this->middleware('permission:patents-countryDeadline-update', ['only' => ['update']]);
        $this->middleware('permission:patents-countryDeadline-updateDeadline', ['only' => ['updateDeadline']]);
    }

    public function index()
    {
        return view('patent::status.country_deadlines', $this->countryDeadlineService->filterOptions());
    }

    public function data(Request $request)
    {
        $filters = $request->only(['country_id', 'status_id', 'table_type']);

        return response()->json($this->countryDeadlineService->all($filters));
    }

    // Not routed: the page posts to updateDeadline() (route patent.country_deadlines.update).
    public function update(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:pt_country_deadlines,id',
            'deadline_value' => 'required|string|max:255',
        ]);

        $this->countryDeadlineService->update($request->id, $request->deadline_value);
        Log::info(json_encode($request->all()) . '/' . auth()->user()->name . 'update');

        return response()->json(['message' => 'Deadline updated successfully']);
    }

    public function updateDeadline(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:pt_country_deadlines,id',
            'deadline_value' => 'required|string',
        ]);

        $result = $this->countryDeadlineService->updateDeadline($request->id, $request->deadline_value);

        if (! $result['success']) {
            return response()->json([
                'error' => 'Update failed',
                'details' => $result['error'],
            ], 500);
        }

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name . 'update');

        return response()->json(['message' => 'Deadline updated successfully']);
    }
}
