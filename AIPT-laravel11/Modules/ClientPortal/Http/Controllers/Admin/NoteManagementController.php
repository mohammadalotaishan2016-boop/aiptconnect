<?php

namespace Modules\ClientPortal\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\ClientPortal\Entities\PortalClientNote;
use Modules\ClientPortal\Entities\PortalNotification;

class NoteManagementController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:client-portal-notes-view', ['only' => ['index']]);
        $this->middleware('permission:client-portal-notes-resolve', ['only' => ['resolve', 'unresolve']]);
        $this->middleware('permission:client-portal-notes-response', ['only' => ['addResponse']]);
        $this->middleware('permission:client-portal-notes-delete', ['only' => ['destroy']]);
    }

    /**
     * Display all client notes
     */
    public function index(Request $request)
    {
        $query = PortalClientNote::with('portalClient');

        // Filter by client
        if ($request->has('client_id') && $request->client_id) {
            $query->where('portal_client_id', $request->client_id);
        }

        // Filter by type
        if ($request->has('type') && $request->type != 'all') {
            $query->where('related_type', $request->type);
        }

        // Filter by status
        if ($request->has('status')) {
            if ($request->status == 'resolved') {
                $query->where('is_resolved', true);
            } elseif ($request->status == 'unresolved') {
                $query->where('is_resolved', false);
            }
        }

        // Filter by priority
        if ($request->has('priority') && $request->priority != 'all') {
            $query->where('priority', $request->priority);
        }

        $notes = $query->orderBy('created_at', 'desc')->paginate(30);

        // Get all clients for filter
        $clients = \Modules\ClientPortal\Entities\PortalClient::orderBy('company_name')->get();

        return view('clientportal::admin.notes.index', compact('notes', 'clients'));
    }

    /**
     * Resolve a note
     */
    public function resolve($id)
    {
        $note = PortalClientNote::findOrFail($id);
        $note->markAsResolved(auth()->id());

        // Notify client
        PortalNotification::notify(
            $note->portal_client_id,
            'Note Resolved',
            'Your note has been resolved by our team.',
            'success',
            null,
            $note->related_type,
            $note->related_id
        );

        return redirect()->back()->with('success', 'Note marked as resolved!');
    }

    /**
     * Unresolve a note
     */
    public function unresolve($id)
    {
        $note = PortalClientNote::findOrFail($id);
        $note->markAsUnresolved();

        return redirect()->back()->with('success', 'Note marked as unresolved!');
    }

    /**
     * Delete a note
     */
    public function destroy($id)
    {
        $note = PortalClientNote::findOrFail($id);
        $note->delete();

        return redirect()->back()->with('success', 'Note deleted successfully!');
    }

    /**
     * Add staff response to note
     */
    public function addResponse(Request $request, $id)
    {
        $note = PortalClientNote::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'response' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }

        // Create a new note as response
        PortalClientNote::create([
            'portal_client_id' => $note->portal_client_id,
            'related_type' => $note->related_type,
            'related_id' => $note->related_id,
            'note' => 'STAFF RESPONSE: ' . $request->response,
            'visibility' => 'both',
            'priority' => $note->priority,
            'created_by_type' => 'staff',
            'created_by' => auth()->id(),
        ]);

        // Notify client
        PortalNotification::notify(
            $note->portal_client_id,
            'Staff Response to Your Note',
            'Our team has responded to your note.',
            'info',
            route('client.notes.index'),
            $note->related_type,
            $note->related_id
        );

        return redirect()->back()->with('success', 'Response added successfully!');
    }
}

