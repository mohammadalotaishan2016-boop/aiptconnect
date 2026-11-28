<?php

namespace Modules\TradeMarks\Http\Controllers;

use App\Exports\ClientTrademarksExport;
use App\Exports\TradeMarkTicketExport;
use App\Exports\TrademarkActionsTimelineExport;
use App\Models\TradeMarkTicket;
use App\Services\TrademarkActionTimelineService;
use App\Support\IdentityMasker;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Modules\TradeMarks\Exceptions\StatusDeadlineAlreadyCompletedException;
use Modules\TradeMarks\Exceptions\TrademarkUpdateException;
use Modules\TradeMarks\Services\TrademarkApprovalWorkflowService;
use Modules\TradeMarks\Services\TrademarkAuditLogService;
use Modules\TradeMarks\Services\TrademarkAuxiliaryReportService;
use Modules\TradeMarks\Services\TrademarkClientExportService;
use Modules\TradeMarks\Services\TrademarkLitigationRequestService;
use Modules\TradeMarks\Services\TrademarkListingService;
use Modules\TradeMarks\Services\TrademarkPendingListingService;
use Modules\TradeMarks\Services\TrademarkReferenceDataService;
use Modules\TradeMarks\Services\TrademarkRenewalService;
use Modules\TradeMarks\Services\TrademarkReportQueryService;
use Modules\TradeMarks\Services\TrademarkStatusDeadlineService;
use Modules\TradeMarks\Services\TrademarkStoreWorkflowService;
use Modules\TradeMarks\Services\TrademarkTicketCreationService;
use Modules\TradeMarks\Services\TrademarkTicketDataService;
use Modules\TradeMarks\Services\TrademarkTicketDetailsService;
use Modules\TradeMarks\Services\TrademarkTicketFileAccessService;
use Modules\TradeMarks\Services\TrademarkTicketHistoryService;
use Modules\TradeMarks\Services\TrademarkTicketImageService;
use Modules\TradeMarks\Services\TrademarkTicketLifecycleService;
use Modules\TradeMarks\Services\TrademarkTicketUpdateService;
use Modules\TradeMarks\Support\TrademarkAccess;
use App\Models\TrademarkChangeLog;
use App\Models\TrademarkTicketHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TradeMarksController extends Controller
{
  function __construct(
    private TrademarkListingService $listing,
    private TrademarkPendingListingService $pendingListing,
    private TrademarkApprovalWorkflowService $approvals,
    private TrademarkTicketLifecycleService $lifecycle,
    private TrademarkRenewalService $renewals,
    private TrademarkReferenceDataService $referenceData,
    private TrademarkAuxiliaryReportService $auxiliaryReports,
    private TrademarkStoreWorkflowService $storeWorkflow,
    private TrademarkTicketDataService $ticketData,
    private TrademarkTicketCreationService $ticketCreation,
    private TrademarkTicketDetailsService $ticketDetails,
    private TrademarkTicketUpdateService $ticketUpdate,
    private TrademarkTicketImageService $ticketImages,
    private TrademarkStatusDeadlineService $statusDeadlines,
    private TrademarkTicketFileAccessService $ticketFiles,
    private TrademarkTicketHistoryService $ticketHistory,
    private TrademarkAuditLogService $auditLogs,
    private TrademarkReportQueryService $reportQueries,
    private TrademarkClientExportService $clientExports,
    private TrademarkLitigationRequestService $litigationRequests,
    private TrademarkActionTimelineService $actionTimeline
  ) {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:trademark-list', ['only' => ['approved', 'actions_timeline_report', 'actions_timeline_result', 'addRequest', 'getAuditLogs', 'brachedtrademarkstkts', 'brachedtrademarkstkts_view', 'empty', 'folders', 'report', 'request_report', 'tkt_questions', 'trademarkstktspython']]);
        $this->middleware('permission:trademark-exportExcel', ['only' => ['actions_timeline_export_excel', 'actions_timeline_export_pdf', 'clientExportForm', 'clientExportPreview', 'download', 'excel', 'exportClientTrademarks', 'instructionSheetGoodsSearch', 'pdf', 'instructionSheetForm', 'instructionSheetPdf']]);
        $this->middleware('permission:trademark-edit', ['only' => ['fileUploadPost', 'renewals', 'markRenewalDone']]);

    $this->middleware('auth');
    $this->middleware('permission:trademark-list|trademark-create|trademark-edit|trademark-delete', ['only' => ['index', 'show']]);
    $this->middleware('permission:trademark-create', ['only' => ['create', 'store']]);
    $this->middleware('permission:trademark-edit', ['only' => ['edit', 'update']]);
    $this->middleware('permission:trademark-delete', ['only' => ['destroy', 'passeddeadlinetrademarkstkts']]);
    $this->middleware('permission:trademark-approve', ['only' => ['approve', 'reject']]);
    $this->middleware('permission:trademark-verify', ['only' => ['verify', 'unverify']]);
    $this->middleware('permission:trademark-pending-list', ['only' => ['pending']]);
    // Soft delete permissions
    $this->middleware('permission:trademark-trash-list|trademark-approve', ['only' => ['trashed']]);
    $this->middleware('permission:trademark-restore|trademark-approve', ['only' => ['restore']]);
    $this->middleware('permission:trademark-soft-delete|trademark-approve', ['only' => ['softDelete']]);
    $this->middleware('permission:trademark-force-delete', ['only' => ['forceDelete']]);
    // Ticket files permissions (mirror show/edit)
    $this->middleware('permission:trademark-list|trademark-create|trademark-edit|trademark-delete', ['only' => ['filesIndex', 'filesDownload']]);
    $this->middleware('permission:trademark-edit', ['only' => ['filesStore', 'filesDestroy', 'markStatusDeadlineDone']]);
    // Legacy attachment download should be ticket-scoped + view permission
    $this->middleware('permission:trademark-list|trademark-create|trademark-edit|trademark-delete', ['only' => ['historyDownload']]);
  }

  /**
   * Load a non-deleted ticket or 404.
   * View permission is enforced via controller middleware (trademark-list / create / edit / delete);
   * viewing is intentionally not restricted by assignment.
   */
  private function findActiveTicketOrFail(int $ticketId): TradeMarkTicket
  {
    return TradeMarkTicket::whereNull('deleted_at')->findOrFail($ticketId);
  }

  public function index()
  {
    $trademarkstkts = $this->listing->getIndexTickets(
      (int) auth()->id(),
      TrademarkAccess::hasManagerRole(auth()->user()),
      (int) request()->get('page', 1)
    );

    return view('trademarks::trademarkstkts', compact('trademarkstkts'));
  }

  public function approved()
  {
    $trademarkstkts = $this->listing->getApprovedTickets(
      (int) auth()->id(),
      TrademarkAccess::hasManagerRole(auth()->user()),
      (int) request()->get('page', 1)
    );

    return view('trademarks::approved_trademarkstkts', compact('trademarkstkts'));
  }

  /**
   * Display pending trademarks for approval (managers only)
   */
  public function pending()
  {
    try {
      $filterKeys = [
        'id',
        'aiptref',
        'clientref',
        'trademark_name',
        'class',
        'client_id',
        'country_id',
        'procedure_id',
        'client_name',
        'country_name',
        'procedure_name',
        'has_opponent',
        'is_related_to_case',
        'per_page',
      ];
      $filters = [];
      foreach ($filterKeys as $key) {
        $filters[$key] = request()->input($key);
      }

      $viewData = $this->pendingListing->getPage(
        $filters,
        max(1, (int) request()->input('page', 1)),
        request()->has('clear_cache'),
        auth()->user()
      );

      return view('trademarks::tickets.pending', $viewData);
    } catch (\Exception $e) {
      Log::error('Error in pending() method: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
      ]);

      return redirect()->route('trademarkstkts.index')
        ->with('error', 'An error occurred while loading pending trademarks: ' . $e->getMessage());
    }
  }

  /**
   * AJAX client search for the pending filters (Select2).
   */
  public function pendingClientSearch(Request $request)
  {
    $q = trim((string) $request->get('q', ''));
    $limit = min(50, (int) $request->get('limit', 20));
    if ($limit < 1) {
      $limit = 20;
    }

    if ($q === '' || mb_strlen($q) < 2) {
      return response()->json(['results' => []]);
    }

    return response()->json([
      'results' => $this->approvals->searchPendingClients(
        $q,
        $limit,
        IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT)
      ),
    ]);
  }

  /**
   * PATCH a single field on a trademark ticket from the pending page (AJAX).
   *
   * Allowed fields: filing_no, filing_date, renewal_date, procedure_id, methode_id.
   */
  public function patchPendingField(Request $request, $id)
  {
    // Managers/approvers only (route middleware also enforces it).
    if (!auth()->user()->can('trademark-approve')) {
      abort(403, 'Unauthorized');
    }

    $request->validate([
      'field' => 'required|in:filing_no,filing_date,renewal_date,procedure_id,methode_id',
      'value' => 'nullable',
    ]);

    try {
      $result = $this->approvals->updatePendingField((int) $id, (string) $request->input('field'), $request->input('value'));
    } catch (\InvalidArgumentException $exception) {
      return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
    }

    $httpStatus = $result['status'];
    unset($result['status']);

    return response()->json($result, $httpStatus);
  }

  /**
   * Approve a pending trademark (managers only)
   */
  public function approve($id)
  {
    if (!auth()->user()->can('trademark-approve')) {
      abort(403, 'Unauthorized access. You do not have permission to approve trademarks.');
    }

    try {
      $result = $this->approvals->approve((int) $id, (int) auth()->id(), (string) auth()->user()->name);

      if ($error = $this->approvalErrorMessage($result['status'])) {
        return redirect()->back()->with('error', $error);
      }

      return redirect()->back()
        ->with('success', 'Trademark "' . $result['trademark_name'] . '" has been approved successfully by ' . auth()->user()->name . '.');
    } catch (\Exception $e) {
      Log::error('Error approving trademark: ' . $e->getMessage());
      return redirect()->back()->with('error', 'Failed to approve trademark: ' . $e->getMessage());
    }
  }

  /**
   * Reject a pending trademark (managers only) - soft deletes the trademark
   */
  public function reject($id)
  {
    if (!auth()->user()->can('trademark-approve')) {
      abort(403, 'Unauthorized access. You do not have permission to reject trademarks.');
    }

    try {
      $result = $this->approvals->reject((int) $id, (int) auth()->id(), (string) auth()->user()->name);

      if ($error = $this->approvalErrorMessage($result['status'])) {
        return redirect()->back()->with('error', $error);
      }

      return redirect()->back()->with('success', 'Trademark "' . $result['trademark_name'] . '" has been rejected and moved to trash.');
    } catch (\Exception $e) {
      Log::error('Error rejecting trademark: ' . $e->getMessage());
      return redirect()->back()->with('error', 'Failed to reject trademark: ' . $e->getMessage());
    }
  }

  private function approvalErrorMessage(string $status): ?string
  {
    return match ($status) {
      'uninitialized' => 'Approval system not yet initialized. Please run the migration: php artisan migrate',
      'not_found' => 'Trademark not found',
      'not_pending' => 'This trademark is not pending approval',
      default => null,
    };
  }

  /**
   * Display soft-deleted (rejected/trashed) trademarks
   */
  public function trashed()
  {
    try {
      $user = auth()->user();
      if (!TrademarkAccess::isManager($user) && !$user->can('trademark-trash-list')) {
        return redirect()->route('trademarkstkts.index')
          ->with('error', 'You do not have permission to view trashed trademarks.');
      }

      $trademarkstkts = $this->lifecycle->getTrashedTickets(
        (int) request()->get('page', 1),
        request()->has('clear_cache')
      );

      return view('trademarks::tickets.trashed', compact('trademarkstkts'));
    } catch (\Exception $e) {
      Log::error('Error in trashed() method: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
      ]);

      return redirect()->route('trademarkstkts.index')
        ->with('error', 'An error occurred while loading trashed trademarks: ' . $e->getMessage());
    }
  }

  /**
   * Restore a soft-deleted trademark
   */
  public function restore($id)
  {
    if (!auth()->user()->can('trademark-approve') && !auth()->user()->can('trademark-restore')) {
      abort(403, 'Unauthorized access. You do not have permission to restore trademarks.');
    }

    try {
      $result = $this->lifecycle->restore((int) $id, (int) auth()->id(), (string) auth()->user()->name);
      if ($result['status'] === 'not_found') {
        return redirect()->back()->with('error', 'Trashed trademark not found');
      }

      return redirect()->back()->with('success', 'Trademark "' . $result['trademark_name'] . '" has been restored and moved to pending approval.');
    } catch (\Exception $e) {
      Log::error('Error restoring trademark: ' . $e->getMessage());
      return redirect()->back()->with('error', 'Failed to restore trademark: ' . $e->getMessage());
    }
  }

  /**
   * Permanently delete a soft-deleted trademark
   */
  public function forceDelete($id)
  {
    // Only allow user_id == 1 (admin) or users with trademark-force-delete permission
    if (auth()->id() != 1 && !auth()->user()->can('trademark-force-delete')) {
      Log::warning('Unauthorized force delete attempt', [
        'user_id' => auth()->id(),
        'trademark_id' => $id
      ]);
      return redirect()->back()->with('error', 'You do not have permission to permanently delete trademarks.');
    }

    try {
      $result = $this->lifecycle->forceDelete((int) $id, (string) auth()->user()->name);
      if ($result['status'] === 'not_found') {
        return redirect()->back()->with('error', 'Trashed trademark not found');
      }
      return redirect()->back()->with('success', 'Trademark "' . $result['trademark_name'] . '" has been permanently deleted.');
    } catch (\Exception $e) {
      Log::error('Error permanently deleting trademark: ' . $e->getMessage(), [
        'trademark_id' => $id,
        'user_id' => auth()->id(),
        'trace' => $e->getTraceAsString()
      ]);
      return redirect()->back()->with('error', 'An error occurred while permanently deleting the trademark.');
    }
  }

  /**
   * Soft delete a trademark (for non-approved/rejected trademarks)
   */
  public function softDelete($id)
  {
    if (!auth()->user()->can('trademark-approve') && !auth()->user()->can('trademark-soft-delete')) {
      abort(403, 'Unauthorized access. You do not have permission to delete trademarks.');
    }

    try {
      $result = $this->lifecycle->softDelete((int) $id, (int) auth()->id(), (string) auth()->user()->name);
      if ($result['status'] === 'already_trashed') {
        return redirect()->route('trademarkstkts.trashed')
          ->with('warning', 'Trademark "' . $result['trademark_name'] . '" is already in the trash.');
      }
      if ($result['status'] === 'not_found') {
        return redirect()->back()->with('error', 'Trademark not found');
      }
      return redirect()->back()->with('success', 'Trademark "' . $result['trademark_name'] . '" has been moved to trash.');
    } catch (\Exception $e) {
      Log::error('Error soft deleting trademark: ' . $e->getMessage());
      return redirect()->back()->with('error', 'Failed to delete trademark: ' . $e->getMessage());
    }
  }

  public function renewals()
  {
    return view('trademarks::tickets.renewals', $this->renewals->getRenewalDashboardData());
  }

  public function markRenewalDone($id)
  {
    try {
      $marked = $this->renewals->markDone((int) $id, (int) auth()->id(), (string) auth()->user()->name);
      if (!$marked) {
        return redirect()->back()->with('error', 'Trademark not found');
      }

      return redirect()->back()->with('success', 'Renewal marked as done successfully');
    } catch (\Exception $e) {
      Log::error('Error marking renewal as done: ' . $e->getMessage());
      return redirect()->back()->with('error', 'Failed to mark renewal as done');
    }
  }

  function brachedtrademarkstkts_view()
  {
    $data = $this->referenceData->getBreachedReportFilterData();
    Log::info('brachedtrademarkstkts_view/' . auth()->user()->name);
    return view('trademarks::tickets.breached_report', $data);
  }

  function brachedtrademarkstkts(Request $request)
  {
    $items = $this->auxiliaryReports
      ->buildBreachedDeadlinesQuery($request->all())
      ->get();

    return view('trademarks::tickets.trademarkstkts-report-result-deadline', compact('items'));
  }

  public function empty()
  {
    $trademarkstkts = $this->auxiliaryReports
      ->buildTicketsMissingImagesQuery()
      ->paginate(10);

    return view('trademarks::tickets.empty', compact('trademarkstkts'));
  }

  public function create()
  {
    return view('trademarks::tickets.add', $this->referenceData->getCreateFormData());
  }

  /**
   * Store a new trademark; one ticket is created per submitted class.
   */
  public function store(Request $request)
  {
    Log::info('Store function called', [
      'user_id' => auth()->id(),
      'user_name' => auth()->user()->name,
      'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'NOT_SET',
      'request_data' => $request->except(['attach', '_token']),
    ]);

    $request->validate([
      'aiptref' => 'required',
      'clientref' => 'required',
      'Name_TradeMark' => 'required',
      'client' => 'required|exists:clients,id',
      'associate' => 'required|exists:associates,id',
      'procedure' => 'required|exists:procedures,id',
      'methode' => 'required|exists:methodes,id',
      'country' => 'required|exists:countries,id',
      'user' => 'required|exists:users,id',
      'applicant' => 'required|exists:applicants,id',
      'attach' => 'required|image|mimes:jpg,png,jpeg,gif,svg|max:2048',
    ]);

    try {
      $logoDirectory = $this->storeWorkflow->ensureLogoDirectory();
    } catch (\RuntimeException $exception) {
      return redirect()->back()->with('error', $exception->getMessage());
    }

    $creation = $this->ticketCreation->create(
      $request->all(),
      $request->file('attach'),
      $this->ticketData->parseClasses($request->input('class')),
      $logoDirectory,
      auth()->user()
    );
    $failedUploads = $creation['failed_uploads'];
    $classesCount = count($creation['created_ids']);

    if ($failedUploads !== []) {
      $message = "Created {$classesCount} trademark(s), but " . count($failedUploads)
        . ' failed to save images. Check logs for details.';
      Log::warning('Store completed with failures', [
        'total_created' => $classesCount,
        'failed_uploads' => count($failedUploads),
        'failed_ids' => $failedUploads,
      ]);
      return redirect()->route('trademarkstkts.index')->with('warning', $message);
    }

    $this->ticketCreation->logCreated(
      (int) end($creation['created_ids']),
      $creation['last_insert_data']
    );

    $message = $classesCount > 1
      ? "Successfully created {$classesCount} trademarks (one for each class)"
      : 'Trademark created successfully';

    if (!$creation['is_manager']) {
      $message .= '. Your trademark is pending manager approval.';
      $this->approvals->clearPendingCache();
    }

    return redirect()->route('trademarkstkts.index')->with('success', $message);
  }

  public function show($id)
  {
    $trashedTrademark = TradeMarkTicket::onlyTrashed()->find($id);
    if ($trashedTrademark) {
      return redirect()->route('trademarkstkts.trashed')
        ->with('warning', 'Trademark "' . $trashedTrademark->trademark_name . '" has been deleted and is in the trash. You can restore it from here.');
    }

    $this->findActiveTicketOrFail((int) $id);

    $trademarkstkt = $this->ticketDetails
      ->buildTicketDetailsQuery((int) $id)
      ->get();

    $formReferenceData = $this->referenceData->getCreateFormData();
    $relatedViewData = $this->ticketDetails->getRelatedViewData((int) $id, $trademarkstkt[0]);
    $showAuxiliaryData = $this->ticketDetails->getShowAuxiliaryData((int) $id, auth()->user());

    return view('trademarks::tickets.edit', array_merge(
      ['trademarkstkt' => $trademarkstkt],
      array_intersect_key($formReferenceData, array_flip([
        'countries',
        'clients',
        'associates',
        'methodes',
        'procedures',
        'users',
        'applicants',
      ])),
      $relatedViewData,
      $showAuxiliaryData
    ));
  }

  public function markStatusDeadlineDone($id, $deadlineId)
  {
    $ticket = $this->findActiveTicketOrFail((int) $id);
    try {
      $completed = $this->statusDeadlines->completeCurrentStatusDeadline(
        $ticket,
        (int) $deadlineId,
        (int) auth()->id(),
        (string) auth()->user()->name,
        request()->ip(),
        request()->userAgent()
      );
    } catch (StatusDeadlineAlreadyCompletedException $exception) {
      abort(409, $exception->getMessage());
    }

    if (!$completed) {
      return redirect()->route('trademarkstkts.show', $ticket->id)
        ->with('error', 'This status deadline is no longer active.');
    }

    return redirect()->route('trademarkstkts.show', $ticket->id)
      ->with('success', 'Status deadline marked as done.');
  }

  /**
   * List ticket files (JSON for future UI usage)
   */
  public function filesIndex($id)
  {
    $ticket = $this->findActiveTicketOrFail((int) $id);

    if (!$this->ticketFiles->isEnabled()) {
      return response()->json([
        'success' => false,
        'message' => 'Ticket documents feature is not enabled (migration not applied).',
      ], 503);
    }

    $files = $this->ticketFiles
      ->visibleFiles($ticket, auth()->user(), (int) auth()->id())
      ->map(fn ($f) => [
        'id' => $f->id,
        'original_name' => $f->original_name,
        'mime_type' => $f->mime_type,
        'size_bytes' => $f->size_bytes,
        'uploaded_by' => $f->uploaded_by,
        'created_at' => $f->created_at,
        'visibility' => $f->visibility,
      ]);

    return response()->json([
      'success' => true,
      'ticket_id' => $ticket->id,
      'files' => $files,
    ]);
  }

  /**
   * Upload a file into the secure ticket library
   */
  public function filesStore(Request $request, $id)
  {
    $ticket = $this->findActiveTicketOrFail((int) $id);

    if (!$this->ticketFiles->isEnabled()) {
      return redirect()->back()->with('error', 'Ticket documents feature is not enabled yet (migration not applied).');
    }

    $validated = $request->validate([
      'file' => 'required|file|max:10240|mimes:pdf,xlsx,csv,docx,doc,png,jpg,jpeg',
      'note' => 'nullable|string|max:250',
      'visibility' => 'required|in:ticket,private,roles,users',
      'allowed_role_ids' => 'nullable|array',
      'allowed_role_ids.*' => 'integer',
      'allowed_user_ids' => 'nullable|array',
      'allowed_user_ids.*' => 'integer',
    ]);

    // Enforce ACL inputs
    if ($validated['visibility'] === 'roles' && empty($validated['allowed_role_ids'])) {
      return redirect()->back()->with('error', 'Please select at least one role for this file.');
    }
    if ($validated['visibility'] === 'users' && empty($validated['allowed_user_ids'])) {
      return redirect()->back()->with('error', 'Please select at least one user for this file.');
    }

    $this->ticketFiles->storeFile($ticket, $request->file('file'), $validated, (int) auth()->id());

    return redirect()->back()->with('success', 'File uploaded successfully');
  }

  /**
   * Secure download for a ticket file
   */
  public function filesDownload($id, $fileId)
  {
    $ticket = $this->findActiveTicketOrFail((int) $id);

    if (!$this->ticketFiles->isEnabled()) {
      abort(503, 'Ticket documents feature is not enabled (migration not applied).');
    }

    $file = $this->ticketFiles->findFile((int) $ticket->id, (int) $fileId);

    if (!$this->ticketFiles->canAccess($file, auth()->user(), (int) auth()->id())) {
      abort(403, 'Unauthorized access to this file.');
    }

    if (!Storage::disk('local')->exists($file->stored_path)) {
      Log::warning('Trademark file missing on disk', [
        'ticket_id' => $ticket->id,
        'file_id' => $file->id,
        'stored_path' => $file->stored_path,
      ]);
      abort(404, 'File not found');
    }

    return Storage::disk('local')->download($file->stored_path, $file->original_name);
  }

  /**
   * Delete a ticket file (soft delete record + remove from disk)
   */
  public function filesDestroy($id, $fileId)
  {
    $ticket = $this->findActiveTicketOrFail((int) $id);

    if (!$this->ticketFiles->isEnabled()) {
      return redirect()->back()->with('error', 'Ticket documents feature is not enabled yet (migration not applied).');
    }

    $file = $this->ticketFiles->findFile((int) $ticket->id, (int) $fileId);

    // Delete permission: managers OR uploader
    if (!$this->ticketFiles->isManager(auth()->user()) && (int) $file->uploaded_by !== (int) auth()->id()) {
      abort(403, 'Only the uploader or a manager can delete this file.');
    }

    $this->ticketFiles->deleteFile($ticket, $file, (int) auth()->id());

    return redirect()->back()->with('success', 'File deleted successfully');
  }

  /**
   * Get audit logs for a trademark via AJAX (from trademark_change_logs)
   */
  public function getAuditLogs($id)
  {
    try {
      $formattedLogs = $this->auditLogs->getFormattedLogs((int) $id);

      return response()->json([
        'success' => true,
        'logs' => $formattedLogs,
        'total' => count($formattedLogs)
      ]);
    } catch (\Exception $e) {
      Log::error('Error fetching trademark change logs: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'logs' => [],
        'message' => 'Error loading change logs: ' . $e->getMessage()
      ]);
    }
  }

  /**
   * Update the ticket from the edit form, or add a comment/attachment to its history.
   */
  public function update(Request $request, $id)
  {
    if ($request->hasFile('attach') || !is_null($request->comment)) {
      $this->fileUploadPost($request, $id);
      return redirect()->back()
        ->with('success', 'Attachment created successfully')
        ->withFragment('attachments-comments');
    }

    $request->validate([
      'client' => 'exists:clients,id',
      'associate' => 'exists:associates,id',
      'procedure' => 'nullable|exists:procedures,id',
      'methode' => 'nullable|exists:methodes,id',
      'applicant' => 'exists:applicants,id',
      'country' => 'exists:countries,id',
      'assigned' => 'exists:users,id',
      'received_date' => 'required|date'
    ]);
    $validatedStatusDates = $request->validate([
      'status_dates' => 'sometimes|array',
      'status_dates.*' => 'nullable|date_format:Y-m-d',
    ])['status_dates'] ?? [];
    // An empty Status Date field keeps the current date.
    $validatedStatusDates = array_filter($validatedStatusDates, fn ($date) => $date !== null);
    $request->validate([
      'status_deadline_id' => 'nullable|integer',
      'status_deadline_date' => 'nullable|date',
      'status_deadline_done' => 'nullable|in:1',
      'status_change_confirmed' => 'nullable|in:1',
    ]);

    try {
      $result = $this->ticketUpdate->update(
        (int) $id,
        $request->all(),
        $validatedStatusDates,
        (int) auth()->id(),
        (string) auth()->user()->name,
        $request->ip(),
        $request->userAgent()
      );
    } catch (TrademarkUpdateException $exception) {
      return redirect()->back()->withInput()->with('error', $exception->getMessage());
    }

    if ($request->hasFile('image') && empty($result['details_locked'])) {
      $imageError = $this->ticketImages->updateLogo(
        (int) $id,
        $request->file('image'),
        $result['old_img_path'],
        $this->storeWorkflow->ensureLogoDirectory()
      );
      if ($imageError !== null) {
        return redirect()->back()->with('error', $imageError);
      }
    }

    Log::info(json_encode($request->all()) . '/' . auth()->user()->name);

    $toDetails = fn () => redirect()->route('trademarkstkts.show', $id)->withFragment('details');

    if ($result['status_change_not_confirmed']) {
      return $toDetails()->with('info', 'The status was not changed because the change was not confirmed.');
    }

    if ($result['status_changed']) {
      return $toDetails()->with('success', 'Trademark status updated successfully.');
    }

    if ($request->filled('status_deadline_date') || $request->input('status_deadline_done') === '1') {
      return $toDetails()->with('success', 'Status deadline updated successfully.');
    }

    if (!empty($validatedStatusDates)) {
      return $toDetails()->with('success', 'Status action dates updated successfully.');
    }

    return redirect()->route('trademarkstkts.index')->with('success', 'action done successfully');
  }

  private function fileUploadPost(Request $request, $id)
  {
    $request->validate([
      'comment' => 'required|max:500',
      'attach' => ($request->hasFile('attach') ? 'required|' : '') . 'mimes:pdf,xlsx,csv,docx,doc',
    ]);

    $ticket = $this->findActiveTicketOrFail((int) $id);

    if ($request->hasFile('attach')) {
      $this->ticketHistory->addAttachment($ticket, $request->file('attach'), $request->comment, (int) auth()->id());
    } else {
      $this->ticketHistory->addComment((int) $id, $request->comment, (int) auth()->id());
    }

    Log::info(json_encode($request->all()) . '/' . auth()->user()->name);
  }

  public function destroy($id)
  {
    // Only allow user_id == 1 to delete trademarks
    if (auth()->id() != 1) {
      Log::warning('Unauthorized delete attempt', [
        'user_id' => auth()->id(),
        'trademark_id' => $id
      ]);
      return redirect()->back()->with('error', 'You do not have permission to delete trademarks.');
    }

    try {
      $trademarkName = $this->lifecycle->deleteTicket((int) $id, (int) auth()->id(), (string) auth()->user()->name);

      return redirect()->route('trademarkstkts.index')->with('success', 'Trademark "' . $trademarkName . '" has been deleted successfully.');
    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
      Log::error('Trademark not found for deletion', [
        'trademark_id' => $id,
        'user_id' => auth()->id()
      ]);
      return redirect()->back()->with('error', 'Trademark not found.');
    } catch (\Exception $e) {
      Log::error('Error deleting trademark: ' . $e->getMessage(), [
        'trademark_id' => $id,
        'user_id' => auth()->id(),
        'trace' => $e->getTraceAsString()
      ]);
      return redirect()->back()->with('error', 'An error occurred while deleting the trademark. Please try again.');
    }
  }

  function request_report(Request $request)
  {
    $data = $this->referenceData->getReportFilterData();
    Log::info(json_encode($request->all()) . '/' . auth()->user()->name);

    return view('trademarks::trademarkstkts-report', $data);
  }

  /**
   * Dedicated page for Procedures / Actions Timeline reporting
   * (audit-based actions + action date range)
   */
  function actions_timeline_report(Request $request)
  {
    $data = $this->referenceData->getReportFilterData();
    Log::info('actions_timeline_report/' . auth()->user()->name);

    return view('trademarks::actions-timeline-report', $data);
  }

  /**
   * Actions timeline results (built from trademark_change_logs)
   * This is different from the general trademark report: it returns the ACTION EVENTS.
   */
  public function actions_timeline_result(Request $request)
  {
    [$from, $to] = $this->reportQueries->resolveActionsDateRange($request->all());
    $selectedColumns = $this->reportQueries->parseSelectedColumns($request->input('selected_columns'));

    $events = $this->reportQueries
      ->buildActionsTimelineRowsQuery($request->all(), $from, $to, true)
      ->paginate(25)
      ->appends($request->query());

    return view('trademarks::actions-timeline-report-result', compact(
      'events',
      'from',
      'to',
      'selectedColumns'
    ));
  }

  public function actions_timeline_export_excel(Request $request)
  {
    [$from, $to] = $this->reportQueries->resolveActionsDateRange($request->all());
    $selectedColumns = $this->reportQueries->parseSelectedColumns($request->input('selected_columns'));

    $rows = $this->reportQueries
      ->buildActionsTimelineRowsQuery($request->all(), $from, $to)
      ->get();

    return Excel::download(
      new TrademarkActionsTimelineExport(collect($rows), $selectedColumns),
      'tm_actions_timeline_' . $from . '_to_' . $to . '.xlsx'
    );
  }

  public function actions_timeline_export_pdf(Request $request)
  {
    [$from, $to] = $this->reportQueries->resolveActionsDateRange($request->all());
    $selectedColumns = $this->reportQueries->parseSelectedColumns($request->input('selected_columns'));

    $events = $this->reportQueries
      ->buildActionsTimelineRowsQuery($request->all(), $from, $to)
      ->get();

    $pdf = Pdf::loadView('trademarks::actions-timeline-report-pdf', [
      'events' => $events,
      'from' => $from,
      'to' => $to,
      'selectedColumns' => $selectedColumns,
    ])->setPaper('a3', 'landscape');

    return $pdf->download('tm_actions_timeline_' . $from . '_to_' . $to . '.pdf');
  }

  private function renderTrademarkReportResults(Request $request, $query)
  {
    $count = (clone $query)->count('trade_mark_tickets.id');
    $ids = (clone $query)->select('trade_mark_tickets.id as id')->get();
    $paginatedItems = $query->paginate(5)->appends($request->query());

    $countries = $request->input('countries') != 0
      ? $this->referenceData->countryName((int) $request->input('countries'))
      : null;

    Log::info(json_encode($request->all()) . '/' . auth()->user()->name);

    $actionsTimelineMap = $request->boolean('include_actions_timeline')
      ? $this->actionTimeline->buildForTickets($paginatedItems->pluck('id')->all())
      : [];

    $selectedColumns = $this->reportQueries->parseSelectedColumns($request->input('selected_columns'));

    return view('trademarks::trademarkstkts-report-result-query', compact(
      'paginatedItems',
      'countries',
      'count',
      'ids',
      'actionsTimelineMap',
      'selectedColumns'
    ))->with('i', ($request->input('page', 1) - 1) * 5);
  }

  function report(Request $request)
  {
    $hasSearch = !is_null($request->search) && $request->search !== '';
    $hasFilterParams = $request->hasAny([
      'procedures',
      'countries',
      'methodes',
      'associates',
      'clients',
      'users',
      'applicant',
      'approval_status',
      'type',
    ]) || ($request->filled('actions_from') && $request->filled('actions_to'));

    if ($hasSearch && !$hasFilterParams) {
      return null;
    }

    $query = $this->reportQueries->buildTrademarkReportBaseQuery();
    $this->reportQueries->applyTrademarkReportFilters($query, $request->all(), !$hasSearch);

    return $this->renderTrademarkReportResults($request, $query);
  }

  public function excel(Request $request)
  {
    try {
      Log::info('[EXCEL_EXPORT] ' . json_encode($request->only(['selected_columns'])) . '/' . auth()->user()->name);

      if (!$request->has('fname') || !is_array($request->fname) || empty($request->fname)) {
        return redirect()->back()->with('error', 'No trademark tickets selected for export.');
      }

      $colsList = is_array($request->selected_columns) ? $request->selected_columns : [];

      return Excel::download(new TradeMarkTicketExport($request->fname, $colsList), 'Download_TradeMarks_' . date('Y-m-d_H-i-s') . '.xlsx');
    } catch (\Exception $e) {
      Log::error('TradeMarksController: Excel error - ' . $e->getMessage());
      return redirect()->back()->with('error', 'Excel error: ' . $e->getMessage());
    }
  }

  public function pdf(Request $request)
  {
    try {
      Log::info('[PDF_EXPORT] ' . json_encode($request->only(['selected_columns'])) . '/' . auth()->user()->name);

      if (!$request->has('fname') || !is_array($request->fname) || empty($request->fname)) {
        return redirect()->back()->with('error', 'No trademark tickets selected for PDF export.');
      }

      $maxRecords = 500;
      $trademarkstkts = $this->reportQueries->attachLogoPaths(
        $this->reportQueries
          ->buildPdfExportQuery(array_slice($request->fname, 0, $maxRecords))
          ->get()
      );

      $pdf = Pdf::loadView('trademarks::trademarkstkts-report-pdf', [
        'trademarkstkts' => $trademarkstkts,
        'countries' => $request->cntry,
        'count' => $request->cont,
        'selectedColumns' => $this->reportQueries->parseSelectedColumns($request->input('selected_columns', '')),
      ])->setPaper('a4', 'landscape')
        ->setWarnings(false)
        ->setOption('isRemoteEnabled', true)
        ->setOption('chroot', [
          realpath(base_path()) ?: base_path(),
          public_path(),
          '/home/aipter5/public_html',
          '/home/aipter5/public_html/public',
          '/home/aipter5/public_html/public/TradeMarksLogo',
        ]);

      return $pdf->download('Trademark_Report_' . date('Y-m-d_H-i-s') . '.pdf');
    } catch (\Exception $e) {
      Log::error('TradeMarksController: PDF error - ' . $e->getMessage());
      return redirect()->back()->with('error', 'PDF error: ' . $e->getMessage());
    }
  }

  function trademarkstktspython(Request $request)
  {
    $path = $request->query('path');

    if (empty($path)) {
      Log::warning('trademarkstktspython called without path parameter by user: ' . auth()->user()->name);
      return redirect()->route('trademarkstkts.index')->with('error', 'Invalid path parameter');
    }

    $segments = explode('/', $path);

    // The image name is the third path segment
    if (empty($segments[2])) {
      Log::warning('trademarkstktspython called with invalid path format: ' . $path . ' by user: ' . auth()->user()->name);
      return redirect()->route('trademarkstkts.index')->with('error', 'Invalid path format');
    }

    $ticketId = $this->listing->findTicketIdByImagePath($segments[2]);
    Log::info(json_encode($request->all()) . '/' . auth()->user()->name);

    if ($ticketId !== null) {
      return redirect()->route('trademarkstkts.show', $ticketId)->with('success2', 'check the trademark');
    }

    return redirect()->route('trademarkstkts.index')->with('success', 'no trademark found');
  }

  function addRequest($id)
  {
    if (auth()->user()->department_id != 8) {
      return abort(401);
    }

    $caseId = $this->litigationRequests->createCaseForTicket((int) $id, (int) auth()->id());
    Log::info(json_encode('add request') . '/' . auth()->user()->name);

    return redirect()->route('litigation.cases.edit', ['id' => $caseId]);
  }

  function passeddeadlinetrademarkstkts($id)
  {
    $this->ticketHistory->dismissBreachedNotification((int) $id, (int) auth()->id());

    Log::info(('passeddeadlinetrademarkstkts' . $id) . '/' . auth()->user()->name);
    return redirect()->route('trademarkstkts.brachedtrademarkstkts')->with('success', 'notification set as done by ' . auth()->user()->name);
  }

  function download(Request $request)
  {
    $id = $request->query('id');
    // Legacy endpoint (kept for backward compatibility) - harden against traversal
    $safeName = basename((string) $id);
    if ($safeName === '' || $safeName !== (string) $id) {
      abort(400, 'Invalid file name');
    }
    $pathToFile = public_path('Public/TM_files/' . $safeName);
    if (file_exists($pathToFile)) {
      return response()->download($pathToFile, 'TM File');
    }

    return response()->json(['error' => 'File not found'], 404);
  }

  /**
   * Secure download for legacy history attachments (ticket-scoped)
   */
  public function historyDownload($id, $historyId)
  {
    $ticket = $this->findActiveTicketOrFail((int) $id);
    $history = $this->ticketHistory->findTicketEntry((int) $ticket->id, (int) $historyId);

    if (empty($history->file_path)) {
      abort(404, 'Attachment not found');
    }

    $fileRef = (string) $history->file_path;

    // New behavior: if file_path is a storage path, download from Storage.
    if (str_contains($fileRef, '/')) {
      if (!Storage::disk('local')->exists($fileRef)) {
        abort(404, 'File not found');
      }
      return Storage::disk('local')->download($fileRef, basename($fileRef));
    }

    // Backward compatibility: old public folder filenames
    $safeName = basename($fileRef);
    if ($safeName === '' || $safeName !== $fileRef) {
      abort(400, 'Invalid attachment name');
    }
    $pathToFile = public_path('Public/TM_files/' . $safeName);
    if (!file_exists($pathToFile)) {
      abort(404, 'File not found');
    }
    return response()->download($pathToFile, $safeName);
  }

  function folders($id)
  {
    $filePath = '\\\\172.16.0.2\\Tarek';

    if (file_exists($filePath)) {
      header('Content-Type: application/octet-stream');
      header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
      readfile($filePath);
      exit;
    } else {
      echo "File not found.";
    }
    return redirect()->back();
  }

  public function fetchCurrencies()
  {
    $response = Http::get('https://open.er-api.com/v6/latest/USD');

    if ($response->successful()) {
      $json = $response->json();

      if (isset($json['rates'])) {
        return response()->json([
          'success' => true,
          'base' => 'USD',
          'rates' => $json['rates']
        ]);
      }
    }

    return response()->json([
      'error' => 'Failed to fetch rates',
      'details' => $response->body()
    ], 500);
  }

  /**
   * Show the form for client trademark export
   */
  public function clientExportForm()
  {
    try {
      $clients = $this->clientExports
        ->buildClientsQuery()
        ->get(['id', 'client_name', 'code']);

      Log::info('TradeMarksController: Client export form accessed', [
        'user_id' => auth()->id(),
        'user_name' => auth()->user()->name
      ]);

      return view('trademarks::tickets.client-export-form', compact('clients'));
    } catch (\Exception $e) {
      Log::error('TradeMarksController: Error loading client export form', [
        'error' => $e->getMessage(),
        'user_id' => auth()->id()
      ]);
      return redirect()->back()->with('error', 'Error loading export form. Please try again.');
    }
  }

  /**
   * Show preview with trademark selection checkboxes
   */
  public function clientExportPreview(Request $request)
  {
    try {
      $request->validate([
        'client_id' => 'required|exists:clients,id',
        'start_date' => 'required|date',
        'end_date' => 'required|date|after_or_equal:start_date'
      ]);

      $client = $this->clientExports
        ->buildClientQuery((int) $request->client_id)
        ->first();

      if (!$client) {
        return redirect()->back()->with('error', 'Client not found.');
      }

      $trademarks = $this->clientExports
        ->buildTrademarkPreviewQuery((int) $request->client_id, $request->start_date, $request->end_date)
        ->get();

      // Calculate text color for each status based on background color
      foreach ($trademarks as $trademark) {
        if ($trademark->status_color) {
          $trademark->text_color = $this->clientExports->contrastColor($trademark->status_color);
        }
      }

      Log::info('TradeMarksController: Client export preview accessed', [
        'client_id' => $request->client_id,
        'client_name' => $client->client_name,
        'start_date' => $request->start_date,
        'end_date' => $request->end_date,
        'trademarks_count' => $trademarks->count(),
        'user_id' => auth()->id(),
        'user_name' => auth()->user()->name
      ]);

      return view('trademarks::tickets.client-export-preview', [
        'client' => $client,
        'trademarks' => $trademarks,
        'start_date' => $request->start_date,
        'end_date' => $request->end_date
      ]);
    } catch (\Illuminate\Validation\ValidationException $e) {
      return redirect()->back()
        ->withErrors($e->validator)
        ->withInput();
    } catch (\Exception $e) {
      Log::error('TradeMarksController: Error loading client export preview', [
        'error' => $e->getMessage(),
        'client_id' => $request->client_id ?? 'N/A',
        'user_id' => auth()->id()
      ]);
      return redirect()->back()->with('error', 'Error loading preview. Please try again.');
    }
  }

  /**
   * Export client trademarks to Excel with dynamic column selection
   */
  public function exportClientTrademarks(Request $request)
  {
    try {
      $exportAll = $request->has('export_all') && $request->export_all == '1';

      $rules = [
        'client_id' => 'required|exists:clients,id',
        'columns' => 'required|array|min:1',
        'columns.*' => 'required|string',
        'sort_by' => 'required|in:received_date,creation_date,filing_date,renewal_date',
        'sort_direction' => 'required|in:asc,desc'
      ];

      // Only require dates if "export all" is not checked
      if (!$exportAll) {
        $rules['start_date'] = 'required|date';
        $rules['end_date'] = 'required|date|after_or_equal:start_date';
      }

      $request->validate($rules);

      $client = $this->clientExports
        ->buildClientQuery((int) $request->client_id)
        ->first();

      if (!$client) {
        return redirect()->back()->with('error', 'Client not found.');
      }

      $selectedColumns = $request->columns;
      $sortBy = $request->sort_by;
      $sortDirection = $request->sort_direction;

      $clientLabel = IdentityMasker::client($client->client_name, $client->code ?? null, $client->id);

      Log::info('TradeMarksController: Exporting client trademarks with selected columns', [
        'client_id' => $request->client_id,
        'client_label' => $clientLabel,
        'export_all' => $exportAll,
        'filter_by_field' => $sortBy,
        'start_date' => $exportAll ? 'N/A (All records)' : $request->start_date,
        'end_date' => $exportAll ? 'N/A (All records)' : $request->end_date,
        'selected_columns' => $selectedColumns,
        'columns_count' => count($selectedColumns),
        'sort_by' => $sortBy,
        'sort_direction' => $sortDirection,
        'user_id' => auth()->id(),
        'user_name' => auth()->user()->name
      ]);

      $filename = 'Trademarks_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $clientLabel) . '_' . date('Y-m-d_H-i-s') . '.xlsx';

      return Excel::download(
        new ClientTrademarksExport(
          $request->client_id,
          $clientLabel,
          $exportAll ? null : $request->start_date,
          $exportAll ? null : $request->end_date,
          $selectedColumns,
          $sortBy,
          $sortDirection,
          $exportAll
        ),
        $filename
      );
    } catch (\Illuminate\Validation\ValidationException $e) {
      return redirect()->back()
        ->withErrors($e->validator)
        ->withInput();
    } catch (\Exception $e) {
      Log::error('TradeMarksController: Error exporting client trademarks', [
        'error' => $e->getMessage(),
        'client_id' => $request->client_id ?? 'N/A',
        'user_id' => auth()->id()
      ]);

      return redirect()->back()->with('error', 'An error occurred while generating the Excel file. Please try again or contact support.');
    }
  }

  /**
   * Stamp a trademark with the Verified label, recording who did it.
   */
  public function verify($id)
  {
    return $this->setVerifiedLabel((int) $id, true);
  }

  /**
   * Remove the Verified label from a trademark.
   */
  public function unverify($id)
  {
    return $this->setVerifiedLabel((int) $id, false);
  }

  private function setVerifiedLabel(int $id, bool $verified)
  {
    if (!Schema::hasColumn('trade_mark_tickets', 'verified_at')) {
      return redirect()->back()->with('error', 'Verification is not available yet. Run the trademark verification migration.');
    }

    $trademark = TradeMarkTicket::whereNull('deleted_at')->find($id);
    if (!$trademark) {
      return redirect()->back()->with('error', 'Trademark not found');
    }

    $wasVerified = !empty($trademark->verified_at);
    if ($verified && $wasVerified) {
      return redirect()->back()->with('success', 'This trademark is already verified.');
    }
    if (!$verified && !$wasVerified) {
      return redirect()->back()->with('success', 'This trademark is not verified.');
    }

    $verifierName = auth()->user()->name;
    $trademark->update([
      'verified_by' => $verified ? auth()->id() : null,
      'verified_at' => $verified ? now() : null,
    ]);

    TrademarkTicketHistory::create([
      'type' => $verified ? 'verified' : 'unverified',
      'comment' => $verified
        ? 'Trademark verified by ' . $verifierName
        : 'Verified label removed by ' . $verifierName,
      'status' => $verified ? 'verified' : 'unverified',
      'related_TKT' => $id,
      'added_by' => auth()->id(),
      'created_at' => now(),
    ]);

    try {
      TrademarkChangeLog::create([
        'trademark_id' => $id,
        'changed_by' => auth()->id(),
        'action' => $verified ? 'verified' : 'unverified',
        'field_name' => 'verified_at',
        'old_value' => $wasVerified ? 'verified' : null,
        'new_value' => $verified ? 'verified' : null,
        'notes' => $verified
          ? 'Verified label set by ' . $verifierName
          : 'Verified label removed by ' . $verifierName,
      ]);
    } catch (\Throwable $e) {
      Log::warning('Could not write trademark verification change log: ' . $e->getMessage());
    }

    $this->listing->forgetListCache((int) auth()->id(), (int) ($trademark->added_by ?? 0));
    $this->pendingListing->forgetListCache();

    $name = $trademark->trademark_name ?: ('ID: ' . $id);

    return redirect()->back()->with(
      'success',
      $verified
        ? 'Trademark "' . $name . '" is verified by ' . $verifierName . '.'
        : 'Verified label removed from "' . $name . '".'
    );
  }

  private function assertTicketAccessOrAbort(int $ticketId): TradeMarkTicket
  {
    return $this->findActiveTicketOrFail($ticketId);
  }

  /**
   * Show Instruction Sheet Trademark Filing form (prompt for missing fields).
   */
  public function instructionSheetForm($id)
  {
    $this->assertTicketAccessOrAbort((int) $id);

    $ticket = DB::table('trade_mark_tickets')
      ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
      ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
      ->leftJoin('countries as applicant_countries', 'applicant_countries.id', '=', 'applicants.country_id')
      ->where('trade_mark_tickets.id', (int) $id)
      ->whereNull('trade_mark_tickets.deleted_at')
      ->select(
        'trade_mark_tickets.*',
        'countries.country_name',
        'applicants.name as applicant_name',
        'applicant_countries.country_name as applicant_nationality'
      )
      ->first();

    if (!$ticket) {
      return redirect()->route('trademarkstkts.index')->with('error', 'Trademark not found.');
    }

    $classes = $this->parseTrademarkClasses($ticket->class);
    $isMulticlass = count($classes) > 1
      || stripos((string) $ticket->aiptref, ' to ') !== false;

    $sheetDate = Carbon::now();
    $logoUrl = $this->resolveTrademarkLogoPublicUrl($ticket->img_paths);
    $goodsSearchUrl = route('trademarkstkts.instruction-sheet.goods-search');
    $sheetTypes = config('trademarks.instruction_sheet.types', []);

    $selectedGoods = [];
    $oldGoods = old('goods', []);
    foreach ($classes as $class) {
      $classKey = (string) $class;
      $ids = data_get($oldGoods, $classKey . '.product_ids', []);
      if (!is_array($ids)) {
        $ids = [];
      }
      $ids = array_values(array_filter(array_map('intval', $ids)));
      $selectedGoods[$classKey] = empty($ids)
        ? collect()
        : DB::table('products_recognisers')->whereIn('id', $ids)->get();
    }

    return view('trademarks::tickets.instruction-sheet-form', compact(
      'ticket',
      'classes',
      'isMulticlass',
      'sheetDate',
      'logoUrl',
      'goodsSearchUrl',
      'selectedGoods',
      'sheetTypes'
    ));
  }

  /**
   * AJAX Select2 search for Nice goods/services (products_recognisers) by class.
   * Falls back to nice_classifications examples when no products match.
   */
  public function instructionSheetGoodsSearch(Request $request)
  {
    $classNumber = (int) $request->input('class');
    $term = trim((string) $request->input('q', $request->input('term', '')));
    $page = max(1, (int) $request->input('page', 1));
    $perPage = 30;

    if ($classNumber < 1 || $classNumber > 45) {
      return response()->json(['results' => [], 'pagination' => ['more' => false]]);
    }

    $query = DB::table('products_recognisers')
      ->where('class', $classNumber)
      ->select('id', 'en_name', 'ar_name', 'class', 'product_number');

    if ($term !== '') {
      $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $term) . '%';
      $query->where(function ($q) use ($like) {
        $q->where('en_name', 'like', $like)
          ->orWhere('ar_name', 'like', $like)
          ->orWhere('product_number', 'like', $like);
      });
    }

    $total = (clone $query)->count();
    $rows = $query->orderBy('en_name')
      ->offset(($page - 1) * $perPage)
      ->limit($perPage)
      ->get();

    $results = $rows->map(function ($row) {
      $text = $row->en_name;
      if (!empty($row->ar_name)) {
        $text .= ' — ' . $row->ar_name;
      }

      return [
        'id' => (int) $row->id,
        'text' => $text,
        'en_name' => $row->en_name,
        'ar_name' => $row->ar_name,
        'source' => 'product',
      ];
    })->values();

    if ($results->isEmpty() && $page === 1) {
      $nice = DB::table('nice_classifications')
        ->where('class_number', $classNumber)
        ->where('is_active', 1)
        ->where(function ($q) {
          $q->whereNull('country_id')->orWhere('language', 'en');
        })
        ->orderByRaw('country_id IS NOT NULL')
        ->orderBy('language')
        ->first();

      if ($nice && !empty($nice->examples)) {
        $examples = array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $nice->examples) ?: [])));
        if ($term !== '') {
          $examples = array_values(array_filter($examples, function ($ex) use ($term) {
            return stripos($ex, $term) !== false;
          }));
        }
        foreach (array_slice($examples, 0, $perPage) as $ex) {
          $results->push([
            'id' => 'niceex:' . $classNumber . ':' . md5(mb_strtolower($ex)),
            'text' => $ex,
            'en_name' => $ex,
            'ar_name' => '',
            'source' => 'nice_example',
          ]);
        }
      }

      if ($nice && ($term === '' || stripos($nice->title . ' ' . $nice->description, $term) !== false)) {
        $results->prepend([
          'id' => 'niceclass:' . $nice->id,
          'text' => 'Class ' . $classNumber . ': ' . $nice->title,
          'en_name' => $nice->description ?: $nice->title,
          'ar_name' => '',
          'source' => 'nice_class',
        ]);
      }
    }

    return response()->json([
      'results' => $results,
      'pagination' => [
        'more' => ($page * $perPage) < $total,
      ],
    ]);
  }

  /**
   * Generate Instruction Sheet Trademark Filing PDF from prompted + ticket data.
   */
  public function instructionSheetPdf(Request $request, $id)
  {
    $this->assertTicketAccessOrAbort((int) $id);

    $ticket = DB::table('trade_mark_tickets')
      ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
      ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
      ->leftJoin('countries as applicant_countries', 'applicant_countries.id', '=', 'applicants.country_id')
      ->where('trade_mark_tickets.id', (int) $id)
      ->whereNull('trade_mark_tickets.deleted_at')
      ->select(
        'trade_mark_tickets.*',
        'countries.country_name',
        'applicants.name as applicant_name',
        'applicant_countries.country_name as applicant_nationality'
      )
      ->first();

    if (!$ticket) {
      return redirect()->route('trademarkstkts.index')->with('error', 'Trademark not found.');
    }

    $classes = $this->parseTrademarkClasses($ticket->class);
    if (empty($classes)) {
      $classes = [''];
    }

    $sheetTypes = config('trademarks.instruction_sheet.types', []);
    $typeKeys = array_keys($sheetTypes);

    $request->validate([
      'sheet_type' => 'required|in:' . implode(',', $typeKeys ?: ['filing']),
      'notes' => 'nullable|string|max:10000',
      'register_no' => 'nullable|string|max:255',
      'tm_description' => 'nullable|string|max:500',
      'priority_claim' => 'nullable|in:YES,NO',
      'color_claim' => 'nullable|in:YES,NO',
      'applicant_address' => 'nullable|string|max:2000',
      'applicant_address_ar' => 'nullable|string|max:2000',
      'applicant_name_ar' => 'nullable|string|max:500',
      'applicant_nationality' => 'nullable|string|max:255',
      'applicant_type' => 'nullable|string|max:255',
      'is_multiclass' => 'nullable|boolean',
      'goods' => 'nullable|array',
      'goods.*.product_ids' => 'nullable|array',
      'goods.*.product_ids.*' => 'nullable|string|max:120',
      'goods.*.english' => 'nullable|string|max:10000',
      'goods.*.arabic' => 'nullable|string|max:10000',
      'renewal_deadline' => 'nullable|date',
      'prepared_by' => 'nullable|string|max:255',
      'old_address' => 'required_if:sheet_type,change_of_address|nullable|string|max:2000',
      'new_address' => 'required_if:sheet_type,change_of_address|nullable|string|max:2000',
    ]);

    $sheetType = $request->input('sheet_type', 'filing');
    $typeMeta = $sheetTypes[$sheetType] ?? ($sheetTypes['filing'] ?? [
      'label' => 'Trademark Filing',
      'pdf_title' => 'Instruction Sheet TRADEMARK FILING',
      'pdf_subtitle' => null,
    ]);

    $sheetDate = Carbon::now();
    $isMulticlass = $request->boolean('is_multiclass')
      || count($classes) > 1
      || stripos((string) $ticket->aiptref, ' to ') !== false;

    $goodsByClass = [];
    if ($sheetType === 'filing') {
      foreach ($classes as $class) {
        $key = (string) $class;
        $resolved = $this->resolveInstructionSheetGoods(
          $class,
          (array) data_get($request->input('goods'), $key . '.product_ids', []),
          trim((string) data_get($request->input('goods'), $key . '.english', '')),
          trim((string) data_get($request->input('goods'), $key . '.arabic', ''))
        );

        $goodsByClass[$key] = [
          'class' => $class,
          'english' => $resolved['english'],
          'arabic' => $resolved['arabic'],
        ];
      }
    }

    $logoPath = $this->resolveTrademarkLogoAbsolutePath($ticket->img_paths);
    $firm = config('trademarks.instruction_sheet.firm', []);

    $renewalDeadline = '';
    if ($request->filled('renewal_deadline')) {
      try {
        $renewalDeadline = Carbon::parse($request->input('renewal_deadline'))->format('d/m/Y');
      } catch (\Throwable $e) {
        $renewalDeadline = (string) $request->input('renewal_deadline');
      }
    } elseif (!empty($ticket->renewal_date)) {
      try {
        $renewalDeadline = Carbon::parse($ticket->renewal_date)->format('d/m/Y');
      } catch (\Throwable $e) {
        $renewalDeadline = (string) $ticket->renewal_date;
      }
    }

    $data = [
      'ticket' => $ticket,
      'sheetType' => $sheetType,
      'typeMeta' => $typeMeta,
      'sheetDate' => $sheetDate,
      'operationYear' => $sheetDate->format('Y'),
      'tmDescription' => trim((string) $request->input('tm_description', '')) ?: '(word mark)',
      'priorityClaim' => $request->input('priority_claim', 'NO'),
      'colorClaim' => $request->input('color_claim', 'NO'),
      'applicantAddress' => trim((string) $request->input('applicant_address')),
      'applicantAddressAr' => trim((string) $request->input('applicant_address_ar')),
      'applicantNameAr' => trim((string) $request->input('applicant_name_ar')),
      'applicantType' => trim((string) $request->input('applicant_type')),
      'applicantNationality' => trim((string) $request->input(
        'applicant_nationality',
        $ticket->applicant_nationality ?? ''
      )),
      'registerNo' => trim((string) ($request->input('register_no') ?: ($ticket->register_no ?? ''))),
      'isMulticlass' => $isMulticlass,
      'classes' => $classes,
      'classesLabel' => implode(', ', array_filter($classes)),
      'goodsByClass' => $goodsByClass,
      'logoPath' => $logoPath,
      'firm' => $firm,
      'notes' => trim((string) $request->input('notes', '')),
      'renewalDeadline' => $renewalDeadline,
      'preparedBy' => trim((string) $request->input('prepared_by', auth()->user()->name ?? '')),
      'oldAddress' => trim((string) $request->input('old_address')),
      'newAddress' => trim((string) $request->input('new_address')),
    ];

    Log::info('Instruction sheet PDF generated', [
      'ticket_id' => (int) $id,
      'sheet_type' => $sheetType,
      'aiptref' => $ticket->aiptref,
      'user' => auth()->user()->name ?? null,
    ]);

    $html = view('trademarks::tickets.instruction-sheet-pdf', $data)->render();
    $safeRef = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $ticket->aiptref) ?: $id;
    $filename = 'Instruction_Sheet_' . $safeRef . '_' . $sheetDate->format('Y-m-d') . '.pdf';

    if (class_exists(\Debugbar::class)) {
      try {
        \Debugbar::disable();
      } catch (\Throwable $e) {
      }
    }
    if (function_exists('app') && app()->bound('debugbar')) {
      try {
        app('debugbar')->disable();
      } catch (\Throwable $e) {
      }
    }

    try {
      $binary = app(\App\Services\Utf8PdfRenderer::class)->htmlToPdfBinary($html);
    } catch (\Throwable $e) {
      Log::warning('Instruction sheet mPDF failed, falling back to DomPDF', [
        'error' => $e->getMessage(),
      ]);
      $binary = Pdf::loadHTML($html)->setPaper('a4', 'portrait')->output();
    }

    return response($binary, 200, [
      'Content-Type' => 'application/pdf',
      'Content-Disposition' => 'attachment; filename="' . $filename . '"',
      'Content-Length' => (string) strlen($binary),
      'Cache-Control' => 'private, no-transform, no-store, must-revalidate',
      'Pragma' => 'public',
    ]);
  }

  private function resolveInstructionSheetGoods($class, array $productIds, string $englishFallback, string $arabicFallback): array
  {
    $englishLines = [];
    $arabicLines = [];

    $numericIds = [];
    foreach ($productIds as $rawId) {
      $rawId = trim((string) $rawId);
      if ($rawId === '') {
        continue;
      }

      if (ctype_digit($rawId)) {
        $numericIds[] = (int) $rawId;
        continue;
      }

      if (str_starts_with($rawId, 'niceclass:')) {
        $niceId = (int) substr($rawId, strlen('niceclass:'));
        $nice = DB::table('nice_classifications')->where('id', $niceId)->first();
        if ($nice) {
          $englishLines[] = trim((string) ($nice->description ?: $nice->title));
        }
        continue;
      }

      if (str_starts_with($rawId, 'niceex:')) {
        $parts = explode(':', $rawId, 3);
        $hash = $parts[2] ?? '';
        $nice = DB::table('nice_classifications')
          ->where('class_number', (int) $class)
          ->where('is_active', 1)
          ->orderByRaw('country_id IS NOT NULL')
          ->first();
        if ($nice && !empty($nice->examples)) {
          foreach (preg_split('/[,;]+/', $nice->examples) ?: [] as $ex) {
            $ex = trim($ex);
            if ($ex !== '' && md5(mb_strtolower($ex)) === $hash) {
              $englishLines[] = $ex;
              break;
            }
          }
        }
      }
    }

    if (!empty($numericIds)) {
      $products = DB::table('products_recognisers')
        ->whereIn('id', $numericIds)
        ->where('class', (int) $class)
        ->orderBy('en_name')
        ->get();

      $byId = $products->keyBy('id');
      foreach ($numericIds as $pid) {
        if (!isset($byId[$pid])) {
          continue;
        }
        $product = $byId[$pid];
        if (!empty($product->en_name)) {
          $englishLines[] = trim($product->en_name);
        }
        if (!empty($product->ar_name)) {
          $arabicLines[] = trim($product->ar_name);
        }
      }
    }

    $english = !empty($englishLines)
      ? implode("\n", array_values(array_unique($englishLines)))
      : $englishFallback;

    $arabic = !empty($arabicLines)
      ? implode("\n", array_values(array_unique($arabicLines)))
      : $arabicFallback;

    return [
      'english' => $english,
      'arabic' => $arabic,
    ];
  }

  private function parseTrademarkClasses($classField): array
  {
    if ($classField === null || trim((string) $classField) === '') {
      return [];
    }

    $parts = preg_split('/[,\s]+/', (string) $classField) ?: [];

    return array_values(array_filter(array_map(function ($c) {
      return trim((string) $c);
    }, $parts), function ($c) {
      return $c !== '';
    }));
  }

  private function getLogoDirectory()
  {
    if (strpos($_SERVER['DOCUMENT_ROOT'] ?? '', 'public_html') !== false) {
      return $_SERVER['DOCUMENT_ROOT'] . '/public/TradeMarksLogo';
    }

    return public_path('TradeMarksLogo');
  }

  private function resolveTrademarkLogoAbsolutePath(?string $imgPaths): ?string
  {
    if (!$imgPaths) {
      return null;
    }

    $filename = ltrim(basename(str_replace('\\', '/', $imgPaths)), '/');
    $candidates = [
      $this->getLogoDirectory() . DIRECTORY_SEPARATOR . $filename,
      public_path('TradeMarksLogo/' . $filename),
      public_path('public/TradeMarksLogo/' . $filename),
    ];

    foreach ($candidates as $path) {
      if (is_file($path)) {
        return $path;
      }
    }

    return null;
  }

  private function resolveTrademarkLogoPublicUrl(?string $imgPaths): ?string
  {
    if (!$imgPaths) {
      return null;
    }

    $filename = ltrim(basename(str_replace('\\', '/', $imgPaths)), '/');

    if (is_file(public_path('TradeMarksLogo/' . $filename))) {
      return asset('TradeMarksLogo/' . $filename);
    }

    if (is_file(public_path('public/TradeMarksLogo/' . $filename))) {
      return asset('public/TradeMarksLogo/' . $filename);
    }

    return asset('TradeMarksLogo/' . $filename);
  }

}
