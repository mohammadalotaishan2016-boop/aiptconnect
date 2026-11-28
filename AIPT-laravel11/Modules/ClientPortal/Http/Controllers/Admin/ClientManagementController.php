<?php

namespace Modules\ClientPortal\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Modules\ClientPortal\Entities\PortalClient;
use Modules\ClientPortal\Entities\PortalClientAccess;
use Modules\ClientPortal\Entities\PortalActivityLog;

class ClientManagementController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:client-portal-clients-list|client-portal-clients-view', ['only' => ['index', 'show']]);
        $this->middleware('permission:client-portal-clients-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:client-portal-clients-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:client-portal-clients-delete', ['only' => ['destroy']]);
    }

    /**
     * Display all portal clients
     */
    public function index(Request $request)
    {
        $query = PortalClient::query();

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status == 'active' ? true : false);
        }

        $clients = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('clientportal::admin.clients.index', compact('clients'));
    }

    /**
     * Show create form
     */
    public function create()
    {
        // Get all department clients for linking
        $trademarkClients = \DB::table('clients')->select('id', 'client_name')->get();
        $patentClients = \DB::table('pt_clients')->select('id', 'client_name')->get();
        $litigationClients = \DB::table('li_clients')->select('id', 'client_name')->get();
        $accountingClients = \DB::table('acc_clients')->select('id', 'name', 'reference')->get();

        return view('clientportal::admin.clients.create', compact(
            'trademarkClients',
            'patentClients',
            'litigationClients',
            'accountingClients'
        ));
    }

    /**
     * Store new portal client
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|max:255|unique:portal_clients,username',
            'email' => 'required|email|max:255|unique:portal_clients,email',
            'password' => 'required|string|min:8',
            'company_name' => 'nullable|string|max:255',
            'contact_person' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'whatsapp_number' => 'nullable|string|max:20',
            'whatsapp_url' => 'nullable|url',
            'status' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $client = PortalClient::create([
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'company_name' => $request->company_name,
            'contact_person' => $request->contact_person,
            'phone' => $request->phone,
            'whatsapp_number' => $request->whatsapp_number,
            'whatsapp_url' => $request->whatsapp_url,
            'whatsapp_enabled' => $request->has('whatsapp_enabled') ? true : false,
            'status' => $request->status,
            'email_verified' => true,
        ]);

        // Grant access to selected departments
        $this->grantDepartmentAccess($client, $request);

        return redirect()->route('admin.client-portal.clients.index')
            ->with('success', 'Portal client created successfully!');
    }

    /**
     * Show edit form
     */
    public function edit($id)
    {
        $client = PortalClient::findOrFail($id);
        
        // Get all department clients
        $trademarkClients = \DB::table('clients')->select('id', 'client_name')->get();
        $patentClients = \DB::table('pt_clients')->select('id', 'client_name')->get();
        $litigationClients = \DB::table('li_clients')->select('id', 'client_name')->get();
        $accountingClients = \DB::table('acc_clients')->select('id', 'name', 'reference')->get();

        // Get current access
        $currentAccess = PortalClientAccess::where('portal_client_id', $id)->get();

        return view('clientportal::admin.clients.edit', compact(
            'client',
            'trademarkClients',
            'patentClients',
            'litigationClients',
            'accountingClients',
            'currentAccess'
        ));
    }

    /**
     * Update portal client
     */
    public function update(Request $request, $id)
    {
        $client = PortalClient::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'username' => 'required|string|max:255|unique:portal_clients,username,' . $id,
            'email' => 'required|email|max:255|unique:portal_clients,email,' . $id,
            'password' => 'nullable|string|min:8',
            'company_name' => 'nullable|string|max:255',
            'contact_person' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'whatsapp_number' => 'nullable|string|max:20',
            'whatsapp_url' => 'nullable|url',
            'status' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $updateData = [
            'username' => $request->username,
            'email' => $request->email,
            'company_name' => $request->company_name,
            'contact_person' => $request->contact_person,
            'phone' => $request->phone,
            'whatsapp_number' => $request->whatsapp_number,
            'whatsapp_url' => $request->whatsapp_url,
            'whatsapp_enabled' => $request->has('whatsapp_enabled') ? true : false,
            'status' => $request->status,
        ];

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $client->update($updateData);

        // Update department access
        $this->updateDepartmentAccess($client, $request);

        return redirect()->route('admin.client-portal.clients.index')
            ->with('success', 'Portal client updated successfully!');
    }

    /**
     * Delete portal client
     */
    public function destroy($id)
    {
        $client = PortalClient::findOrFail($id);
        $client->delete();

        return redirect()->route('admin.client-portal.clients.index')
            ->with('success', 'Portal client deleted successfully!');
    }

    /**
     * View client details
     */
    public function show($id)
    {
        $client = PortalClient::with(['accessRecords', 'notes', 'activityLogs'])->findOrFail($id);
        
        $stats = [
            'total_trademarks' => $client->total_trademarks,
            'total_patents' => $client->total_patents,
            'total_cases' => $client->total_cases,
            'total_notes' => $client->notes()->count(),
            'unresolved_notes' => $client->unresolvedNotes()->count(),
            'total_logins' => $client->activityLogs()->where('action', 'login')->count(),
            'last_login' => $client->last_login_at,
        ];

        return view('clientportal::admin.clients.show', compact('client', 'stats'));
    }

    /**
     * Grant department access
     */
    private function grantDepartmentAccess($client, $request)
    {
        // A selected client grants access. The switch alone does not, and an
        // unchecked switch must not throw away clients the user just picked.
        if ($request->trademark_client_ids) {
            foreach ($request->trademark_client_ids as $clientId) {
                PortalClientAccess::create([
                    'portal_client_id' => $client->id,
                    'department' => 'trademark',
                    'department_client_id' => $clientId,
                    'has_access' => true,
                    'granted_by' => auth()->id(),
                    'access_granted_at' => now(),
                ]);
            }
        }

        if ($request->patent_client_ids) {
            foreach ($request->patent_client_ids as $clientId) {
                PortalClientAccess::create([
                    'portal_client_id' => $client->id,
                    'department' => 'patent',
                    'department_client_id' => $clientId,
                    'has_access' => true,
                    'granted_by' => auth()->id(),
                    'access_granted_at' => now(),
                ]);
            }
        }

        if ($request->litigation_client_ids) {
            foreach ($request->litigation_client_ids as $clientId) {
                PortalClientAccess::create([
                    'portal_client_id' => $client->id,
                    'department' => 'litigation',
                    'department_client_id' => $clientId,
                    'has_access' => true,
                    'granted_by' => auth()->id(),
                    'access_granted_at' => now(),
                ]);
            }
        }

        if ($request->accounting_client_ids) {
            foreach ($request->accounting_client_ids as $clientId) {
                PortalClientAccess::create([
                    'portal_client_id' => $client->id,
                    'department' => 'accounting',
                    'department_client_id' => $clientId,
                    'has_access' => true,
                    'granted_by' => auth()->id(),
                    'access_granted_at' => now(),
                ]);
            }
        }
    }

    /**
     * Update department access
     */
    private function updateDepartmentAccess($client, $request)
    {
        // Delete all existing access
        PortalClientAccess::where('portal_client_id', $client->id)->delete();

        // Re-grant access based on form
        $this->grantDepartmentAccess($client, $request);
    }
}

