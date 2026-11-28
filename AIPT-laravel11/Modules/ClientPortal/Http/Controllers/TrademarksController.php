<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\ClientPortal\Entities\PortalActivityLog;
use App\Models\Country;
use App\Models\Methode;
use App\Models\Procedure;
use App\Models\TradeMarkTicket;
use App\Services\TrademarkActionTimelineService;

class TrademarksController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:client');
    }

    /**
     * Display a listing of client's trademarks
     */
    public function index(Request $request)
    {
        $client = Auth::guard('client')->user();
        
        // Log activity
        PortalActivityLog::logActivity($client->id, 'view_trademarks', 'Viewed trademarks list');

        // Get trademarks, then filter within this client's marks only
        $trademarks = $client->getTrademarks();
        $statuses = Methode::query()
            ->whereIn('id', $trademarks->pluck('methode_id')->filter()->unique()->values())
            ->orderBy('_methode_name')
            ->get(['id', '_methode_name']);
        $procedures = Procedure::query()
            ->whereIn('id', $trademarks->pluck('procedure_id')->filter()->unique()->values())
            ->orderBy('procedure_name')
            ->get(['id', 'procedure_name']);
        $countries = Country::query()
            ->whereIn('id', $trademarks->pluck('country_id')->filter()->unique()->values())
            ->orderBy('country_name')
            ->get(['id', 'country_name']);

        if ($request->filled('status') && $request->status !== 'all') {
            $trademarks = $trademarks->where('methode_id', (int) $request->status);
        }

        if ($request->filled('procedure') && $request->procedure !== 'all') {
            $trademarks = $trademarks->where('procedure_id', (int) $request->procedure);
        }

        if ($request->filled('country') && $request->country !== 'all') {
            $trademarks = $trademarks->where('country_id', (int) $request->country);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $trademarks = $trademarks->filter(function($trademark) use ($search) {
                return stripos($trademark->trademark_name, $search) !== false ||
                       stripos($trademark->aiptref, $search) !== false ||
                       stripos($trademark->filing_no, $search) !== false;
            });
        }

        // forPage() only slices the list. A paginator is what renders page links.
        $perPage = (int) $request->input('per_page', 15) ?: 15;
        $perPage = min(max($perPage, 5), 100);
        $currentPage = (int) $request->input('page', 1) ?: 1;
        $total = $trademarks->count();
        $pageItems = $trademarks->forPage($currentPage, $perPage)->values();

        $trademarks = new LengthAwarePaginator(
            $pageItems,
            $total,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('clientportal::trademarks.index', [
            'trademarks' => $trademarks,
            'client' => $client,
            'statuses' => $statuses,
            'procedures' => $procedures,
            'countries' => $countries,
        ]);
    }

    /**
     * Display a specific trademark
     */
    public function show($id)
    {
        $client = Auth::guard('client')->user();
        
        // Get the trademark
        $trademark = TradeMarkTicket::findOrFail($id);

        // Verify client has access
        $clientTrademarks = $client->getTrademarks();
        if (!$clientTrademarks->contains('id', $id)) {
            abort(403, 'You do not have access to this trademark.');
        }

        // Log activity
        PortalActivityLog::logActivity(
            $client->id,
            'view_trademark',
            'Viewed trademark: ' . $trademark->trademark_name,
            'trademark',
            $id
        );

        $statusEvents = [];
        try {
            $timeline = app(TrademarkActionTimelineService::class);
            $map = $timeline->buildForTickets([(int) $id]);
            $statusEvents = $timeline->editableStatusEvents($map[(int) $id] ?? []);
        } catch (\Exception $exception) {
            $statusEvents = [];
        }

        // Get notes for this trademark
        $notes = $client->notes()
            ->where('related_type', 'trademark')
            ->where('related_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('clientportal::trademarks.show', [
            'trademark' => $trademark,
            'statusEvents' => $statusEvents,
            'notes' => $notes,
            'client' => $client,
        ]);
    }

    /**
     * Download trademark document
     */
    public function downloadDocument($id, $documentType)
    {
        $client = Auth::guard('client')->user();
        
        $trademark = TradeMarkTicket::findOrFail($id);

        // Verify access
        $clientTrademarks = $client->getTrademarks();
        if (!$clientTrademarks->contains('id', $id)) {
            abort(403);
        }

        // Log activity
        PortalActivityLog::logActivity(
            $client->id,
            'download_trademark_document',
            "Downloaded {$documentType} for trademark: " . $trademark->trademark_name,
            'trademark',
            $id,
            ['document_type' => $documentType]
        );

        // TODO: Implement actual file download logic
        return response()->download(storage_path('app/public/' . $trademark->img_paths));
    }
}

