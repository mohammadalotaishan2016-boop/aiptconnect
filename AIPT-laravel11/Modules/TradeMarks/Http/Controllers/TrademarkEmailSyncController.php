<?php

namespace Modules\TradeMarks\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\TradeMarks\Services\EmailSync\TrademarkEmailSyncManagementService;
use Modules\TradeMarks\Services\EmailSync\TrademarkEmailSyncService;

class TrademarkEmailSyncController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:trademark-list|trademark-edit', ['only' => ['index', 'show', 'settings']]);
        $this->middleware('permission:trademark-edit', ['only' => ['syncNow', 'apply', 'dismiss', 'reprocess']]);
        $this->middleware('permission:trademark-approve', ['only' => ['rulesIndex', 'rulesStore', 'rulesDestroy']]);
    }

    public function index(Request $request, TrademarkEmailSyncManagementService $managementService)
    {
        $data = $managementService->getIndexData($request->only(['status', 'aiptref', 'filing_no', 'q']));

        return view('trademarks::email-sync.index', $data);
    }

    public function show(int $id, TrademarkEmailSyncManagementService $managementService)
    {
        $data = $managementService->getEmailDetails($id);

        return view('trademarks::email-sync.show', $data);
    }

    public function settings(TrademarkEmailSyncManagementService $managementService)
    {
        return view('trademarks::email-sync.settings', $managementService->getSettingsData());
    }

    public function syncNow(TrademarkEmailSyncService $syncService, Request $request)
    {
        $result = $syncService->sync((bool) $request->boolean('full'));

        if (!empty($result['errors'])) {
            return redirect()
                ->route('trademarks.email-sync.index')
                ->with('error', implode(' ', $result['errors']));
        }

        return redirect()
            ->route('trademarks.email-sync.index')
            ->with('success', sprintf(
                'Sync complete. New: %d, processed: %d, trademarks updated: %d.',
                $result['synced'],
                $result['processed'],
                $result['updated']
            ));
    }

    public function apply(int $id, TrademarkEmailSyncManagementService $managementService)
    {
        $result = $managementService->applyEmail($id, (int) auth()->id());

        return redirect()
            ->route('trademarks.email-sync.show', $id)
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function dismiss(int $id, TrademarkEmailSyncManagementService $managementService)
    {
        $managementService->dismissEmail($id, (int) auth()->id());

        return redirect()
            ->route('trademarks.email-sync.index')
            ->with('success', 'Email dismissed.');
    }

    public function reprocess(int $id, TrademarkEmailSyncManagementService $managementService)
    {
        $managementService->reprocessEmail($id);

        return redirect()
            ->route('trademarks.email-sync.show', $id)
            ->with('success', 'Email reprocessed.');
    }

    public function rulesIndex(TrademarkEmailSyncManagementService $managementService)
    {
        return view('trademarks::email-sync.rules', $managementService->getRulesIndexData());
    }

    public function rulesStore(Request $request, TrademarkEmailSyncManagementService $managementService)
    {
        $validated = $request->validate([
            'keyword' => 'required|string|max:255',
            'match_type' => 'required|in:contains,regex',
            'methode_id' => 'nullable|exists:methodes,id',
            'procedure_id' => 'nullable|exists:procedures,id',
            'priority' => 'nullable|integer|min:1|max:9999',
            'notes' => 'nullable|string|max:1000',
        ]);

        if (empty($validated['methode_id']) && empty($validated['procedure_id'])) {
            return back()->withInput()->with('error', 'Select at least a status or a procedure for the rule.');
        }

        $managementService->createRule($validated, (int) auth()->id());

        return redirect()->route('trademarks.email-sync.rules')->with('success', 'Rule added.');
    }

    public function rulesDestroy(int $id, TrademarkEmailSyncManagementService $managementService)
    {
        $managementService->deleteRule($id);

        return redirect()->route('trademarks.email-sync.rules')->with('success', 'Rule deleted.');
    }
}
