<?php

namespace Modules\TradeMarks\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\TradeMarks\Services\TrademarkHomeDashboardService;

class TradeMarksHomeController extends Controller
{
    public function __construct(private TrademarkHomeDashboardService $dashboardService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:trademark-list', ['only' => ['index']]);

        $this->middleware('auth');
    }

    public function index()
    {
        $user = auth()->user();
        if ($user->role_id == 2 || $user->hasRole('TradeMarks Manager')) {
            $data = $this->dashboardService->getManagerDashboardData();

            return view('trademarks::dashboards.manager', $data);
        }

        $data = $this->dashboardService->getEmployeeDashboardData((int) $user->id);

        return view('trademarks::dashboards.employee', $data);
    }
}
