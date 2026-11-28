<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CountriesReportController extends Controller
{
    /**
     * Display countries vs trademark counts report
     *
     * @return \Illuminate\Http\Response
     */
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:countries-report-view', ['only' => ['getData', 'index']]);
        $this->middleware('permission:countries-report-export', ['only' => ['export']]);
    }

    public function index(Request $request)
    {
        try {
            // Get filter parameters
            $dateFrom = $request->get('date_from');
            $dateTo = $request->get('date_to');
            $limit = $request->get('limit', 50);
            $sortBy = $request->get('sort_by', 'ticket_count'); // ticket_count, country_name
            $sortOrder = $request->get('sort_order', 'desc'); // asc, desc

            // Build the base query
            $query = DB::table('trade_mark_tickets as tmt')
                ->leftJoin('countries as c', 'tmt.country_id', '=', 'c.id')
                ->select(
                    'c.id as country_id',
                    'c.country_name',
                    'c.code as country_code',
                    DB::raw('COUNT(*) as ticket_count'),
                    DB::raw('COUNT(CASE WHEN tmt.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as recent_tickets'),
                    DB::raw('MIN(tmt.created_at) as first_ticket_date'),
                    DB::raw('MAX(tmt.created_at) as last_ticket_date')
                )
                ->whereNull('tmt.deleted_at');

            // Apply date filters
            if ($dateFrom) {
                $query->where('tmt.created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
            }
            if ($dateTo) {
                $query->where('tmt.created_at', '<=', Carbon::parse($dateTo)->endOfDay());
            }

            // Group by country
            $query->groupBy('c.id', 'c.country_name', 'c.code');

            // Apply sorting
            $allowedSortFields = ['ticket_count', 'country_name', 'recent_tickets'];
            $sortBy = in_array($sortBy, $allowedSortFields) ? $sortBy : 'ticket_count';
            $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc']) ? strtolower($sortOrder) : 'desc';
            
            $query->orderBy($sortBy, $sortOrder);

            // Apply limit
            $query->limit($limit);

            // Execute query
            $countriesData = $query->get();

            // Calculate total for percentages
            $totalTickets = $countriesData->sum('ticket_count');

            // Add percentage calculations
            $countriesData = $countriesData->map(function ($country) use ($totalTickets) {
                $country->percentage = $totalTickets > 0 ? round(($country->ticket_count * 100.0 / $totalTickets), 2) : 0;
                return $country;
            });

            // Get summary statistics
            $summary = $this->getSummaryStatistics($dateFrom, $dateTo);

            // Prepare data for export
            $exportData = $countriesData->map(function ($country) {
                return [
                    'Country ID' => $country->country_id,
                    'Country Name' => $country->country_name,
                    'Country Code' => $country->country_code,
                    'Total Trademarks' => $country->ticket_count,
                    'Recent (30 days)' => $country->recent_tickets,
                    'Percentage' => $country->percentage . '%',
                    'First Ticket' => $country->first_ticket_date ? Carbon::parse($country->first_ticket_date)->format('Y-m-d') : 'N/A',
                    'Last Ticket' => $country->last_ticket_date ? Carbon::parse($country->last_ticket_date)->format('Y-m-d') : 'N/A'
                ];
            });

            return view('reports.countries-trademarks', compact(
                'countriesData',
                'summary',
                'exportData',
                'dateFrom',
                'dateTo',
                'limit',
                'sortBy',
                'sortOrder'
            ));

        } catch (\Exception $e) {
            \Log::error('Countries report error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error generating countries report: ' . $e->getMessage());
        }
    }

    /**
     * Export countries report to Excel
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function export(Request $request)
    {
        try {
            // Get the same data as index method
            $dateFrom = $request->get('date_from');
            $dateTo = $request->get('date_to');
            $limit = $request->get('limit', 1000); // Higher limit for export

            $query = DB::table('trade_mark_tickets as tmt')
                ->leftJoin('countries as c', 'tmt.country_id', '=', 'c.id')
                ->select(
                    'c.id as country_id',
                    'c.country_name',
                    'c.code as country_code',
                    DB::raw('COUNT(*) as ticket_count'),
                    DB::raw('COUNT(CASE WHEN tmt.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as recent_tickets'),
                    DB::raw('MIN(tmt.created_at) as first_ticket_date'),
                    DB::raw('MAX(tmt.created_at) as last_ticket_date')
                )
                ->whereNull('tmt.deleted_at');

            if ($dateFrom) {
                $query->where('tmt.created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
            }
            if ($dateTo) {
                $query->where('tmt.created_at', '<=', Carbon::parse($dateTo)->endOfDay());
            }

            $query->groupBy('c.id', 'c.country_name', 'c.code')
                  ->orderBy('ticket_count', 'desc')
                  ->limit($limit);

            $countriesData = $query->get();
            $totalTickets = $countriesData->sum('ticket_count');

            // Prepare export data
            $exportData = $countriesData->map(function ($country) use ($totalTickets) {
                $percentage = $totalTickets > 0 ? round(($country->ticket_count * 100.0 / $totalTickets), 2) : 0;
                
                return [
                    'Country ID' => $country->country_id,
                    'Country Name' => $country->country_name,
                    'Country Code' => $country->country_code,
                    'Total Trademarks' => $country->ticket_count,
                    'Recent (30 days)' => $country->recent_tickets,
                    'Percentage' => $percentage . '%',
                    'First Ticket Date' => $country->first_ticket_date ? Carbon::parse($country->first_ticket_date)->format('Y-m-d') : 'N/A',
                    'Last Ticket Date' => $country->last_ticket_date ? Carbon::parse($country->last_ticket_date)->format('Y-m-d') : 'N/A'
                ];
            });

            // Use the existing export functionality
            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\CountriesTrademarksExport($exportData),
                'countries_trademarks_report_' . date('Y-m-d_H-i-s') . '.xlsx'
            );

        } catch (\Exception $e) {
            \Log::error('Countries export error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error exporting countries report: ' . $e->getMessage());
        }
    }

    /**
     * Get summary statistics
     *
     * @param string|null $dateFrom
     * @param string|null $dateTo
     * @return array
     */
    private function getSummaryStatistics($dateFrom = null, $dateTo = null)
    {
        $query = DB::table('trade_mark_tickets as tmt')
            ->leftJoin('countries as c', 'tmt.country_id', '=', 'c.id')
            ->whereNull('tmt.deleted_at');

        if ($dateFrom) {
            $query->where('tmt.created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
        }
        if ($dateTo) {
            $query->where('tmt.created_at', '<=', Carbon::parse($dateTo)->endOfDay());
        }

        $totalTickets = $query->count();
        $totalCountries = DB::table('countries')->count();
        $countriesWithTickets = $query->whereNotNull('c.id')->distinct('c.id')->count();

        return [
            'total_tickets' => $totalTickets,
            'total_countries' => $totalCountries,
            'countries_with_tickets' => $countriesWithTickets,
            'countries_without_tickets' => $totalCountries - $countriesWithTickets,
            'average_tickets_per_country' => $countriesWithTickets > 0 ? round($totalTickets / $countriesWithTickets, 2) : 0
        ];
    }

    /**
     * Get countries data as JSON for AJAX requests
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getData(Request $request)
    {
        try {
            $query = DB::table('trade_mark_tickets as tmt')
                ->leftJoin('countries as c', 'tmt.country_id', '=', 'c.id')
                ->select(
                    'c.id as country_id',
                    'c.country_name',
                    'c.code as country_code',
                    DB::raw('COUNT(*) as ticket_count')
                )
                ->whereNull('tmt.deleted_at')
                ->groupBy('c.id', 'c.country_name', 'c.code')
                ->orderBy('ticket_count', 'desc');

            $countriesData = $query->get();

            return response()->json([
                'success' => true,
                'data' => $countriesData,
                'total' => $countriesData->count()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching countries data: ' . $e->getMessage()
            ], 500);
        }
    }
}