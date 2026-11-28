<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POAClause;
use Modules\POA\Entities\POAAction;
use Modules\POA\Entities\POASubjectMatter;
use Modules\POA\Entities\POATemplate;
use Modules\POA\Entities\POAType;
use Modules\POA\Http\Requests\StorePOATemplateRequest;
use Modules\POA\Http\Requests\UpdatePOATemplateRequest;

class POATemplateController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:poa-template-list|poa-template-view|poa-admin-manage', ['only' => ['index', 'show']]);
        $this->middleware('permission:poa-template-create|poa-admin-manage', ['only' => ['create', 'store']]);
        $this->middleware('permission:poa-template-edit|poa-admin-manage', ['only' => ['edit', 'update']]);
        $this->middleware('permission:poa-template-delete|poa-admin-manage', ['only' => ['destroy']]);
        $this->middleware('permission:poa-document-create', ['only' => ['listForWizard']]);
    }

    public function index()
    {
        return view('poa::admin.templates.index', [
            'templates' => POATemplate::with(['type', 'country', 'creator'])
                ->withCount('clauses')
                ->orderByDesc('created_at')
                ->paginate(15),
        ]);
    }

    public function create()
    {
        return view('poa::admin.templates.form', [
            'template' => new POATemplate(['layout' => 'single_column', 'is_active' => true]),
            'types' => POAType::active()->get(),
            'countries' => DB::table('countries')->whereNull('deleted_at')->orderBy('country_name')->get(['id', 'country_name']),
            'clauses' => POAClause::where('is_active', true)->orderBy('sort_order')->get(),
            'selectedClauseIds' => [],
            'allActions' => POAAction::orderBy('sort_order')->get(),
            'allSubjects' => POASubjectMatter::orderBy('sort_order')->get(),
            'selectedActionIds' => [],
            'selectedSubjectIds' => [],
        ]);
    }

    public function store(StorePOATemplateRequest $request)
    {
        $template = DB::transaction(function () use ($request) {
            if ($request->boolean('is_default')) {
                $this->clearDefault($request->input('type_id'), $request->input('country_id'));
            }

            $template = POATemplate::create([
                'template_name' => $request->input('template_name'),
                'type_id' => $request->input('type_id'),
                'country_id' => $request->input('country_id'),
                'layout' => $request->input('layout'),
                'header_en' => $request->input('header_en'),
                'header_ar' => $request->input('header_ar'),
                'template_content' => $request->input('description', ''),
                'description' => $request->input('description'),
                'css_styles' => $request->input('css_styles'),
                'is_active' => $request->boolean('is_active', true),
                'is_default' => $request->boolean('is_default'),
                'requires_signature' => $request->boolean('requires_signature'),
                'added_by' => auth()->id(),
            ]);

            $this->syncClauses($template, $request->input('clause_ids', []));
            $this->syncScope($template, $request->input('action_ids', []), $request->input('subject_ids', []));

            return $template;
        });

        return redirect()
            ->route('poa.admin.templates.show', $template->id)
            ->with('success', 'Template created successfully.');
    }

    public function show(int $id)
    {
        $template = POATemplate::with(['clauses', 'actions', 'subjectMatters'])->findOrFail($id);

        return view('poa::admin.templates.show', compact('template'));
    }

    public function edit(int $id)
    {
        $template = POATemplate::with(['clauses', 'actions', 'subjectMatters'])->findOrFail($id);

        return view('poa::admin.templates.form', [
            'template' => $template,
            'types' => POAType::active()->get(),
            'countries' => DB::table('countries')->whereNull('deleted_at')->orderBy('country_name')->get(['id', 'country_name']),
            'clauses' => POAClause::where('is_active', true)->orderBy('sort_order')->get(),
            'selectedClauseIds' => $template->clauses->pluck('id')->all(),
            'allActions' => POAAction::orderBy('sort_order')->get(),
            'allSubjects' => POASubjectMatter::orderBy('sort_order')->get(),
            'selectedActionIds' => $template->actions->pluck('id')->all(),
            'selectedSubjectIds' => $template->subjectMatters->pluck('id')->all(),
        ]);
    }

    public function update(UpdatePOATemplateRequest $request, int $id)
    {
        $template = POATemplate::findOrFail($id);

        DB::transaction(function () use ($request, $template) {
            if ($request->boolean('is_default')) {
                $this->clearDefault($request->input('type_id'), $request->input('country_id'), $template->id);
            }

            $template->update([
                'template_name' => $request->input('template_name'),
                'type_id' => $request->input('type_id'),
                'country_id' => $request->input('country_id'),
                'layout' => $request->input('layout'),
                'header_en' => $request->input('header_en'),
                'header_ar' => $request->input('header_ar'),
                'description' => $request->input('description'),
                'css_styles' => $request->input('css_styles'),
                'is_active' => $request->boolean('is_active', true),
                'is_default' => $request->boolean('is_default'),
                'requires_signature' => $request->boolean('requires_signature'),
            ]);

            $this->syncClauses($template, $request->input('clause_ids', []));
            $this->syncScope($template, $request->input('action_ids', []), $request->input('subject_ids', []));
        });

        return redirect()
            ->route('poa.admin.templates.show', $template->id)
            ->with('success', 'Template updated successfully.');
    }

    public function destroy(int $id)
    {
        $template = POATemplate::findOrFail($id);
        $template->delete();

        return redirect()
            ->route('poa.admin.templates.index')
            ->with('success', 'Template deleted successfully.');
    }

    /**
     * JSON list for wizard template picker.
     */
    public function listForWizard(Request $request)
    {
        $request->validate([
            'type_id' => 'required|exists:poa_types,id',
            'country_id' => 'nullable|exists:countries,id',
        ]);

        $templates = POATemplate::getForType(
            (int) $request->input('type_id'),
            $request->input('country_id') ? (int) $request->input('country_id') : null
        );
        $templates->load(['actions', 'subjectMatters', 'country']);

        if ($request->filled('template_id')) {
            $single = POATemplate::with(['actions', 'subjectMatters'])->find($request->input('template_id'));
            if ($single) {
                return response()->json([
                    'success' => true,
                    'template' => [
                        'id' => $single->id,
                        'action_ids' => $single->actions->pluck('id'),
                        'subject_ids' => $single->subjectMatters->pluck('id'),
                    ],
                ]);
            }
        }

        $profiles = app(\Modules\POA\Services\POALegalizedCountryProfile::class);

        return response()->json([
            'success' => true,
            'templates' => $templates->map(function (POATemplate $t) use ($profiles) {
                $appointment = $t->country_id
                    ? $profiles->wizardPayloadForCountryId((int) $t->country_id)
                    : null;

                return [
                    'id' => $t->id,
                    'name' => $t->template_name,
                    'layout' => $t->layout,
                    'country_id' => $t->country_id,
                    'country' => $t->country->country_name ?? 'All countries',
                    'is_default' => $t->is_default,
                    'description' => $t->description,
                    'action_ids' => $t->actions->pluck('id'),
                    'subject_ids' => $t->subjectMatters->pluck('id'),
                    'agent_ids' => $appointment['agent_ids'] ?? [],
                    'lines_en' => $appointment['lines_en'] ?? [],
                    'address_en' => $appointment['address_en'] ?? '',
                    'appointment_text' => $appointment['appointment_text'] ?? '',
                ];
            }),
            'default_id' => $templates->firstWhere('is_default', true)?->id ?? $templates->first()?->id,
        ]);
    }

    protected function syncScope(POATemplate $template, array $actionIds, array $subjectIds): void
    {
        $template->actions()->sync($actionIds);
        $template->subjectMatters()->sync($subjectIds);
    }

    protected function syncClauses(POATemplate $template, array $clauseIds): void
    {
        $sync = [];
        foreach (array_values($clauseIds) as $index => $clauseId) {
            $sync[(int) $clauseId] = ['sort_order' => $index + 1, 'is_required' => true];
        }
        $template->clauses()->sync($sync);
    }

    protected function clearDefault(int $typeId, ?int $countryId, ?int $exceptId = null): void
    {
        $query = POATemplate::where('type_id', $typeId)->where('is_default', true);

        if ($countryId) {
            $query->where('country_id', $countryId);
        } else {
            $query->whereNull('country_id');
        }

        if ($exceptId) {
            $query->where('id', '!=', $exceptId);
        }

        $query->update(['is_default' => false]);
    }
}
