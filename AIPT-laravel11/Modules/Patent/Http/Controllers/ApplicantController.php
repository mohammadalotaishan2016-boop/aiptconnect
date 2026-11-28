<?php
namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\Patent\Services\ApplicantService;

class ApplicantController extends Controller
{
    private const RULES = [
        'name_en' => 'required|string|max:255',
        'name_ar' => 'nullable|string|max:255',
        'address_en' => 'nullable|string|max:1000',
        'address_ar' => 'nullable|string|max:1000',
        'country_id' => 'nullable|exists:pt_countries,id',
        'type' => 'nullable|in:individual,company',
    ];

    public function __construct(protected ApplicantService $applicantService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-applicant-edit', ['only' => ['showConsolidationForm', 'consolidateApplicant']]);
        $this->middleware('permission:patents-applicant-list', ['only' => ['data']]);

        // Permissions are still disabled (known issue P-04).
        $this->middleware('permission:patents-applicant-list', ['only' => ['index']]);
        $this->middleware('permission:patents-applicant-create', ['only' => ['store']]);
        $this->middleware('permission:patents-applicant-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:patents-applicant-delete', ['only' => ['destroy']]);
    }

    public function index()
    {
        $countries = $this->applicantService->countryOptions();

        return view('patent::applicants.index', compact('countries'));
    }

    public function data(Request $request)
    {
        $filters = $request->only(['name', 'country_id']);

        return response()->json($this->applicantService->all($filters));
    }

    public function store(Request $request)
    {
        $data = $request->validate(self::RULES);

        $applicantId = $this->applicantService->create($data, $request->user());

        return response()->json([
            'message' => 'Applicant created',
            'id' => $applicantId,
        ]);
    }

    public function edit(int $id)
    {
        return response()->json($this->applicantService->find($id));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate(self::RULES);

        $this->applicantService->update($id, $data);

        return response()->json(['message' => 'Applicant updated']);
    }

    public function destroy(int $id)
    {
        $this->applicantService->delete($id);

        return response()->json(['message' => 'Applicant deleted']);
    }

    public function showConsolidationForm()
    {
        $clients = $this->applicantService->allByName();

        return view('patent::applicants.consolidate', compact('clients'));
    }

    /**
     * Consolidate clients by updating foreign keys and removing duplicates
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function consolidateApplicant(Request $request)
    {
        $request->validate([
            'target_client_id' => 'required|exists:pt_applicants,id',
            'source_client_ids' => 'required|array|min:1',
            'source_client_ids.*' => 'exists:pt_applicants,id'
        ]);

        $targetClientId = $request->target_client_id;
        $sourceClientIds = $request->source_client_ids;

        // Prevent self-consolidation
        if (in_array($targetClientId, $sourceClientIds)) {
            return redirect()->back()->with('error', 'Target client cannot be in the source list');
        }

        // moves the links to the target and deletes the sources — one transaction
        $result = $this->applicantService->consolidate($targetClientId, $sourceClientIds, auth()->user());

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Consolidation failed: ' . $result['error']);
        }

        return redirect()->route('patent.applicants.index')->with('success',
            "Successfully consolidated {$result['deleted']} applicants into '{$result['target']->name}'. " .
            "Updated {$result['updated']}"
        );
    }
}
