<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Patent\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(protected DashboardService $dashboardService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-patent-list', ['only' => ['index', 'stats']]);

    }

    public function index(Request $request)
    {
        $user = Auth::user();
        // لو المستخدم مدير
        if ($user->role->id == 8 || $user->role->id == 1) {
            return view('patent::dashboard', $this->dashboardService->managerCounts());
        } elseif ($user->role->id == 9) {
            $scope = $this->dashboardService->teamScope($user->id);

            // لو المستخدم مش في فريق، أو الفريق مش مسجل لا method ولا country → صفحة no-team
            if (! $scope || (empty($scope['methodIds']) && empty($scope['countryIds']))) {
                return view('patent::no-team');
            }

            // فلاتر البحث
            $filters = array_filter($request->only(['aipt_ref', 'country_id', 'method_id']), fn ($value) => filled($value));

            $results = $this->dashboardService->teamDeadlines($scope, $filters);
            // ✅ التطبيقات المرتبطة بفلترة الفريق
            $applications = $this->dashboardService->teamApplications($scope);

            return view('patent::dashboard2', compact('results', 'applications') + $this->dashboardService->filterOptions());
        }
    }

    public function stats()
    {
        return response()->json($this->dashboardService->stats());
    }
}
