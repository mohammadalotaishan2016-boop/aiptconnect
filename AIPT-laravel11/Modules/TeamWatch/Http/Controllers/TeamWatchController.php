<?php

namespace Modules\TeamWatch\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class TeamWatchController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:teamwatch-dashboard-view', ['only' => ['index']]);
    }

    public function index()
    {
        // Get statistics for dashboard
        $totalDrafts = DB::table('tmw_drafts')->count();
        $completedDrafts = DB::table('tmw_drafts')->where('status', 'client responded')->count();
        $pendingDrafts = DB::table('tmw_drafts')->where('status', 'created')->count();
        $rejectedDrafts = DB::table('tmw_drafts')->where('status', 'rejected')->count();
        
        // Get status distribution data
        $statusData = DB::table('tmw_drafts')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
        
        // Get monthly trends (last 6 months)
        $monthlyData = DB::table('tmw_drafts')
            ->select(DB::raw('MONTH(created_at) as month'), DB::raw('count(*) as count'))
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('month')
            ->pluck('count', 'month')
            ->toArray();
        
        return view('teamwatch::index', compact(
            'totalDrafts', 
            'completedDrafts', 
            'pendingDrafts', 
            'rejectedDrafts',
            'statusData',
            'monthlyData'
        ));
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('teamwatch::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        //
    }

    public function mydrafts()
    {
        //
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('teamwatch::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('teamwatch::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }
}
