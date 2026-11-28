<?php
namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Modules\Patent\Services\StaffWorkService;

class StaffWorkController extends Controller
{
    public function __construct(protected StaffWorkService $staffWorkService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-patent-list', ['only' => ['index']]);
        $this->middleware('permission:patents-patent-export', ['only' => ['exportPdf']]);

    }

    public function index(Request $request)
    {
        $filterToday = $request->input('today', false);

        $staffStats = $this->staffWorkService->stats((bool) $filterToday);

        return view('patent::staff_work.index', compact('staffStats', 'filterToday'));
    }

    // Generate PDF
    public function exportPdf(Request $request)
    {
        $staffStats = $this->staffWorkService->pdfStats();

        $pdf = PDF::loadView('patent::staff_work.pdf', compact('staffStats'));
        $today = date('Y-m-d');

        // تنزيل PDF مع اسم فيه التاريخ
        return $pdf->download("Patent_Staff_Work_Report_{$today}.pdf");
    }
}
