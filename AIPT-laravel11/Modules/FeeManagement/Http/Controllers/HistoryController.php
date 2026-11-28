<?php

namespace Modules\FeeManagement\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\FeeManagement\Entities\FeeHistory;

class HistoryController extends Controller
{
    /**
     * Restrict actions based on Fee Management permissions.
     */
    public function __construct()
    {
        $this->middleware('permission:feemanagement-dashboard-view', ['only' => ['index', 'show']]);
    }

    public function index(Request $request)
    {
        $query = FeeHistory::query();

        if ($request->filled('model_type')) {
            $query->where('model_type', $request->model_type);
        }
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }
        if ($request->filled('performed_by')) {
            $query->where('performed_by', $request->performed_by);
        }

        $histories = $query->latest('performed_at')->paginate(25);

        return view('feemanagement::history.index', compact('histories'));
    }

    public function show($id)
    {
        $h = FeeHistory::findOrFail($id);
        return view('feemanagement::history.show', compact('h'));
    }
}
