<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Accounting\Entities\Attachment;

class AttachmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.attachments.view', ['only' => [
            'allAttachments', 'index', 'show', 'download',
        ]]);
        $this->middleware('permission:accounting.attachments.manage', ['only' => ['create', 'store', 'destroy']]);
    }

    /**
     * Display a listing of all attachments across all entities.
     * @return View
     */
    public function allAttachments(): View
    {
        $attachments = Attachment::with('attachable')->paginate(20);
        return view('accounting::attachments.all', compact('attachments'));
    }

    /**
     * Display a listing of attachments for a specific attachable entity.
     * @param string $attachableType (e.g., 'client', 'invoice', 'statement')
     * @param int $attachableId
     * @return View
     */
    public function index(string $attachableType, int $attachableId): View
    {
        $modelClass = 'Modules\\Accounting\\Models\\'. ucfirst(Str::singular($attachableType));
        if (!class_exists($modelClass)) {
            abort(404, 'Attachable type not found.');
        }
        $attachable = $modelClass::findOrFail($attachableId);
        $attachments = $attachable->attachments;

        return view('accounting::attachments.index', compact('attachments', 'attachableType', 'attachableId', 'attachable'));
    }

    /**
     * Show the form for creating a new attachment for a specific attachable entity.
     * @param string $attachableType
     * @param int $attachableId
     * @return View
     */
    public function create(string $attachableType, int $attachableId): View
    {
        $modelClass = 'Modules\\Accounting\\Models\\'. ucfirst(Str::singular($attachableType));
        if (!class_exists($modelClass)) {
            abort(404, 'Attachable type not found.');
        }
        $attachable = $modelClass::findOrFail($attachableId);

        return view('accounting::attachments.create', compact('attachableType', 'attachableId', 'attachable'));
    }

    /**
     * Store a newly created attachment for a specific attachable entity.
     * @param Request $request
     * @param string $attachableType
     * @param int $attachableId
     * @return RedirectResponse
     */
    public function store(Request $request, string $attachableType, int $attachableId): RedirectResponse
    {
        $validatedData = $request->validate([
            'file' => ['required', 'file', 'mimes:jpeg,png,pdf,doc,docx,xls,xlsx', 'max:10240'], // Max 10MB
        ]);

        $modelClass = 'Modules\\Accounting\\Models\\'. ucfirst(Str::singular($attachableType));
        if (!class_exists($modelClass)) {
            abort(404, 'Attachable type not found.');
        }
        $attachable = $modelClass::findOrFail($attachableId);

        $file = $validatedData['file'];
        $path = $file->store('attachments/'. $attachableType);
        
        $attachable->attachments()->create([
            'filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'path' => $path
        ]);
        
        return redirect()->route('accounting.attachments.index', [$attachableType, $attachableId])
                         ->with('success', 'Attachment uploaded successfully.');
    }

    /**
     * Show the specified attachment.
     * @param Attachment $attachment
     * @return View
     */
    public function show(Attachment $attachment): View
    {
        return view('accounting::attachments.show', compact('attachment'));
    }

    /**
     * Remove the specified attachment from storage.
     * @param Attachment $attachment
     * @return RedirectResponse
     */
    public function destroy(Attachment $attachment): RedirectResponse
    {
        $disk = $this->attachmentDisk($attachment->path);
        Storage::disk($disk)->delete($attachment->path);
        $attachableType = strtolower(class_basename($attachment->attachable_type));
        $attachableId = $attachment->attachable_id;
        $attachment->delete();
        return redirect()->route('accounting.attachments.index', [$attachableType, $attachableId])
                         ->with('success', 'Attachment deleted successfully.');
    }

    /**
     * Download the specified attachment.
     * @param Attachment $attachment
     * @return Response (StreamedResponse from Storage::download())
     */
    public function download(Attachment $attachment): Response
    {
        $disk = $this->attachmentDisk($attachment->path);
        if (!Storage::disk($disk)->exists($attachment->path)) {
            abort(404, 'File not found.');
        }
        return Storage::disk($disk)->download($attachment->path, $attachment->filename);
    }

    /**
     * Resolve which disk an attachment was stored on (public vs default).
     */
    private function attachmentDisk(string $path): string
    {
        if (Storage::disk('public')->exists($path)) {
            return 'public';
        }
        return config('filesystems.default');
    }
}