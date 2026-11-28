<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Services\TeamService;

class TeamController extends Controller
{
    public function __construct(protected TeamService $teamService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-Team-create', ['only' => ['create']]);
        $this->middleware('permission:patents-Team-list', ['only' => ['show']]);

        // Permissions are still disabled (known issue P-04).
        $this->middleware('permission:patents-Team-list', ['only' => ['index', 'data']]);
        $this->middleware('permission:patents-Team-create', ['only' => ['store']]);
        $this->middleware('permission:patents-Team-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:patents-Team-delete', ['only' => ['destroy']]);
    }

    public function index()
    {
        return view('patent::teams.index', $this->teamService->indexData());
    }

    public function create()
    {
        return view('patent::teams.create', $this->teamService->createFormData());
    }

    public function store(Request $request)
    {
        $this->teamService->create($request->only(['name', 'table_type', 'users', 'filters']), $request->user());

        return redirect()->route('patent.teams.index')->with('success', 'Team created successfully.');
    }

    public function edit(int $id)
    {
        $data = $this->teamService->editFormData($id);
        if (!$data) abort(404);

        return view('patent::teams.edit', $data);
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'table_type' => 'required|string',
            'users' => 'array',
            'method_ids' => 'array',
            'country_ids' => 'array',
        ]);

        $this->teamService->update($id, $validated, $request->user());

        return redirect()->route('patent.teams.index', $id)->with('success', 'Team updated successfully');
    }

    public function destroy(Request $request, int $id)
    {
        $this->teamService->delete($id, $request->user());

        return redirect()->back()->with('success', 'Team deleted.');
    }
}
