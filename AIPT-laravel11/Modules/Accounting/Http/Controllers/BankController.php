<?php

namespace Modules\Accounting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Accounting\Entities\Bank;

class BankController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:accounting.banks.view', ['only' => ['show']]);

        $this->middleware('permission:accounting.banks.view', ['only' => ['index']]);
        $this->middleware('permission:accounting.banks.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.banks.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:accounting.banks.delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));

        $query = Bank::with('country');

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                  ->orWhere('swift_code', 'like', $like)
                  ->orWhere('currency', 'like', $like)
                  ->orWhereHas('country', fn($cq) => $cq->where('country_name', 'like', $like));
            });
        }

        $banks = $query->paginate(10)->withQueryString();

        return view('accounting::banks.index', compact('banks'));
    }

    public function create(): View
    {
        $countries = Country::orderBy('country_name')->get();
        return view('accounting::banks.create', compact('countries'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'country_id' => 'nullable|exists:countries,id',
            'swift_code' => 'nullable|string|max:11',
            'currency'   => 'required|string|size:3',
            'notes'      => 'nullable|string',
            'is_active'  => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Bank::create($validated);

        return redirect()->route('accounting.banks.index')
                         ->with('success', 'Bank created successfully.');
    }

    public function edit(Bank $bank): View
    {
        $countries = Country::orderBy('country_name')->get();
        return view('accounting::banks.edit', compact('bank', 'countries'));
    }

    public function update(Request $request, Bank $bank): RedirectResponse
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'country_id' => 'nullable|exists:countries,id',
            'swift_code' => 'nullable|string|max:11',
            'currency'   => 'required|string|size:3',
            'notes'      => 'nullable|string',
            'is_active'  => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $bank->update($validated);

        return redirect()->route('accounting.banks.index')
                         ->with('success', 'Bank updated successfully.');
    }

    public function destroy(Bank $bank): RedirectResponse
    {
        $bank->delete();

        return redirect()->route('accounting.banks.index')
                         ->with('success', 'Bank deleted successfully.');
    }
}