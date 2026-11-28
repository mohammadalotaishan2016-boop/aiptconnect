<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POAAgent;
use Modules\POA\Http\Requests\StorePOAAgentRequest;
use Modules\POA\Http\Requests\UpdatePOAAgentRequest;

class POAAgentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:poa-agent-list|poa-agent-view|poa-admin-manage', ['only' => ['index', 'show']]);
        $this->middleware('permission:poa-agent-create|poa-admin-manage', ['only' => ['create', 'store']]);
        $this->middleware('permission:poa-agent-edit|poa-admin-manage', ['only' => ['edit', 'update']]);
        $this->middleware('permission:poa-agent-delete|poa-admin-manage', ['only' => ['destroy']]);
    }

    public function index()
    {
        return view('poa::admin.agents.index', [
            'agents' => POAAgent::with('country')
                ->orderBy('sort_order')
                ->orderBy('name_en')
                ->paginate(20),
        ]);
    }

    public function create()
    {
        return view('poa::admin.agents.form', [
            'agent' => new POAAgent(['is_active' => true, 'sort_order' => POAAgent::max('sort_order') + 1]),
            'countries' => $this->countries(),
        ]);
    }

    public function store(StorePOAAgentRequest $request)
    {
        $agent = POAAgent::create($this->agentPayload($request));

        return redirect()
            ->route('poa.admin.agents.show', $agent->id)
            ->with('success', 'Agent created successfully.');
    }

    public function show(int $id)
    {
        $agent = POAAgent::with('country')->findOrFail($id);

        return view('poa::admin.agents.show', compact('agent'));
    }

    public function edit(int $id)
    {
        $agent = POAAgent::findOrFail($id);

        return view('poa::admin.agents.form', [
            'agent' => $agent,
            'countries' => $this->countries(),
        ]);
    }

    public function update(UpdatePOAAgentRequest $request, int $id)
    {
        $agent = POAAgent::findOrFail($id);
        $agent->update($this->agentPayload($request));

        return redirect()
            ->route('poa.admin.agents.show', $agent->id)
            ->with('success', 'Agent updated successfully.');
    }

    public function destroy(int $id)
    {
        $agent = POAAgent::findOrFail($id);

        if (DB::table('poa_document_agents')->where('agent_id', $id)->exists()) {
            return redirect()
                ->route('poa.admin.agents.index')
                ->with('error', 'Cannot delete: this agent is used in existing POA documents.');
        }

        $agent->delete();

        return redirect()
            ->route('poa.admin.agents.index')
            ->with('success', 'Agent deleted successfully.');
    }

    protected function agentPayload(StorePOAAgentRequest $request): array
    {
        return [
            'name_en' => $request->input('name_en'),
            'name_ar' => $request->input('name_ar'),
            'company_type_en' => $request->input('company_type_en'),
            'company_type_ar' => $request->input('company_type_ar'),
            'address_en' => $request->input('address_en'),
            'address_ar' => $request->input('address_ar'),
            'civil_record_no' => $request->input('civil_record_no'),
            'country_id' => $request->input('country_id') ?: null,
            'sort_order' => $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    protected function countries()
    {
        return DB::table('countries')
            ->whereNull('deleted_at')
            ->orderBy('country_name')
            ->get(['id', 'country_name']);
    }
}
