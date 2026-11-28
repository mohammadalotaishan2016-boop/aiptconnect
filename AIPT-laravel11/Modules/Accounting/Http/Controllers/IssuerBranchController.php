<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Accounting\Entities\IssuerBranch;

class IssuerBranchController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.issuer-branches.view', ['only' => ['index', 'show']]);
        $this->middleware('permission:accounting.issuer-branches.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.issuer-branches.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:accounting.issuer-branches.delete', ['only' => ['destroy']]);
    }

    public function index(): View
    {
        $branches = IssuerBranch::withCount('invoices')->orderBy('name')->paginate(15);
        return view('accounting::issuer_branches.index', compact('branches'));
    }

    public function create(): View
    {
        return view('accounting::issuer_branches.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        IssuerBranch::create($validated);
        return redirect()->route('accounting.issuer_branches.index')
            ->with('success', 'Issuer branch created successfully.');
    }

    public function show(IssuerBranch $issuer_branch): View
    {
        $issuer_branch->loadCount('invoices');
        return view('accounting::issuer_branches.show', compact('issuer_branch'));
    }

    public function edit(IssuerBranch $issuer_branch): View
    {
        return view('accounting::issuer_branches.edit', compact('issuer_branch'));
    }

    public function update(Request $request, IssuerBranch $issuer_branch): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $issuer_branch->update($validated);
        return redirect()->route('accounting.issuer_branches.show', $issuer_branch)
            ->with('success', 'Issuer branch updated successfully.');
    }

    public function destroy(IssuerBranch $issuer_branch): RedirectResponse
    {
        $issuer_branch->delete();
        return redirect()->route('accounting.issuer_branches.index')
            ->with('success', 'Issuer branch deleted successfully.');
    }
}
