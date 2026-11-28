<?php

namespace Modules\Patent\Http\Controllers;

use App\Mail\GenericMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use Modules\Patent\Services\ClientService;

class ClientController extends Controller
{
    private const RULES = [
        'client_name' => 'required|string|max:255',
        'country_id' => 'required|exists:pt_countries,id',
        'type_clients_id' => 'required|exists:pt_client_types,id',
    ];

    public function __construct(protected ClientService $clientService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-client-edit', ['only' => ['showConsolidationForm', 'consolidateClients']]);
        $this->middleware('permission:patents-client-create', ['only' => ['create']]);

        // Permissions are still disabled (known issue P-04).
        $this->middleware('permission:patents-client-list', ['only' => ['index', 'fetchAll']]);
        $this->middleware('permission:patents-client-create', ['only' => ['store']]);
        $this->middleware('permission:patents-client-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:patents-client-delete', ['only' => ['destroy']]);
        $this->middleware('permission:patents-client-SendEmail', ['only' => ['sendEmail']]);
    }

    public function index()
    {
        return view('patent::clients.index');
    }

    public function fetchAll()
    {
        return response()->json(['clients' => $this->clientService->all()] + $this->clientService->formOptions());
    }

    public function edit(int $id)
    {
        $client = $this->clientService->find($id);

        if (!$client) {
            return response()->json(['message' => 'Client not found'], 404);
        }

        return response()->json($client);
    }

    public function create()
    {
        return view('patent::clients.create', $this->clientService->formOptions());
    }

    public function store(Request $request)
    {
        $data = $request->validate(self::RULES);

        $id = $this->clientService->create($data, $request->user());

        return response()->json(['message' => 'Client added successfully', 'id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate(self::RULES);

        $this->clientService->update($id, $data, $request->user());

        return response()->json(['message' => 'Client updated successfully']);
    }

    public function destroy(Request $request, int $id)
    {
        $this->clientService->delete($id, $request->user());

        return response()->json(['message' => 'Client deleted successfully']);
    }

    public function sendEmail(Request $request)
    {
        $request->validate([
            'client_id' => 'required',
            'to_email' => 'required|email',
            'subject' => 'required|string',
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|max:5120',
        ]);

        $email = new GenericMail(
            $request->subject,
            $request->message,
            $request->to_email
        );

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $email->attach($file->getRealPath(), [
                    'as' => $file->getClientOriginalName()
                ]);
            }
        }

        Mail::to($request->to_email)->send($email);

        return response()->json(['message' => 'Email sent successfully']);
    }

    public function showConsolidationForm()
    {
        $clients = $this->clientService->allByName();

        return view('patent::clients.consolidate', compact('clients'));
    }

    /**
     * Consolidate clients by updating foreign keys and removing duplicates
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function consolidateClients(Request $request)
    {
        $request->validate([
            'target_client_id' => 'required|exists:pt_clients,id',
            'source_client_ids' => 'required|array|min:1',
            'source_client_ids.*' => 'exists:pt_clients,id'
        ]);

        $targetClientId = $request->target_client_id;
        $sourceClientIds = $request->source_client_ids;

        // Prevent self-consolidation
        if (in_array($targetClientId, $sourceClientIds)) {
            return redirect()->back()->with('error', 'Target client cannot be in the source list');
        }

        // moves the links to the target and deletes the sources — one transaction
        $result = $this->clientService->consolidate($targetClientId, $sourceClientIds, auth()->user());

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Consolidation failed: ' . $result['error']);
        }

        return redirect()->route('patent.clients.index')->with('success',
            "Successfully consolidated {$result['deleted']} clients into '{$result['target']->client_name}'. " .
            "Updated {$result['updated']}"
        );
    }
}
