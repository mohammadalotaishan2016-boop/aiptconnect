<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\ClientPortal\Entities\PortalActivityLog;

class PatentsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:client');
    }

    /**
     * Display a listing of client's patents
     */
    public function index(Request $request)
    {
        $client = Auth::guard('client')->user();

        // Log activity
        PortalActivityLog::logActivity($client->id, 'view_patents', 'Viewed patents list');

        // Get all patents (collection)
        $patents = $client->getPatents();

        // Apply filters
        if ($request->filled('status') && $request->status != 'all') {
            $patents = $patents->filter(function ($patent) use ($request) {
                return ($patent->application_status ?? '') === $request->status;
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $patents = $patents->filter(function ($patent) use ($search) {
                return stripos($patent->application_title ?? '', $search) !== false
                    || stripos($patent->aipt_ref ?? '', $search) !== false
                    || stripos($patent->client_ref ?? '', $search) !== false
                    || stripos($patent->pct_no ?? '', $search) !== false;
            });
        }

        // Pagination: use LengthAwarePaginator so we have total count and links
        $perPage = (int) $request->input('per_page', 15) ?: 15;
        $perPage = min(max($perPage, 5), 100);
        $currentPage = (int) $request->input('page', 1) ?: 1;
        $total = $patents->count();
        $pageItems = $patents->forPage($currentPage, $perPage);

        $patents = new LengthAwarePaginator(
            $pageItems,
            $total,
            $perPage,
            $currentPage,
            [
                'path'  => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('clientportal::patents.index', [
            'patents' => $patents,
            'client'  => $client,
        ]);
    }

    /**
     * Display a specific patent
     */
    public function show($id)
    {
        $client = Auth::guard('client')->user();
        
        // Get the patent
        $patent = \Modules\Patent\Entities\PatentTicket::findOrFail($id);

        // Verify client has access
        $clientPatents = $client->getPatents();
        if (!$clientPatents->contains('id', $id)) {
            abort(403, 'You do not have access to this patent.');
        }

        // Log activity
        PortalActivityLog::logActivity(
            $client->id,
            'view_patent',
            'Viewed patent: ' . ($patent->application_title ?? ''),
            'patent',
            $id
        );

        // Get notes for this patent
        $notes = $client->notes()
            ->where('related_type', 'patent')
            ->where('related_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Get sub-applications (country details) linked to this patent
        // Direct: table_type = pt_patent_tkts, table_id = patent id
        $subSelect = [
            'cdt.id', 'cdt.table_id', 'cdt.table_type', 'cdt.country_id', 'cdt.route',
            'cdt.filing_no', 'cdt.filing_date', 'cdt.priority_no', 'cdt.priority_date',
            'cdt.created_at', 'c.name as country_name',
        ];
        if (\Schema::hasColumn('pt_country_details_tkts', 'aipt_ref')) {
            $subSelect[] = 'cdt.aipt_ref';
            $subSelect[] = 'cdt.client_ref';
        }
        if (\Schema::hasColumn('pt_country_details_tkts', 'application_status')) {
            $subSelect[] = 'cdt.application_status';
        }
        $subApplications = DB::table('pt_country_details_tkts as cdt')
            ->leftJoin('pt_countries as c', 'c.id', '=', 'cdt.country_id')
            ->where('cdt.table_type', 'pt_patent_tkts')
            ->where('cdt.table_id', $id)
            ->orderBy('c.name')
            ->orderBy('cdt.filing_date')
            ->select($subSelect)
            ->get();

        // Nested sub-applications (country details whose parent is another country detail of this patent)
        $directIds = $subApplications->pluck('id')->toArray();
        $nestedSubApplications = collect();
        if (!empty($directIds)) {
            $nestSelect = [
                'cdt.id', 'cdt.table_id as parent_id', 'cdt.table_type', 'cdt.country_id', 'cdt.route',
                'cdt.filing_no', 'cdt.filing_date', 'cdt.priority_no', 'cdt.priority_date',
                'cdt.created_at', 'c.name as country_name',
            ];
            if (\Schema::hasColumn('pt_country_details_tkts', 'aipt_ref')) {
                $nestSelect[] = 'cdt.aipt_ref';
                $nestSelect[] = 'cdt.client_ref';
            }
            if (\Schema::hasColumn('pt_country_details_tkts', 'application_status')) {
                $nestSelect[] = 'cdt.application_status';
            }
            $nestedSubApplications = DB::table('pt_country_details_tkts as cdt')
                ->leftJoin('pt_countries as c', 'c.id', '=', 'cdt.country_id')
                ->where('cdt.table_type', 'pt_country_details_tkts')
                ->whereIn('cdt.table_id', $directIds)
                ->orderBy('cdt.table_id')
                ->orderBy('c.name')
                ->select($nestSelect)
                ->get();
        }

        return view('clientportal::patents.show', [
            'patent' => $patent,
            'notes' => $notes,
            'client' => $client,
            'subApplications' => $subApplications,
            'nestedSubApplications' => $nestedSubApplications,
        ]);
    }
}

