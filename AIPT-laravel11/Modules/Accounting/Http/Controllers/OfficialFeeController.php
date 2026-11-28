<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Accounting\Entities\Service;
use Modules\Accounting\Entities\OfficialFee;
use Modules\Accounting\Enums\ClientType;
use App\Models\Country;

class OfficialFeeController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.official-fees.view', ['only' => ['index', 'indexForService', 'show']]);
        $this->middleware('permission:accounting.official-fees.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.official-fees.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:accounting.official-fees.delete', ['only' => ['destroy']]);
    }

    /**
     * Hub: list all services with links to manage their official fees.
     */
    public function index(): View
    {
        $services = Service::withCount('officialFeeSchedules')
            ->with('section')
            ->orderBy('service_name')
            ->get();

        return view('accounting::official_fees.index', compact('services'));
    }

    /**
     * List official fee schedules for a service.
     */
    public function indexForService(Service $service): View
    {
        $fees = $service->officialFeeSchedules()
            ->with(['country', 'addedBy'])
            ->orderByRaw('country_id IS NULL ASC')
            ->orderBy('country_id')
            ->orderBy('client_type')
            ->paginate(20);

        return view('accounting::official_fees.service_index', compact('service', 'fees'));
    }

    public function create(Service $service): View
    {
        $countries = Country::orderByRaw('COALESCE(country_name, code, id)')->get();
        $clientTypes = ClientType::labels();
        return view('accounting::official_fees.create', compact('service', 'countries', 'clientTypes'));
    }

    public function store(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'country_id' => ['nullable', 'exists:countries,id'],
            'client_type' => ['required', 'string', 'in:corporate,individual,other'],
            'fee' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_default' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['acc_services_id'] = $service->id;
        $validated['added_by'] = auth()->id();
        $validated['is_default'] = $request->boolean('is_default');

        OfficialFee::create($validated);

        return redirect()
            ->route('accounting.official_fees.service_index', $service)
            ->with('success', 'Official fee added successfully.');
    }

    public function show(Service $service, OfficialFee $official_fee): View
    {
        if ($official_fee->acc_services_id != $service->id) {
            abort(404);
        }
        $official_fee->load(['country', 'addedBy']);
        return view('accounting::official_fees.show', ['service' => $service, 'fee' => $official_fee]);
    }

    public function edit(Service $service, OfficialFee $official_fee): View
    {
        if ($official_fee->acc_services_id != $service->id) {
            abort(404);
        }
        $countries = Country::orderByRaw('COALESCE(country_name, code, id)')->get();
        $clientTypes = ClientType::labels();
        $fee = $official_fee;
        return view('accounting::official_fees.edit', compact('service', 'fee', 'countries', 'clientTypes'));
    }

    public function update(Request $request, Service $service, OfficialFee $official_fee): RedirectResponse
    {
        if ($official_fee->acc_services_id != $service->id) {
            abort(404);
        }

        $validated = $request->validate([
            'country_id' => ['nullable', 'exists:countries,id'],
            'client_type' => ['required', 'string', 'in:corporate,individual,other'],
            'fee' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_default' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['is_default'] = $request->boolean('is_default');
        $official_fee->update($validated);

        return redirect()
            ->route('accounting.official_fees.service_index', $service)
            ->with('success', 'Official fee updated successfully.');
    }

    public function destroy(Service $service, OfficialFee $official_fee): RedirectResponse
    {
        if ($official_fee->acc_services_id != $service->id) {
            abort(404);
        }
        $official_fee->delete();
        return redirect()
            ->route('accounting.official_fees.service_index', $service)
            ->with('success', 'Official fee removed.');
    }
}
