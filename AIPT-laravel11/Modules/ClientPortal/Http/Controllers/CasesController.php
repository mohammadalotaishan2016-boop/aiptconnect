<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\ClientPortal\Entities\PortalActivityLog;

class CasesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:client');
    }

    /**
     * Display a listing of client's litigation cases
     */
    public function index(Request $request)
    {
        $client = Auth::guard('client')->user();
        
        // Log activity
        PortalActivityLog::logActivity($client->id, 'view_cases', 'Viewed litigation cases list');

        // Get cases
        $cases = $client->getLitigationCases();

        // Apply filters
        if ($request->has('status') && $request->status != 'all') {
            $cases = $cases->where('status', $request->status);
        }

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $cases = $cases->filter(function($case) use ($search) {
                return stripos($case->title, $search) !== false ||
                       stripos($case->aiptref, $search) !== false ||
                       stripos($case->case_number, $search) !== false;
            });
        }

        // Pagination
        $perPage = $request->input('per_page', 15);
        $currentPage = $request->input('page', 1);
        $cases = $cases->forPage($currentPage, $perPage);

        return view('clientportal::cases.index', [
            'cases' => $cases,
            'client' => $client,
        ]);
    }

    /**
     * Display a specific case
     */
    public function show($id)
    {
        $client = Auth::guard('client')->user();
        
        // Get the case
        $case = \Modules\Litigation\Entities\LiCases::findOrFail($id);

        // Verify client has access
        $clientCases = $client->getLitigationCases();
        if (!$clientCases->contains('id', $id)) {
            abort(403, 'You do not have access to this case.');
        }

        // Log activity
        PortalActivityLog::logActivity(
            $client->id,
            'view_case',
            'Viewed case: ' . $case->title,
            'litigation_case',
            $id
        );

        // Get case notes (from the litigation module)
        $caseNotes = \Modules\Litigation\Entities\LiCaseNote::where('case_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Get court hearings
        $hearings = \Modules\Litigation\Entities\LiCourtHearing::where('case_id', $id)
            ->orderBy('hearing_date', 'desc')
            ->get();

        // Get client notes for this case
        $notes = $client->notes()
            ->where('related_type', 'litigation_case')
            ->where('related_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('clientportal::cases.show', [
            'case' => $case,
            'caseNotes' => $caseNotes,
            'hearings' => $hearings,
            'notes' => $notes,
            'client' => $client,
        ]);
    }
}

