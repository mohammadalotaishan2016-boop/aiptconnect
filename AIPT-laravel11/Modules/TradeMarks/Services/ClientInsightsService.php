<?php

namespace Modules\TradeMarks\Services;

use App\Models\TradeMarkTicket;
use App\Support\IdentityMasker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClientInsightsService
{
    public function getSendReportFormData(int $clientId, string $userName): array
    {
        $data = [
            'client' => DB::table('clients')->where('id', $clientId)->whereNull('deleted_at')->get(),
            'countries' => DB::table('countries')->whereNull('deleted_at')->get(['id', 'country_name']),
            'clients' => DB::table('clients')->whereNull('deleted_at')->get(['id', 'client_name', 'code']),
            'associates' => DB::table('associates')->whereNull('deleted_at')->get(['id', 'associate_name', 'code']),
            'methodes' => DB::table('methodes')->whereNull('deleted_at')->get(['id', '_methode_name']),
            'procedures' => DB::table('procedures')->whereNull('deleted_at')->get(['id', 'procedure_name']),
            'users' => DB::table('users')->whereNull('deleted_at')->get(['id', 'username']),
            'applicants' => DB::table('applicants')->whereNull('deleted_at')->get(['id', 'name', 'code']),
        ];
        Log::info(json_encode($clientId) . '/' . $userName);

        return $data;
    }

    public function getFilteredReportData(array $filters, string $userName): array
    {
        $query = TradeMarkTicket::query()
            ->where('client_id', (int) ($filters['name'] ?? 0));
        foreach ([
            'procedures' => 'procedure_id',
            'countries' => 'country_id',
            'methodes' => 'methode_id',
            'associates' => 'associate_id',
            'users' => 'assigned_to',
            'applicant' => 'applicant_id',
        ] as $filter => $column) {
            if ((int) ($filters[$filter] ?? 0) !== 0) {
                $query->where($column, (int) $filters[$filter]);
            }
        }
        if ((int) ($filters['starts_at'] ?? 0) !== 0 && (int) ($filters['ends_at'] ?? 0) !== 0) {
            $query->whereBetween('filing_date', [$filters['starts_at'], $filters['ends_at']]);
        }
        if ((int) ($filters['starts_create_at'] ?? 0) !== 0 && (int) ($filters['ends_create_at'] ?? 0) !== 0) {
            $query->whereBetween('created_at', [$filters['starts_create_at'], $filters['ends_create_at']]);
        }

        $records = [];
        $query->chunk(100, function ($chunk) use (&$records) {
            foreach ($chunk as $record) {
                $records[] = (array) $record;
            }
        });
        if ($records === []) {
            abort(404, 'No trademark tickets found');
        }

        $clientName = DB::table('clients')->where('id', (int) ($filters['name'] ?? 0))->get();
        if ($clientName->isEmpty()) {
            abort(404, 'Client not found');
        }
        $countryName = 'no country';
        if (($filters['countries'] ?? null) != 0) {
            $countryName = DB::table('countries')->where('id', $filters['countries'])->value('country_name');
        }

        return $this->buildReportData(
            $clientName,
            array_column($records, 'id'),
            $countryName,
            $filters['starts_from'] ?? null,
            $filters['ends_to'] ?? null,
            $userName
        );
    }

    public function getProfessionalReportData(int $clientId, string $userName): ?array
    {
        $client = DB::table('clients')
            ->leftJoin('countries', 'clients.country_id', '=', 'countries.id')
            ->leftJoin('type_clients', 'clients.type_clients_id', '=', 'type_clients.id')
            ->where('clients.id', $clientId)
            ->select('clients.*', 'countries.country_name', 'type_clients.type_client_name')
            ->first();
        if (!$client) {
            return null;
        }

        $data = $this->buildReportData(
            collect([(object) ['client_name' => $client->client_name, 'id' => $client->id]]),
            DB::table('trade_mark_tickets')->where('client_id', $clientId)->pluck('id')->all(),
            null,
            null,
            null,
            $userName
        );
        $data['client_country'] = $client->country_name ?? 'N/A';
        $data['client_type'] = $client->type_client_name ?? 'N/A';

        return $data;
    }

    private function buildReportData($clientName, array $ticketIds, ?string $country, $from, $to, string $userName): array
    {
        $trademarks = TradeMarkTicket::query()
            ->whereIn('id', $ticketIds)
            ->get();
        $methodes = DB::table('methodes')
            ->whereIn('id', $trademarks->pluck('methode_id')->filter()->unique())
            ->pluck('_methode_name', 'id');

        $activeCount = 0;
        $pendingCount = 0;
        $expiredCount = 0;
        foreach ($trademarks as $trademark) {
            $statusName = strtolower((string) ($methodes[$trademark->methode_id] ?? ''));
            $category = $this->classifyTrademarkStatus($statusName);
            if ($category === 'active') {
                $activeCount++;
            } elseif ($category === 'pending') {
                $pendingCount++;
            } elseif ($category === 'expired') {
                $expiredCount++;
            }
        }

        Log::info('Professional Report Generated: ' . json_encode([
            'user' => $userName,
            'client' => $clientName[0]->client_name ?? 'Unknown',
            'records_count' => $trademarks->count(),
            'active_count' => $activeCount,
            'pending_count' => $pendingCount,
            'expired_count' => $expiredCount,
            'from' => $from,
            'to' => $to,
        ]));

        $clientDetails = DB::table('clients')
            ->leftJoin('countries', 'clients.country_id', '=', 'countries.id')
            ->leftJoin('type_clients', 'clients.type_clients_id', '=', 'type_clients.id')
            ->where('clients.id', $clientName[0]->id ?? null)
            ->select('countries.country_name', 'type_clients.type_client_name')
            ->first();

        return [
            'countries' => $country,
            'count' => $trademarks->count(),
            'active_count' => $activeCount,
            'pending_count' => $pendingCount,
            'expired_count' => $expiredCount,
            'client_name' => $clientName,
            'client_country' => $clientDetails->country_name ?? 'N/A',
            'client_type' => $clientDetails->type_client_name ?? 'N/A',
            'trademarkstkts' => $trademarks,
            'generated_at' => now()->format('Y-m-d H:i:s'),
            'generated_by' => $userName,
            'from' => $from,
            'to' => $to,
        ];
    }

    public function classifyTrademarkStatus(string $statusName): ?string
    {
        $statusName = strtolower($statusName);
        if (strpos($statusName, 'active') !== false || strpos($statusName, 'registered') !== false) {
            return 'active';
        }
        if (strpos($statusName, 'pending') !== false || strpos($statusName, 'application') !== false) {
            return 'pending';
        }
        if (strpos($statusName, 'expired') !== false || strpos($statusName, 'cancelled') !== false) {
            return 'expired';
        }

        return null;
    }

    public function getStatisticsData(array $filters, bool $canSeeClient, string $userName): array
    {
        $search = $filters['search'] ?? null;
        $countryFilter = $filters['country'] ?? null;
        $typeFilter = $filters['type'] ?? null;
        $totalClients = DB::table('clients')->count();
        $totalTrademarks = DB::table('trade_mark_tickets')->count();
        $newClientsThisMonth = DB::table('clients')->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();
        $newTrademarksThisMonth = DB::table('trade_mark_tickets')->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();

        $statusDistribution = DB::table('trade_mark_tickets')
            ->join('methodes', 'trade_mark_tickets.methode_id', '=', 'methodes.id')
            ->select('methodes._methode_name', 'methodes.color', DB::raw('COUNT(*) as count'))
            ->groupBy('methodes.id', 'methodes._methode_name', 'methodes.color')
            ->orderBy('count', 'desc')->get();

        $activeTrademarks = 0;
        $pendingTrademarks = 0;
        $expiredTrademarks = 0;
        foreach ($statusDistribution as $status) {
            $statusName = strtolower($status->_methode_name);
            if (strpos($statusName, 'registered') !== false || strpos($statusName, 'done') !== false || strpos($statusName, 'renewed') !== false) {
                $activeTrademarks += $status->count;
            } elseif (strpos($statusName, 'application') !== false || strpos($statusName, 'filed') !== false || strpos($statusName, 'published') !== false || strpos($statusName, 'examination') !== false || strpos($statusName, 'waiting') !== false || strpos($statusName, 'acceptance') !== false) {
                $pendingTrademarks += $status->count;
            } elseif (strpos($statusName, 'cancelled') !== false || strpos($statusName, 'rejected') !== false || strpos($statusName, 'abandon') !== false || strpos($statusName, 'closed') !== false || strpos($statusName, 'give up') !== false) {
                $expiredTrademarks += $status->count;
            }
        }

        $topCountries = DB::table('trade_mark_tickets')
            ->join('countries', 'trade_mark_tickets.country_id', '=', 'countries.id')
            ->select('countries.country_name', DB::raw('COUNT(*) as trademark_count'))
            ->groupBy('countries.id', 'countries.country_name')->orderBy('trademark_count', 'desc')->get();
        $topClients = DB::table('trade_mark_tickets')
            ->join('clients', 'trade_mark_tickets.client_id', '=', 'clients.id')
            ->leftJoin('countries', 'clients.country_id', '=', 'countries.id')
            ->select('clients.id', 'clients.client_name', 'clients.code as client_code', 'countries.country_name', DB::raw('COUNT(*) as trademark_count'))
            ->groupBy('clients.id', 'clients.client_name', 'clients.code', 'countries.country_name')
            ->orderBy('trademark_count', 'desc')->get();

        $monthlyData = [];
        $monthlyLabels = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $monthlyLabels[] = $date->format('M Y');
            $monthlyData[] = DB::table('trade_mark_tickets')
                ->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->count();
        }

        $allClientsQuery = DB::table('clients')
            ->leftJoin('countries', 'clients.country_id', '=', 'countries.id')
            ->leftJoin('type_clients', 'clients.type_clients_id', '=', 'type_clients.id')
            ->leftJoin('trade_mark_tickets', 'clients.id', '=', 'trade_mark_tickets.client_id')
            ->leftJoin('methodes', 'trade_mark_tickets.methode_id', '=', 'methodes.id')
            ->select(
                'clients.id as client_id', 'clients.client_name', 'clients.code as client_code',
                'countries.country_name', 'type_clients.type_client_name',
                DB::raw('COUNT(trade_mark_tickets.id) as total_trademarks'),
                DB::raw('SUM(CASE WHEN LOWER(methodes._methode_name) LIKE "%registered%" OR LOWER(methodes._methode_name) LIKE "%done%" OR LOWER(methodes._methode_name) LIKE "%renewed%" THEN 1 ELSE 0 END) as active_trademarks'),
                DB::raw('SUM(CASE WHEN LOWER(methodes._methode_name) LIKE "%application%" OR LOWER(methodes._methode_name) LIKE "%filed%" OR LOWER(methodes._methode_name) LIKE "%published%" OR LOWER(methodes._methode_name) LIKE "%examination%" OR LOWER(methodes._methode_name) LIKE "%waiting%" OR LOWER(methodes._methode_name) LIKE "%acceptance%" THEN 1 ELSE 0 END) as pending_trademarks'),
                DB::raw('SUM(CASE WHEN LOWER(methodes._methode_name) LIKE "%cancelled%" OR LOWER(methodes._methode_name) LIKE "%rejected%" OR LOWER(methodes._methode_name) LIKE "%abandon%" OR LOWER(methodes._methode_name) LIKE "%closed%" OR LOWER(methodes._methode_name) LIKE "%give up%" THEN 1 ELSE 0 END) as expired_trademarks')
            );
        if ($search) {
            $allClientsQuery->where(function ($query) use ($search, $canSeeClient) {
                if ($canSeeClient) {
                    $query->where('clients.client_name', 'LIKE', "%{$search}%")
                        ->orWhere('clients.code', 'LIKE', "%{$search}%");
                } else {
                    $query->where('clients.code', 'LIKE', "%{$search}%");
                }
                $query->orWhere('countries.country_name', 'LIKE', "%{$search}%")
                    ->orWhere('type_clients.type_client_name', 'LIKE', "%{$search}%");
            });
        }
        if ($countryFilter) {
            $allClientsQuery->where('countries.country_name', $countryFilter);
        }
        if ($typeFilter) {
            $allClientsQuery->where('type_clients.type_client_name', $typeFilter);
        }
        $allClients = $allClientsQuery
            ->groupBy('clients.id', 'clients.client_name', 'clients.code', 'countries.country_name', 'type_clients.type_client_name')
            ->orderBy('total_trademarks', 'desc')
            ->paginate(25)
            ->appends($filters);

        Log::info('Statistics Dashboard Accessed: ' . json_encode([
            'user' => $userName,
            'total_clients' => $totalClients,
            'total_trademarks' => $totalTrademarks,
        ]));

        return [
            'total_clients' => $totalClients,
            'total_trademarks' => $totalTrademarks,
            'new_clients_this_month' => $newClientsThisMonth,
            'new_trademarks_this_month' => $newTrademarksThisMonth,
            'active_trademarks' => $activeTrademarks,
            'pending_trademarks' => $pendingTrademarks,
            'expired_trademarks' => $expiredTrademarks,
            'status_distribution' => $statusDistribution,
            'top_countries' => $topCountries,
            'top_clients' => $topClients,
            'all_clients' => $allClients,
            'monthly_data' => $monthlyData,
            'monthly_labels' => $monthlyLabels,
            'countries' => DB::table('countries')->whereNull('deleted_at')->orderBy('country_name')->get(),
            'client_types' => DB::table('type_clients')->whereNull('deleted_at')->orderBy('type_client_name')->get(),
        ];
    }

    public function getCountries()
    {
        $countries = DB::select(
            'SELECT id, country_name, code FROM countries WHERE (deleted_at IS NULL OR deleted_at = ?) ORDER BY country_name',
            ['0000-00-00 00:00:00']
        );
        if ($countries !== []) {
            return $countries;
        }

        return [
            (object) ['id' => 1, 'country_name' => 'Saudi Arabia', 'code' => 'SA'],
            (object) ['id' => 2, 'country_name' => 'United Arab Emirates', 'code' => 'AE'],
            (object) ['id' => 3, 'country_name' => 'United States', 'code' => 'US'],
            (object) ['id' => 4, 'country_name' => 'United Kingdom', 'code' => 'UK'],
            (object) ['id' => 5, 'country_name' => 'Germany', 'code' => 'DE'],
        ];
    }

    public function getCountryAnalysis(array $filters, bool $canSeeClient): array
    {
        $countryId = $filters['country_id'] ?? null;
        $clientId = $filters['client_id'] ?? null;
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, (int) ($filters['per_page'] ?? 10));
        $search = $filters['search'] ?? null;

        if ($clientId) {
            return $this->getClientCountryBreakdown((int) $clientId);
        }

        $baseQuery = "
            SELECT c.id, c.client_name, c.code as client_code, c.img_path, c.country_id,
                co.country_name, co.code as country_code, COUNT(tmt.id) as total_trademarks,
                COUNT(CASE WHEN tmt_country.code IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') THEN tmt.id END) as gcc_trademarks,
                COUNT(CASE WHEN tmt_country.code NOT IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') OR tmt_country.code IS NULL THEN tmt.id END) as other_trademarks
            FROM clients c
            INNER JOIN countries co ON co.id = c.country_id
            LEFT JOIN trade_mark_tickets tmt ON tmt.client_id = c.id AND (tmt.deleted_at IS NULL OR tmt.deleted_at = '0000-00-00 00:00:00')
            LEFT JOIN countries tmt_country ON tmt_country.id = tmt.country_id
            WHERE (c.deleted_at IS NULL OR c.deleted_at = '0000-00-00 00:00:00')";
        $params = [];
        $this->appendFilters($baseQuery, $params, $countryId, $search, $canSeeClient);
        $baseQuery .= ' GROUP BY c.id, c.client_name, c.code, c.img_path, c.country_id, co.country_name, co.code ORDER BY total_trademarks DESC, c.client_name';
        $countQuery = 'SELECT COUNT(DISTINCT c.id) as total FROM clients c INNER JOIN countries co ON co.id = c.country_id WHERE (c.deleted_at IS NULL OR c.deleted_at = \'0000-00-00 00:00:00\')';
        $countParams = [];
        $this->appendFilters($countQuery, $countParams, $countryId, $search, $canSeeClient);
        $totalCount = (int) (DB::select($countQuery, $countParams)[0]->total ?? 0);
        $totalPages = (int) ceil($totalCount / $perPage);
        $queryParams = $params;
        $queryParams[] = $perPage;
        $queryParams[] = ($page - 1) * $perPage;
        $clients = DB::select($baseQuery . ' LIMIT ? OFFSET ?', $queryParams);

        $totalQuery = "
            SELECT COUNT(DISTINCT c.id) as total_clients, COUNT(tmt.id) as total_trademarks,
                COUNT(CASE WHEN tmt_country.code IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') THEN tmt.id END) as gcc_trademarks,
                COUNT(CASE WHEN tmt_country.code NOT IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') OR tmt_country.code IS NULL THEN tmt.id END) as other_trademarks
            FROM clients c
            INNER JOIN countries co ON co.id = c.country_id
            LEFT JOIN trade_mark_tickets tmt ON tmt.client_id = c.id AND (tmt.deleted_at IS NULL OR tmt.deleted_at = '0000-00-00 00:00:00')
            LEFT JOIN countries tmt_country ON tmt_country.id = tmt.country_id
            WHERE (c.deleted_at IS NULL OR c.deleted_at = '0000-00-00 00:00:00')";
        $totalParams = [];
        $this->appendFilters($totalQuery, $totalParams, $countryId, $search, $canSeeClient);
        $totals = DB::select($totalQuery, $totalParams)[0];

        $breakdownQuery = "
            SELECT tmt_country.country_name, tmt_country.code as country_code, COUNT(tmt.id) as trademark_count,
                CASE WHEN tmt_country.code IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') THEN 'GCC' ELSE 'Other' END as category
            FROM clients c
            INNER JOIN countries co ON co.id = c.country_id
            LEFT JOIN trade_mark_tickets tmt ON tmt.client_id = c.id AND (tmt.deleted_at IS NULL OR tmt.deleted_at = '0000-00-00 00:00:00')
            LEFT JOIN countries tmt_country ON tmt_country.id = tmt.country_id
            WHERE (c.deleted_at IS NULL OR c.deleted_at = '0000-00-00 00:00:00') AND tmt_country.id IS NOT NULL";
        $breakdownParams = [];
        $this->appendFilters($breakdownQuery, $breakdownParams, $countryId, $search, $canSeeClient);
        $breakdownQuery .= ' GROUP BY tmt_country.id, tmt_country.country_name, tmt_country.code HAVING COUNT(tmt.id) > 0 ORDER BY trademark_count DESC';
        $countryBreakdown = DB::select($breakdownQuery, $breakdownParams);
        $totalTrademarks = (int) $totals->total_trademarks;
        foreach ($countryBreakdown as $country) {
            $country->percentage = $totalTrademarks > 0 ? round(($country->trademark_count / $totalTrademarks) * 100, 2) : 0;
        }
        IdentityMasker::mask($clients);

        return [
            'success' => true,
            'clients' => $clients,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $totalCount,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1,
            ],
            'total_clients' => (int) $totals->total_clients,
            'total_trademarks' => $totalTrademarks,
            'gcc_trademarks' => (int) $totals->gcc_trademarks,
            'other_trademarks' => (int) $totals->other_trademarks,
            'country_breakdown' => $countryBreakdown,
        ];
    }

    public function getCountryFilterData(int $countryId, ?string $search, bool $canSeeClient): array
    {
        $query = "
            SELECT c.id as client_id, c.client_name, c.code as client_code, c.img_path,
                COUNT(tmt.id) as total_trademarks,
                GROUP_CONCAT(tmt.trademark_name ORDER BY tmt.trademark_name SEPARATOR ' | ') as trademark_names
            FROM trade_mark_tickets tmt
            LEFT JOIN clients c ON c.id = tmt.client_id
            WHERE (tmt.deleted_at IS NULL OR tmt.deleted_at = '0000-00-00 00:00:00')
            AND tmt.country_id = ?";
        $params = [$countryId];
        if ($search) {
            $this->appendClientSearch($query, $params, $search, $canSeeClient);
        }
        $query .= ' GROUP BY c.id, c.client_name, c.code, c.img_path ORDER BY total_trademarks DESC';
        $clients = DB::select($query, $params);
        IdentityMasker::mask($clients);
        $total = DB::select(
            "SELECT COUNT(id) as total FROM trade_mark_tickets WHERE (deleted_at IS NULL OR deleted_at = '0000-00-00 00:00:00') AND country_id = ?",
            [$countryId]
        )[0]->total ?? 0;

        return ['success' => true, 'total_trademarks' => (int) $total, 'clients' => $clients];
    }

    private function getClientCountryBreakdown(int $clientId): array
    {
        $client = DB::select(
            "SELECT c.id, c.client_name, c.code, co.country_name, co.code as country_code FROM clients c INNER JOIN countries co ON co.id = c.country_id WHERE c.id = ? AND (c.deleted_at IS NULL OR c.deleted_at = '0000-00-00 00:00:00')",
            [$clientId]
        );
        if (empty($client)) {
            return ['success' => false, 'message' => 'Client not found'];
        }
        $breakdown = DB::select(
            "SELECT tmt_country.country_name, tmt_country.code as country_code, COUNT(tmt.id) as trademark_count, CASE WHEN tmt_country.code IN ('SA', 'AE', 'BH', 'KW', 'OM', 'QA') THEN 'GCC' ELSE 'Other' END as category FROM trade_mark_tickets tmt LEFT JOIN countries tmt_country ON tmt_country.id = tmt.country_id WHERE tmt.client_id = ? AND (tmt.deleted_at IS NULL OR tmt.deleted_at = '0000-00-00 00:00:00') AND tmt_country.id IS NOT NULL GROUP BY tmt_country.id, tmt_country.country_name, tmt_country.code HAVING COUNT(tmt.id) > 0 ORDER BY trademark_count DESC",
            [$clientId]
        );
        $total = array_sum(array_column($breakdown, 'trademark_count'));
        foreach ($breakdown as $country) {
            $country->percentage = $total > 0 ? round(($country->trademark_count / $total) * 100, 2) : 0;
        }
        IdentityMasker::mask($client);
        IdentityMasker::mask($breakdown);

        return ['success' => true, 'client_breakdown' => $breakdown, 'client_info' => $client[0]];
    }

    private function appendFilters(string &$sql, array &$bindings, $countryId, ?string $search, bool $canSeeClient): void
    {
        if ($countryId) {
            $sql .= ' AND c.country_id = ?';
            $bindings[] = $countryId;
        }
        if ($search) {
            $this->appendClientSearch($sql, $bindings, $search, $canSeeClient);
        }
    }

    private function appendClientSearch(string &$sql, array &$bindings, string $search, bool $canSeeClient): void
    {
        if ($canSeeClient) {
            $sql .= ' AND (c.client_name LIKE ? OR c.code LIKE ?)';
            $bindings[] = '%' . $search . '%';
            $bindings[] = '%' . $search . '%';
        } else {
            $sql .= ' AND c.code LIKE ?';
            $bindings[] = '%' . $search . '%';
        }
    }
}
