<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Modules\ClientPortal\Entities\PortalClientNote;
use Modules\ClientPortal\Entities\PortalActivityLog;
use Modules\ClientPortal\Entities\PortalNotification;

class NotesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:client');
    }

    /**
     * Display all notes
     */
    public function index(Request $request)
    {
        $client = Auth::guard('client')->user();
        
        // Log activity
        PortalActivityLog::logActivity($client->id, 'view_notes', 'Viewed notes list');

        $query = $client->notes()->orderBy('created_at', 'desc');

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

        $notes = $query->paginate(20);

        return view('clientportal::notes.index', [
            'notes' => $notes,
            'client' => $client,
        ]);
    }

    /**
     * Open one file attached to a note owned by the signed-in client.
     */
    public function downloadAttachment($id, $index)
    {
        $client = Auth::guard('client')->user();
        $note = PortalClientNote::where('portal_client_id', $client->id)->findOrFail($id);
        $attachments = array_values($note->attachments ?? []);
        $file = $attachments[(int) $index] ?? null;
        $path = is_array($file) ? (string) ($file['path'] ?? '') : '';

        if ($path === '' || str_contains($path, '..') || ! str_starts_with($path, 'client_portal/notes/')) {
            abort(404);
        }

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path, $file['name'] ?? basename($path));
    }

    /**
     * Store a new note
     */
    public function store(Request $request)
    {
        $client = Auth::guard('client')->user();

        $validator = Validator::make($request->all(), [
            'related_type' => 'required|in:trademark,patent,litigation_case,request,general',
            'related_id' => 'nullable|integer',
            'note' => 'required|string|max:2000',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'attachments.*' => 'nullable|file|max:10240', // 10MB max per file
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Verify client has access to the related item
        if ($request->related_id) {
            $hasAccess = $this->verifyAccessToItem($client, $request->related_type, $request->related_id);
            if (!$hasAccess) {
                return redirect()->back()
                    ->with('error', __('clientportal::portal.note_no_access'));
            }
        }

        $note = PortalClientNote::create([
            'portal_client_id' => $client->id,
            'related_type' => $request->related_type,
            'related_id' => $request->related_id,
            'note' => $request->note,
            'priority' => $request->priority ?? 'medium',
            'visibility' => 'both', // Client notes are visible to both client and staff
            'created_by_type' => 'client',
            'created_by' => $client->id,
        ]);

        // Handle file attachments
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('client_portal/notes', 'public');
                $note->addAttachment($path, $file->getClientOriginalName(), $file->getMimeType());
            }
        }

        // Log activity
        PortalActivityLog::logActivity(
            $client->id,
            'create_note',
            'Created a new note',
            $request->related_type,
            $request->related_id
        );

        // Notify staff (you can customize this logic)
        // TODO: Send notification to relevant staff members

        return redirect()->back()->with('success', __('clientportal::portal.note_added'));
    }

    /**
     * Update note
     */
    public function update(Request $request, $id)
    {
        $client = Auth::guard('client')->user();
        $note = PortalClientNote::findOrFail($id);

        // Verify ownership
        if ($note->portal_client_id != $client->id) {
            abort(403);
        }

        $validator = Validator::make($request->all(), [
            'note' => 'required|string|max:2000',
            'priority' => 'nullable|in:low,medium,high,urgent',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $note->note = $request->note;
        if ($request->has('priority')) {
            $note->priority = $request->priority;
        }
        $note->save();

        // Log activity
        PortalActivityLog::logActivity(
            $client->id,
            'update_note',
            'Updated note',
            $note->related_type,
            $note->related_id
        );

        return redirect()->back()->with('success', __('clientportal::portal.note_updated'));
    }

    /**
     * Delete note
     */
    public function destroy($id)
    {
        $client = Auth::guard('client')->user();
        $note = PortalClientNote::findOrFail($id);

        // Verify ownership
        if ($note->portal_client_id != $client->id) {
            abort(403);
        }

        // Log activity before deletion
        PortalActivityLog::logActivity(
            $client->id,
            'delete_note',
            'Deleted note',
            $note->related_type,
            $note->related_id
        );

        $note->delete();

        return redirect()->back()->with('success', __('clientportal::portal.note_deleted'));
    }

    /**
     * Verify client has access to an item
     */
    private function verifyAccessToItem($client, $type, $id)
    {
        switch ($type) {
            case 'trademark':
                return $client->getTrademarks()->contains('id', $id);
            case 'patent':
                return $client->getPatents()->contains('id', $id);
            case 'litigation_case':
                return $client->getLitigationCases()->contains('id', $id);
            default:
                return true; // General notes don't need verification
        }
    }
}

