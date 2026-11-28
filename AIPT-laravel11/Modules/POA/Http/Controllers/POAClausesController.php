<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\POA\Entities\POAClause;
use Modules\POA\Entities\POAType;
use Modules\POA\Http\Requests\StorePOAClausesRequest;
use App\Models\Country;

class POAClausesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:poa-clause-list|poa-clause-view|poa-admin-manage', ['only' => ['index', 'show']]);
        $this->middleware('permission:poa-clause-create|poa-admin-manage', ['only' => ['create', 'store']]);
        $this->middleware('permission:poa-clause-edit|poa-admin-manage', ['only' => ['edit', 'update', 'toggleActive']]);
        $this->middleware('permission:poa-clause-delete|poa-admin-manage', ['only' => ['destroy']]);
    }

    /**
     * GET /poa-clauses
     */
    public function index(Request $request): View
    {
        $clauses = POAClause::query()
            ->with(['type', 'country'])
            ->when($request->filled('type_id'), fn ($q) => $q->where('type_id', $request->type_id))
            ->when($request->filled('country_id'), fn ($q) => $q->where('country_id', $request->country_id))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search');
                $q->where(function ($qq) use ($search) {
                    $qq->where('clause_key', 'like', "%{$search}%")
                       ->orWhere('content_en', 'like', "%{$search}%")
                       ->orWhere('content_ar', 'like', "%{$search}%");
                });
            })
            ->orderBy('sort_order')
            ->paginate(20)
            ->withQueryString();

return view('poa::admin.clauses.index', [
    'clauses' => $clauses,
    'types' => POAType::all(),
    'countries' => Country::all(),
]);    }

    /**
     * GET /poa-clauses/create
     */
    public function create(): View
    {
        $types = POAType::all();
        $countries = Country::all();

        return view('poa::admin.clauses.create', compact('types', 'countries'));
    }

    /**
     * POST /poa-clauses
     */
    public function store(StorePOAClausesRequest $request): RedirectResponse
    {
        POAClause::create($request->validated());

        return redirect()
            ->route('poa.admin.clauses.index')
            ->with('success', 'تم إضافة البند بنجاح');
    }

    /**
     * GET /poa-clauses/{poaClause}
     */
    public function show(POAClause $poaClause): View
    {
        return view('poa::clauses.show', [
            'clause' => $poaClause->load(['type', 'country']),
        ]);
    }

    /**
     * GET /poa-clauses/{poaClause}/edit
     */
    public function edit(POAClause $poaClause): View
    {
        $types = POAType::all();
        $countries = Country::all();

        return view('poa::admin.clauses.edit', compact('poaClause', 'types', 'countries'));
    }

    /**
     * PUT/PATCH /poa-clauses/{poaClause}
     */
    public function update(StorePOAClausesRequest $request, POAClause $poaClause): RedirectResponse
    {
        $poaClause->update($request->validated());

        return redirect()
            ->route('poa.admin.clauses.index')
            ->with('success', 'تم تحديث البند بنجاح');
    }

    /**
     * DELETE /poa-clauses/{poaClause}
     */
    public function destroy(POAClause $poaClause): RedirectResponse
    {
        $poaClause->delete();

        return redirect()
            ->route('poa.admin.clauses.index')
            ->with('success', 'تم حذف البند بنجاح');
    }

    /**
     * PATCH /poa-clauses/{poaClause}/toggle-active
     */
    public function toggleActive(POAClause $poaClause): RedirectResponse
    {
        $poaClause->update(['is_active' => ! $poaClause->is_active]);

        return redirect()
            ->back()
            ->with('success', 'تم تحديث الحالة بنجاح');
    }
}