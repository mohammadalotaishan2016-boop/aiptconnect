<?php

namespace Modules\Accounting\Http\Controllers;

use App\Models\Country;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule; // For unique validation

use Illuminate\View\View;
use Modules\Accounting\Entities\Client;
use Modules\Accounting\Exports\ClientsExport;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Modules\Accounting\Entities\Attachment;
use Modules\Accounting\Http\Imports\StatementImport;
use Modules\Accounting\Services\AuditLogService;
use Modules\Accounting\Imports\ClientsImport;
class ClientController extends Controller
{
    /**
     * Spatie permissions (assign via /roles/edit — see ModulePermissionsSeeder accounting.clients.*).
     */
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:accounting.clients.import', ['only' => ['importClients']]);

        $this->middleware('permission:accounting.clients.view', ['only' => [
            'index', 'show', 'export', 'getInvoices', 'getStatements', 'getAttachments',
        ]]);
        $this->middleware('permission:accounting.clients.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.clients.edit', ['only' => ['edit', 'update', 'attachAttachment']]);
        $this->middleware('permission:accounting.clients.delete', ['only' => ['destroy']]);
        $this->middleware('permission:accounting.clients.restore', ['only' => ['restore']]);
        $this->middleware('permission:accounting.clients.import', ['only' => ['import']]);
    }

    /**
     * Display a listing of the clients.
     * @return View
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $query = Client::query()->with('country');

        if ($search !== '') {
            $term = '%' . str_replace(' ', '%', $search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('acc_clients.reference', 'like', $term)
                    ->orWhere('acc_clients.name', 'like', $term)
                    ->orWhere('acc_clients.email', 'like', $term)
                    ->orWhere('acc_clients.phone', 'like', $term);
            });
        }

        $clients = $query->orderBy('acc_clients.name')->paginate(10)->withQueryString();

        AuditLogService::logView('clients');

        return view('accounting::clients.index', compact('clients', 'search'));
    }

    /**
     * Export clients list to Excel (same search as index).
     * @param Request $request
     * @return BinaryFileResponse
     */
    public function export(Request $request): BinaryFileResponse
    {
        $search = trim((string) $request->input('search', ''));
        $query = Client::query()->with('country');
        if ($search !== '') {
            $term = '%' . str_replace(' ', '%', $search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('acc_clients.reference', 'like', $term)
                    ->orWhere('acc_clients.name', 'like', $term)
                    ->orWhere('acc_clients.email', 'like', $term)
                    ->orWhere('acc_clients.phone', 'like', $term);
            });
        }
        $clients = $query->orderBy('acc_clients.name')->get();
        return Excel::download(
            new ClientsExport($clients),
            'clients_' . now()->format('Y-m-d_His') . '.xlsx'
        );
    }

    /**
     * Show the form for creating a new client.
     * @return View
     */
    public function create(): View
    {
        $countries = Country::whereNull('deleted_at')->get();
        return view('accounting::clients.create',compact('countries'));
    }

    /**
     * Store a newly created client in storage.
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $validatedData = $request->validate([
            'reference' => ['required', 'string', 'unique:acc_clients,reference'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'billing_address' => ['nullable', 'string'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'client_type' => ['nullable', 'string', 'in:corporate,individual,other'],
            'added_by' => ['nullable', 'exists:users,id']]);

        $client = Client::create($validatedData);
        
        // Log the create action
        AuditLogService::logCreate(
            'clients', 
            'Client', 
            $client->id, 
            "Created client: {$client->name}",
            $validatedData
        );
        
        return redirect()->route('accounting.clients.show', $client)
                         ->with('success', 'Client created successfully.');
    }

    /**
     * Show the specified client.
     * @param Client $client
     * @return View
     */
    public function show(Client $client): View
    {
        // Load the relationships to avoid null issues
        $client->load(['invoices', 'statements', 'attachments', 'country']);
        
        // Log the view action
        AuditLogService::logView('clients', 'Client', $client->id, "Viewed client: {$client->name}");
        
        return view('accounting::clients.show', compact('client'));
    }

    /**
     * Show the form for editing the specified client.
     * @param Client $client
     * @return View
     */
    public function edit(Client $client): View
    {
        $countries = Country::whereNull('deleted_at')->get();
        return view('accounting::clients.edit', compact('client', 'countries'));
    }
public function importClients(Request $request): RedirectResponse
{
    $request->validate([
        'file' => 'required|file|mimes:xlsx,xls',
    ]);

    try {

        Excel::import(new ClientsImport, $request->file('file'));
        return back()->with('success', 'Clients imported successfully.');

    } catch (\Throwable $e) {

        return back()->with('error', 'Import failed: ' . $e->getMessage());
    }
}
    /**
     * Update the specified client in storage.
     * @param Request $request
     * @param Client $client
     * @return RedirectResponse
     */
    public function update(Request $request, Client $client): RedirectResponse
    {
        $oldValues = $client->toArray();
        
        $validatedData = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'billing_address' => ['nullable', 'string'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'client_type' => ['nullable', 'string', 'in:corporate,individual,other'],
            'added_by' => ['nullable', 'exists:users,id']]);

        $client->update($validatedData);
        
        // Log the update action
        AuditLogService::logUpdate(
            'clients', 
            'Client', 
            $client->id, 
            "Updated client: {$client->name}",
            $oldValues,
            $validatedData
        );
        
        return redirect()->route('accounting.clients.show', $client)
                         ->with('success', 'Client updated successfully.');
    }

    /**
     * Remove the specified client from storage (soft delete).
     * @param Client $client
     * @return RedirectResponse
     */
    public function destroy(Client $client): RedirectResponse
    {
        $oldValues = $client->toArray();
        $client->delete();
        
        // Log the delete action
        AuditLogService::logDelete(
            'clients', 
            'Client', 
            $client->id, 
            "Deleted client: {$client->name}",
            $oldValues
        );
        
        return redirect()->route('accounting.clients.index')
                         ->with('success', 'Client deleted successfully.');
    }

    /**
     * Restore the specified soft-deleted client.
     * @param int $id
     * @return RedirectResponse
     */
    public function restore(int $id): RedirectResponse
    {
        $client = Client::withTrashed()->findOrFail($id);
        $client->restore();
        
        // Log the restore action
        AuditLogService::logRestore(
            'clients', 
            'Client', 
            $client->id, 
            "Restored client: {$client->name}"
        );
        
        return redirect()->route('accounting.clients.show', $client)
                         ->with('success', 'Client restored successfully.');
    }

    /**
     * Display a listing of invoices for a specific client.
     * @param Client $client
     * @return View
     */
    public function getInvoices(Request $request, Client $client): View
    {
        $search = trim((string) $request->input('search', ''));

        $query = $client->invoices();

        if ($search !== '') {
            $like = '%' . str_replace(' ', '%', $search) . '%';
            $query->where(function ($q) use ($like) {
                $q->where('invoice_number', 'like', $like)
                    ->orWhere('aipt_ref', 'like', $like)
                    ->orWhere('client_ref', 'like', $like)
                    ->orWhere('notes', 'like', $like);
            });
        }

        // Summary for the (filtered) set
        $totalInvoices = (clone $query)->count();
        $totalAmount = (float) (clone $query)->sum('gross_amount');
        $pendingCount = (clone $query)->where('status', 'issued')->count();
        $paidCount = (clone $query)->where('status', 'paid')->count();

        $invoices = $query
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
        
        // Log the view action
        AuditLogService::logView('invoices', 'Client', $client->id, "Viewed invoices for client: {$client->name}");
        
        return view('accounting::clients.invoices.index', compact(
            'client',
            'invoices',
            'search',
            'totalInvoices',
            'totalAmount',
            'pendingCount',
            'paidCount'
        ));
    }

    /**
     * Display a listing of statements for a specific client.
     * @param Client $client
     * @return View
     */
    public function getStatements(Client $client): View
    {
        $statements = $client->statements()->paginate(10);
        
        // Log the view action
        AuditLogService::logView('statements', 'Client', $client->id, "Viewed statements for client: {$client->name}");
        
        return view('accounting::clients.statements.index', compact('client', 'statements'));
    }

    /**
     * Attach an attachment to the specified client.
     * @param Request $request
     * @param Client $client
     * @return RedirectResponse
     */
    public function attachAttachment(Request $request, Client $client): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|max:10240', // 10MB max
            'description' => 'nullable|string|max:255',
        ]);

        $file = $request->file('file');
        $filename = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('attachments/clients', $filename, 'public');

        $attachment = Attachment::create([
            'filename' => $file->getClientOriginalName(),
            'path' => $path,
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'attachable_type' => Client::class,
            'attachable_id' => $client->id,
        ]);
        
        // Log the attachment upload
        AuditLogService::logCreate(
            'attachments', 
            'Attachment', 
            $attachment->id, 
            "Uploaded attachment for client: {$client->name}",
            [
                'filename' => $filename,
                'original_name' => $file->getClientOriginalName(),
                'description' => $request->description,
                'client_id' => $client->id
            ]
        );
        
        return redirect()->back()->with('success', 'Attachment uploaded successfully.');
    }

    /**
     * Display a listing of attachments for a specific client.
     * @param Client $client
     * @return View
     */
    public function getAttachments(Client $client): View
    {
        $attachments = $client->attachments()->paginate(10);
        
        // Log the view action
        AuditLogService::logView('attachments', 'Client', $client->id, "Viewed attachments for client: {$client->name}");
        
        return view('accounting::clients.attachments.index', compact('client', 'attachments'));
    }


/**
     * Import client statement from Excel (Statement of Account with invoices).
     * Validates file, runs production import with transaction and audit, flashes result and any row errors.
     */
    public function import(Request $request): RedirectResponse
    {
   
        // Statement imports load the full sheet + formula engine into RAM.
        // Remove the global limit for this request only; memory is freed when
        // the process finishes handling the response.
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', 0); // Increase time limit to 5 minutes
        set_time_limit(1800);

        // Use PhpSpreadsheet's lightweight in-memory cell cache so the
        // calculation engine does not keep every evaluated cell value in a
        // full PHP array.  This alone can halve peak RAM on formula-heavy files.
        // Check if SimpleCache1 or SimpleCache3 exists (depends on PhpSpreadsheet version)
        if (class_exists(\PhpOffice\PhpSpreadsheet\Collection\Memory\SimpleCache3::class)) {
            \PhpOffice\PhpSpreadsheet\Settings::setCache(
                new \PhpOffice\PhpSpreadsheet\Collection\Memory\SimpleCache3()
            );
        } elseif (class_exists(\PhpOffice\PhpSpreadsheet\Collection\Memory\SimpleCache1::class)) {
            \PhpOffice\PhpSpreadsheet\Settings::setCache(
                new \PhpOffice\PhpSpreadsheet\Collection\Memory\SimpleCache1()
            );
        }


        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls',
                'max:' . (1024 * 100), // 50 MB
            ],
            'preview' => 'nullable|boolean',
            'update_existing' => 'nullable|boolean',
        ]);

        $preview = (bool) $request->input('preview', false);
        $updateExisting = (bool) $request->input('update_existing', true);

        $importer = new StatementImport($preview, $updateExisting);
        try {
            Excel::import($importer, $request->file('file'));
        } catch (\Throwable $e) {
                    dd($e->getMessage());

        
            return redirect()
                ->back()
                ->with('error', 'Import failed: ' . $e->getMessage())
                ->with('import_result', ['message' => $e->getMessage(), 'errors' => [], 'warnings' => []]);
        }

        $result = $importer->getResult();
        if ($result === null) {
            return redirect()
                ->back()
                ->with('error', 'Import could not be processed (no result).');
        }

        $payload = [
            'message'   => $result->message,
            'success'   => $result->success,
            'preview'   => $result->preview,
            'client_id' => $result->client_id,
            'statement_id' => $result->statement_id,
            'invoices_created' => $result->invoices_created,
            'invoices_updated' => $result->invoices_updated,
            'lines_created' => $result->lines_created,
            'errors'    => $result->errors,
            'warnings'   => $result->warnings,
        ];

        if ($result->success && !$result->hasErrors()) {
            return redirect()
                ->back()
                ->with('success', $result->message)
                ->with('import_result', $payload);
        }

        if ($result->success && $result->hasErrors()) {
            return redirect()
                ->back()
                ->with('success', $result->message . ' Some rows had errors.')
                ->with('import_result', $payload);
        }

        return redirect()
            ->back()
            ->with('error', $result->message)
            ->with('import_result', $payload);
    }

}