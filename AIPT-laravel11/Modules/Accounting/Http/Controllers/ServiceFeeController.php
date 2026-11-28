<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Modules\Accounting\Entities\Client;
use Modules\Accounting\Entities\Service;
use Modules\Accounting\Entities\ServiceFee;
use Modules\Accounting\Enums\ClientType;
use Modules\Accounting\Services\FeeResolutionService;
use App\Models\Country;

class ServiceFeeController extends Controller
{
    public function __construct(
        protected FeeResolutionService $feeResolver
    ) {
        $this->middleware('permission:accounting.service-fees.view', ['only' => [
            'feeSchedulesIndex', 'index', 'show', 'getApplicableFee',
        ]]);
        $this->middleware('permission:accounting.service-fees.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.service-fees.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:accounting.service-fees.delete', ['only' => ['destroy']]);
    }

    /**
     * Fee schedules hub: list all services with links to manage their fee schedules.
     */
    public function feeSchedulesIndex(): View
    {
        $services = Service::withCount('feeSchedules')
            ->with('section')
            ->orderBy('service_name')
            ->get();

        return view('accounting::fee_schedules.index', compact('services'));
    }

    /**
     * List fee schedules for a service.
     */
    public function index(Service $service): View
    {
        $fees = $service->feeSchedules()
            ->with(['country', 'client', 'addedBy'])
            ->orderByRaw('country_id IS NULL ASC')
            ->orderBy('country_id')
            ->orderBy('client_type')
            ->paginate(20);

        return view('accounting::services.fees.index', compact('service', 'fees'));
    }

    /**
     * Show form to create a fee schedule.
     */
    public function create(Service $service): View
    {
        $countries = Country::orderByRaw('COALESCE(country_name, code, id)')->get();
        $clientTypes = ClientType::labels();
        $clients = Client::orderBy('name')->get(['id', 'reference', 'name']);
        return view('accounting::services.fees.create', compact('service', 'countries', 'clientTypes', 'clients'));
    }

    /**
     * Store a new fee schedule.
     */
    public function store(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'exists:acc_clients,id'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'client_type' => ['required', 'string', 'in:corporate,individual,other'],
            'attorney_fee' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_default' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['acc_services_id'] = $service->id;
        $validated['added_by'] = auth()->id();
        $validated['is_default'] = $request->boolean('is_default');
        $validated['client_id'] = $request->input('client_id') ?: null;

        ServiceFee::create($validated);

        return redirect()
            ->route('accounting.services.fees.index', $service)
            ->with('success', 'Fee schedule added successfully.');
    }

    /**
     * Show a single fee schedule (optional; can redirect to edit).
     */
    public function show(Service $service, ServiceFee $fee): View
    {
        if ($fee->acc_services_id != $service->id) {
            abort(404);
        }
        $fee->load(['country', 'client', 'addedBy']);
        return view('accounting::services.fees.show', compact('service', 'fee'));
    }

    /**
     * Edit form.
     */
    public function edit(Service $service, ServiceFee $fee): View
    {
        if ($fee->acc_services_id != $service->id) {
            abort(404);
        }
        $countries = Country::orderByRaw('COALESCE(country_name, code, id)')->get();
        $clientTypes = ClientType::labels();
        $clients = Client::orderBy('name')->get(['id', 'reference', 'name']);
        return view('accounting::services.fees.edit', compact('service', 'fee', 'countries', 'clientTypes', 'clients'));
    }

    /**
     * Update fee schedule.
     */
    public function update(Request $request, Service $service, ServiceFee $fee): RedirectResponse
    {
        if ($fee->acc_services_id != $service->id) {
            abort(404);
        }

        $validated = $request->validate([
            'client_id' => ['nullable', 'exists:acc_clients,id'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'client_type' => ['required', 'string', 'in:corporate,individual,other'],
            'attorney_fee' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_default' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['is_default'] = $request->boolean('is_default');
        $validated['client_id'] = $request->input('client_id') ?: null;
        $fee->update($validated);

        return redirect()
            ->route('accounting.services.fees.index', $service)
            ->with('success', 'Fee schedule updated successfully.');
    }

    /**
     * Delete fee schedule.
     */
    public function destroy(Service $service, ServiceFee $fee): RedirectResponse
    {
        if ($fee->acc_services_id != $service->id) {
            abort(404);
        }
        $fee->delete();
        return redirect()
            ->route('accounting.services.fees.index', $service)
            ->with('success', 'Fee schedule removed.');
    }

    /**
     * API: get applicable fee for a client + service (for invoice create-with-items).
     */
    public function getApplicableFee(Request $request): JsonResponse
    {
        $request->validate([
            'client_id' => ['required', 'exists:acc_clients,id'],
            'service_id' => ['required', 'exists:acc_services,id'],
        ]);

        $data = $this->feeResolver->getAmountsForClient(
            $request->client_id,
            (int) $request->service_id
        );

        return response()->json($data);
    }
}
