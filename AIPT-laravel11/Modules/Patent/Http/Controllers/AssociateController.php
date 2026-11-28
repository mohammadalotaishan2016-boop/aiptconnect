<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\GeneralEmail;
use Modules\Patent\Services\AssociateService;

class AssociateController extends Controller
{
    private const RULES = [
        'associate_name' => 'required|string|max:255',
        'country_id' => 'required|integer|exists:pt_countries,id',
    ];

    public function __construct(protected AssociateService $associateService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-associate-edit', ['only' => ['showConsolidationForm', 'consolidateassociates']]);

        // Permissions are still disabled (known issue P-04).
        $this->middleware('permission:patents-associate-list', ['only' => ['index', 'data']]);
        $this->middleware('permission:patents-associate-create', ['only' => ['store']]);
        $this->middleware('permission:patents-associate-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:patents-associate-delete', ['only' => ['destroy']]);
        $this->middleware('permission:patents-associate-SendEmail', ['only' => ['sendEmail']]);
    }

    public function index()
    {
        $countries = $this->associateService->countryOptions();

        return view('patent::associates.index', compact('countries'));
    }

    public function data(Request $request)
    {
        $filters = array_filter($request->only(['name', 'country']), fn ($value) => filled($value));

        return response()->json($this->associateService->all($filters));
    }

    public function store(Request $request)
    {
        $data = $request->validate(self::RULES);

        $this->associateService->create($data, $request->user());

        return response()->json(['message' => 'Associate created successfully']);
    }

    public function edit(int $id)
    {
        return response()->json($this->associateService->find($id));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate(self::RULES);

        $this->associateService->update($id, $data, $request->user());

        return response()->json(['message' => 'Associate updated successfully']);
    }

    public function destroy(int $id)
    {
        $this->associateService->delete($id);

        return response()->json(['message' => 'Associate deleted successfully']);
    }

    public function sendEmail(Request $request)
    {
        $request->validate([
            'to_email' => 'required|email',
            'subject' => 'required|string',
            'message' => 'required|string',
            'attachment' => 'nullable|file|max:2048',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('emails', 'public');
        }

        Mail::to($request->to_email)->send(new GeneralEmail(
            $request->subject,
            $request->message,
            $attachmentPath
        ));

        return response()->json(['message' => 'Email sent']);
    }

    public function showConsolidationForm()
    {
        $clients = $this->associateService->allByName();

        return view('patent::associates.consolidate', compact('clients'));
    }

    /**
     * Consolidate clients by updating foreign keys and removing duplicates
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function consolidateassociates(Request $request)
    {
        $request->validate([
            'target_client_id' => 'required|exists:pt_associates,id',
            'source_client_ids' => 'required|array|min:1',
            'source_client_ids.*' => 'exists:pt_associates,id'
        ]);

        $targetClientId = $request->target_client_id;
        $sourceClientIds = $request->source_client_ids;

        // Prevent self-consolidation
        if (in_array($targetClientId, $sourceClientIds)) {
            return redirect()->back()->with('error', 'Target client cannot be in the source list');
        }

        // moves the links to the target and deletes the sources — one transaction
        $result = $this->associateService->consolidate($targetClientId, $sourceClientIds, auth()->user());

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Consolidation failed: ' . $result['error']);
        }

        return redirect()->route('patent.associates.index')->with('success',
            "Successfully consolidated {$result['deleted']} associates into '{$result['target']->associate_name}'. " .
            "Updated {$result['updated']}"
        );
    }
}
