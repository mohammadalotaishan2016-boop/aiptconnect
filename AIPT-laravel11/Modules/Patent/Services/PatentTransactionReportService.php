<?php

namespace Modules\Patent\Services;

use App\Models\ActionsTypeTransaction;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Entities\PatentTransaction;

/**
 * Patent transaction reports: summary, detailed list, financial, per patent, exports and the
 * analysis / probability / forecasting pages.
 *
 * $filters is the full filter array built by PatentTransactionReportController::getFilters().
 */
class PatentTransactionReportService
{
    private const PATENT_DEPARTMENT_ID = 1;

    private const DETAILED_SORTS = [
        'reference_no',
        'aipt_ref',
        'patent_title',      // patent.application_title
        'filing_no',         // accessor – sort by patent_id for consistency
        'filing_date',       // accessor – sort by patent_id
        'transaction_type',  // transactionType.name
        'country',
        'status',
        'bill_status',
        'invoice_no',
        'transaction_date',
        'approved_at',
        'created_at',
        'created_by_name',   // creator.name
    ];

    private const EXPORT_SORTS = ['created_at', 'transaction_date', 'approved_at'];

    /**
     * @return array{statistics: array, monthlyData: mixed, topCountries: mixed, transactionTypes: mixed, statusDistribution: mixed}
     */
    public function summary(array $filters): array
    {
        return [
            'statistics' => $this->getSummaryStatistics($filters),
            'monthlyData' => $this->getMonthlyData($filters),
            'topCountries' => $this->getTopCountries($filters),
            'transactionTypes' => $this->getTransactionTypeStats($filters),
            'statusDistribution' => $this->getStatusDistribution($filters),
        ];
    }

    /**
     * Accounting users see approved transactions only, whatever the status filter says.
     */
    public function detailedTransactions(array $filters, bool $approvedOnly): LengthAwarePaginator
    {
        $query = PatentTransaction::with(['patent', 'transactionType', 'creator', 'approver'])
            // Accounting department can only see approved transactions
            ->when($approvedOnly, function ($q) {
                $q->where('status', 'approved');
            })
            ->when($filters['date_from'], function ($q) use ($filters) {
                $q->whereDate('created_at', '>=', $filters['date_from']);
            })
            ->when($filters['date_to'], function ($q) use ($filters) {
                $q->whereDate('created_at', '<=', $filters['date_to']);
            })
            ->when($filters['transaction_date_from'], function ($q) use ($filters) {
                $q->whereDate('transaction_date', '>=', $filters['transaction_date_from']);
            })
            ->when($filters['transaction_date_to'], function ($q) use ($filters) {
                $q->whereDate('transaction_date', '<=', $filters['transaction_date_to']);
            })
            ->when($filters['approval_date_from'], function ($q) use ($filters) {
                $q->whereDate('approved_at', '>=', $filters['approval_date_from']);
            })
            ->when($filters['approval_date_to'], function ($q) use ($filters) {
                $q->whereDate('approved_at', '<=', $filters['approval_date_to']);
            })
            // Only apply status filter if NOT accounting user (they always see only approved)
            ->when($filters['status'] && !$approvedOnly, function ($q) use ($filters) {
                $q->where('status', $filters['status']);
            })
            ->when($filters['bill_status'], function ($q) use ($filters) {
                $q->where('bill_status', $filters['bill_status']);
            })
            ->when($filters['country'], function ($q) use ($filters) {
                $q->where('country', $filters['country']);
            })
            ->when($filters['transaction_type_id'], function ($q) use ($filters) {
                $q->where('transaction_type_id', $filters['transaction_type_id']);
            })
            ->when($filters['patent_id'], function ($q) use ($filters) {
                $q->where('patent_id', $filters['patent_id']);
            })
            ->when($filters['search'], function ($q) use ($filters) {
                $searchTerm = $filters['search'];
                $q->where(function ($query) use ($searchTerm) {
                    $query->where('reference_no', 'like', "%{$searchTerm}%")
                        ->orWhere('aipt_ref', 'like', "%{$searchTerm}%")
                        ->orWhereHas('patent', function ($patentQuery) use ($searchTerm) {
                            $patentQuery->where('application_title', 'like', "%{$searchTerm}%");
                        });
                });
            })
            ->when(!empty($filters['created_by']), function ($q) use ($filters) {
                $q->where('created_by', $filters['created_by']);
            })
            ->when($filters['invoice_no'], function ($q) use ($filters) {
                $q->where('invoice_no', 'like', '%' . $filters['invoice_no'] . '%');
            })
            ->when($filters['bill_number'], function ($q) use ($filters) {
                $q->where('transaction_reference', 'like', '%' . $filters['bill_number'] . '%');
            });

        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = strtolower($filters['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        if (!in_array($sortBy, self::DETAILED_SORTS)) {
            $sortBy = 'created_at';
        }

        $baseTable = 'pt_transactions';
        if (in_array($sortBy, ['reference_no', 'aipt_ref', 'country', 'status', 'bill_status', 'invoice_no', 'transaction_date', 'approved_at', 'created_at'])) {
            $query->orderBy($sortBy, $sortOrder);
        } elseif ($sortBy === 'patent_title') {
            $query->orderByRaw('(SELECT application_title FROM pt_patent_tkts WHERE pt_patent_tkts.id = ' . $baseTable . '.patent_id LIMIT 1) ' . $sortOrder);
        } elseif ($sortBy === 'transaction_type') {
            $query->orderByRaw('(SELECT name FROM actions_type_transactions WHERE actions_type_transactions.id = ' . $baseTable . '.transaction_type_id LIMIT 1) ' . $sortOrder);
        } elseif ($sortBy === 'created_by_name') {
            $query->orderByRaw('(SELECT name FROM users WHERE users.id = ' . $baseTable . '.created_by LIMIT 1) ' . $sortOrder);
        } elseif ($sortBy === 'filing_no' || $sortBy === 'filing_date') {
            $query->orderBy('patent_id', $sortOrder);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query->paginate(50);
    }

    /**
     * Filter lists of the detailed report: transaction types, countries, patents and creators that have transactions.
     */
    public function detailedFilterOptions(): array
    {
        return [
            'transactionTypes' => ActionsTypeTransaction::where('department_id', self::PATENT_DEPARTMENT_ID)->get(),
            'countries' => $this->getCountriesList(),
            'patents' => $this->getPatentsList(),
            'users' => $this->getUsersList(),
        ];
    }

    public function financial(array $filters): array
    {
        return [
            'financialStats' => $this->getFinancialStatistics($filters),
            'currencyBreakdown' => $this->getCurrencyBreakdown($filters),
            'monthlyRevenue' => $this->getMonthlyRevenue($filters),
            'topEarningPatents' => $this->getTopEarningPatents($filters),
            'paymentMethodStats' => $this->getPaymentMethodStats($filters),
        ];
    }

    public function findPatent(int $patentId): PatentTicket
    {
        return PatentTicket::findOrFail($patentId);
    }

    /**
     * @return array{patentStats: array, transactions: \Illuminate\Support\Collection}
     */
    public function patentReport(int $patentId, array $filters): array
    {
        $patentStats = $this->getPatentStatistics($patentId, $filters);
        $transactions = PatentTransaction::with(['transactionType', 'creator', 'approver'])
            ->where('patent_id', $patentId)
            ->when($filters['date_from'], function ($q) use ($filters) {
                $q->where('transaction_date', '>=', $filters['date_from']);
            })
            ->when($filters['date_to'], function ($q) use ($filters) {
                $q->where('transaction_date', '<=', $filters['date_to']);
            })
            ->orderBy('transaction_date', 'desc')
            ->get();

        return compact('patentStats', 'transactions');
    }

    /**
     * Get summary report data for PDF.
     */
    public function summaryReportData(array $filters): array
    {
        return $this->summary($filters) + [
            'filters' => $filters,
            'generated_at' => now(),
        ];
    }

    /**
     * Get detailed report data for PDF.
     */
    public function detailedReportData(array $filters, bool $approvedOnly): array
    {
        return [
            'transactions' => $this->exportQuery($filters, $approvedOnly)->get(),
            'filters' => $filters,
            'generated_at' => now(),
        ];
    }

    /**
     * Get financial report data for PDF.
     */
    public function financialReportData(array $filters): array
    {
        return $this->financial($filters) + [
            'filters' => $filters,
            'generated_at' => now(),
        ];
    }

    /**
     * Rows for the CSV export (column title => value).
     */
    public function exportData(array $filters, bool $approvedOnly): array
    {
        $transactions = $this->exportQuery($filters, $approvedOnly)->get();

        $data = [];
        foreach ($transactions as $transaction) {
            $data[] = [
                'Reference No' => $transaction->reference_no,
                'AIPT Reference' => $transaction->aipt_ref,
                'Patent Title' => $transaction->patent->application_title ?? 'N/A',
                'Transaction Type' => $transaction->transactionType->name ?? 'N/A',
                'Country' => $transaction->country ?? 'N/A',
                'Amount (USD)' => $transaction->amount_usd,
                'Amount (Original)' => $transaction->amount,
                'Currency' => $transaction->currency,
                'Exchange Rate' => $transaction->exchange_rate,
                'Transaction Date' => $transaction->transaction_date,
                'Status' => $transaction->status,
                'Bill Status' => $transaction->bill_status,
                'Invoice Number' => $transaction->invoice_no ?? 'N/A',
                'Bill Number' => $transaction->transaction_reference ?? 'N/A',
                'Payment Method' => $transaction->payment_method ?? 'N/A',
                'Description' => $transaction->description ?? 'N/A',
                'Created By' => $transaction->creator->name ?? 'N/A',
                'Created At' => $transaction->created_at,
                // Use accessors so we fall back to patent + country if country_detail_id is missing
                'filing_no' => $transaction->filing_no ?? 'N/A',
                'filing_date' => $transaction->filing_date ?? 'N/A',
            ];
        }

        return $data;
    }

    /**
     * @return array{analysis: array, trends: array, patterns: array, correlations: array, seasonality: array}
     */
    public function transactionAnalysis(array $filters): array
    {
        return [
            'analysis' => $this->getTransactionAnalysis($filters),
            'trends' => $this->getTransactionTrends($filters),
            'patterns' => $this->getTransactionPatterns($filters),
            'correlations' => $this->getTransactionCorrelations($filters),
            'seasonality' => $this->getSeasonalityAnalysis($filters),
        ];
    }

    /**
     * @return array{probabilities: array, riskAnalysis: array, successRates: array, failureAnalysis: array, predictiveModels: array}
     */
    public function probabilityAnalysis(array $filters): array
    {
        return [
            'probabilities' => $this->getTransactionProbabilities($filters),
            'riskAnalysis' => $this->getRiskAnalysis($filters),
            'successRates' => $this->getSuccessRates($filters),
            'failureAnalysis' => $this->getFailureAnalysis($filters),
            'predictiveModels' => $this->getPredictiveModels($filters),
        ];
    }

    /**
     * @return array{forecasts: array, revenueProjections: array, demandForecasting: array, scenarioAnalysis: array, accuracyMetrics: array}
     */
    public function forecasting(array $filters): array
    {
        return [
            'forecasts' => $this->getTransactionForecasts($filters),
            'revenueProjections' => $this->getRevenueProjections($filters),
            'demandForecasting' => $this->getDemandForecasting($filters),
            'scenarioAnalysis' => $this->getScenarioAnalysis($filters),
            'accuracyMetrics' => $this->getForecastingAccuracy($filters),
        ];
    }

    /**
     * Shared by the detailed PDF and the CSV export.
     */
    private function exportQuery(array $filters, bool $approvedOnly)
    {
        $query = PatentTransaction::with(['patent', 'transactionType', 'creator', 'approver']);

        // Accounting department can only export approved transactions
        if ($approvedOnly) {
            $query->where('status', 'approved');
        }

        $this->applyFilters($query, $filters);
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        if (in_array($sortBy, self::EXPORT_SORTS)) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query;
    }

    /**
     * Get summary statistics.
     */
    private function getSummaryStatistics($filters)
    {
        $query = PatentTransaction::query();
        $this->applyFilters($query, $filters);

        return [
            'total_transactions' => $query->count(),
            'total_amount_usd' => $query->sum('amount_usd'),
            'average_transaction' => $query->avg('amount_usd'),
            'pending_transactions' => $query->clone()->where('status', 'pending')->count(),
            'approved_transactions' => $query->clone()->where('status', 'approved')->count(),
            'paid_transactions' => $query->clone()->where('status', 'paid')->count(),
            'rejected_transactions' => $query->clone()->where('status', 'rejected')->count(),
            'total_patents' => $query->clone()->distinct('patent_id')->count('patent_id'),
            'unique_countries' => $query->clone()->distinct('country')->count('country'),
        ];
    }

    /**
     * Get monthly transaction data.
     */
    private function getMonthlyData($filters)
    {
        $query = PatentTransaction::select(
            DB::raw('DATE_FORMAT(transaction_date, "%Y-%m") as month'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount_usd) as total_amount')
        )
            ->whereNotNull('transaction_date');

        $this->applyFilters($query, $filters);

        return $query->groupBy('month')
            ->orderBy('month')
            ->get();
    }

    /**
     * Get top countries by transaction count.
     */
    private function getTopCountries($filters)
    {
        $query = PatentTransaction::select(
            'country',
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount_usd) as total_amount')
        )
            ->whereNotNull('country');

        $this->applyFilters($query, $filters);

        return $query->groupBy('country')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();
    }

    /**
     * Get transaction type statistics.
     */
    private function getTransactionTypeStats($filters)
    {
        $query = PatentTransaction::with('transactionType')
            ->select(
                'transaction_type_id',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(amount_usd) as total_amount')
            );

        $this->applyFilters($query, $filters);

        return $query->groupBy('transaction_type_id')
            ->orderBy('count', 'desc')
            ->get();
    }

    /**
     * Get status distribution.
     */
    private function getStatusDistribution($filters)
    {
        $query = PatentTransaction::select(
            'status',
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount_usd) as total_amount')
        );

        $this->applyFilters($query, $filters);

        return $query->groupBy('status')
            ->orderBy('count', 'desc')
            ->get();
    }

    /**
     * Get financial statistics.
     */
    private function getFinancialStatistics($filters)
    {
        $query = PatentTransaction::query();
        $this->applyFilters($query, $filters);

        return [
            'total_revenue' => $query->clone()->where('status', 'paid')->sum('amount_usd'),
            'pending_revenue' => $query->clone()->where('status', 'pending')->sum('amount_usd'),
            'approved_revenue' => $query->clone()->where('status', 'approved')->sum('amount_usd'),
            'rejected_amount' => $query->clone()->where('status', 'rejected')->sum('amount_usd'),
            'average_transaction_value' => $query->clone()->avg('amount_usd'),
            'highest_transaction' => $query->clone()->max('amount_usd'),
            'lowest_transaction' => $query->clone()->min('amount_usd'),
        ];
    }

    /**
     * Get currency breakdown.
     */
    private function getCurrencyBreakdown($filters)
    {
        $query = PatentTransaction::select(
            'currency',
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount_usd) as total_amount_usd'),
            DB::raw('SUM(amount) as total_amount_original')
        );

        $this->applyFilters($query, $filters);

        return $query->groupBy('currency')
            ->orderBy('total_amount_usd', 'desc')
            ->get();
    }

    /**
     * Get monthly revenue data.
     */
    private function getMonthlyRevenue($filters)
    {
        $query = PatentTransaction::select(
            DB::raw('DATE_FORMAT(transaction_date, "%Y-%m") as month'),
            DB::raw('SUM(CASE WHEN status = "paid" THEN amount_usd ELSE 0 END) as paid_amount'),
            DB::raw('SUM(CASE WHEN status = "pending" THEN amount_usd ELSE 0 END) as pending_amount'),
            DB::raw('SUM(CASE WHEN status = "approved" THEN amount_usd ELSE 0 END) as approved_amount')
        )
            ->whereNotNull('transaction_date');

        $this->applyFilters($query, $filters);

        return $query->groupBy('month')
            ->orderBy('month')
            ->get();
    }

    /**
     * Get top earning patents.
     */
    private function getTopEarningPatents($filters)
    {
        $query = PatentTransaction::with('patent')
            ->select(
                'patent_id',
                DB::raw('COUNT(*) as transaction_count'),
                DB::raw('SUM(amount_usd) as total_amount')
            );

        $this->applyFilters($query, $filters);

        return $query->groupBy('patent_id')
            ->orderBy('total_amount', 'desc')
            ->limit(10)
            ->get();
    }

    /**
     * Get payment method statistics.
     */
    private function getPaymentMethodStats($filters)
    {
        $query = PatentTransaction::select(
            'payment_method',
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount_usd) as total_amount')
        )
            ->whereNotNull('payment_method');

        $this->applyFilters($query, $filters);

        return $query->groupBy('payment_method')
            ->orderBy('count', 'desc')
            ->get();
    }

    /**
     * Get patent-specific statistics.
     */
    private function getPatentStatistics($patentId, $filters)
    {
        $query = PatentTransaction::where('patent_id', $patentId);
        $this->applyFilters($query, $filters);

        return [
            'total_transactions' => $query->count(),
            'total_amount' => $query->sum('amount_usd'),
            'paid_amount' => $query->clone()->where('status', 'paid')->sum('amount_usd'),
            'pending_amount' => $query->clone()->where('status', 'pending')->sum('amount_usd'),
            'first_transaction' => $query->clone()->min('transaction_date'),
            'last_transaction' => $query->clone()->max('transaction_date'),
            'average_transaction' => $query->clone()->avg('amount_usd'),
        ];
    }

    /**
     * Apply filters to query.
     */
    private function applyFilters($query, $filters)
    {
        if ($filters['date_from']) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if ($filters['date_to']) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }
        if ($filters['transaction_date_from']) {
            $query->whereDate('transaction_date', '>=', $filters['transaction_date_from']);
        }
        if ($filters['transaction_date_to']) {
            $query->whereDate('transaction_date', '<=', $filters['transaction_date_to']);
        }
        // فلترة approved_at

        if ($filters['approval_date_from']) {
            $query->whereDate('approved_at', '>=', $filters['approval_date_from']);
        }

        if ($filters['approval_date_to']) {
            $query->whereDate('approved_at', '<=', $filters['approval_date_to']);
        }

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }
        if ($filters['bill_status']) {
            $query->where('bill_status', $filters['bill_status']);
        }
        if ($filters['country']) {
            $query->where('country', $filters['country']);
        }
        if ($filters['transaction_type_id']) {
            $query->where('transaction_type_id', $filters['transaction_type_id']);
        }
        if ($filters['patent_id']) {
            $query->where('patent_id', $filters['patent_id']);
        }
        if (!empty($filters['created_by'])) {
            $query->where('created_by', $filters['created_by']);
        }
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('reference_no', 'like', "%{$searchTerm}%")
                    ->orWhere('aipt_ref', 'like', "%{$searchTerm}%")
                    ->orWhereHas('patent', function ($patentQuery) use ($searchTerm) {
                        $patentQuery->where('application_title', 'like', "%{$searchTerm}%");
                    });
            });
        }
        if (!empty($filters['invoice_no'])) {
            $query->where('invoice_no', 'like', '%' . $filters['invoice_no'] . '%');
        }
        if (!empty($filters['bill_number'])) {
            $query->where('transaction_reference', 'like', '%' . $filters['bill_number'] . '%');
        }
    }

    /**
     * Get countries list for filters.
     */
    private function getCountriesList()
    {
        return PatentTransaction::select('country')
            ->whereNotNull('country')
            ->distinct()
            ->orderBy('country')
            ->pluck('country');
    }

    /**
     * Get patents list for filters.
     */
    private function getPatentsList()
    {
        // Get patents that have transactions
        return DB::table('pt_patent_tkts')
            ->join('pt_transactions', 'pt_patent_tkts.id', '=', 'pt_transactions.patent_id')
            ->select('pt_patent_tkts.id', 'pt_patent_tkts.aipt_ref', 'pt_patent_tkts.application_title')
            ->distinct()
            ->orderBy('pt_patent_tkts.aipt_ref')
            ->get();
    }

    /**
     * Get users list for filters (users who created transactions).
     */
    private function getUsersList()
    {
        return DB::table('pt_transactions')
            ->join('users', 'pt_transactions.created_by', '=', 'users.id')
            ->whereNotNull('pt_transactions.created_by')
            ->select('users.id', 'users.name')
            ->distinct()
            ->orderBy('users.name')
            ->get();
    }

    /**
     * Get transaction analysis data.
     */
    private function getTransactionAnalysis($filters)
    {
        $query = PatentTransaction::query();
        $this->applyFilters($query, $filters);

        $transactions = $query->get();

        return [
            'total_transactions' => $transactions->count(),
            'average_amount' => $transactions->avg('amount_usd'),
            'median_amount' => $transactions->median('amount_usd'),
            'standard_deviation' => $this->calculateStandardDeviation($transactions->pluck('amount_usd')),
            'variance' => $this->calculateVariance($transactions->pluck('amount_usd')),
            'coefficient_of_variation' => $this->calculateCoefficientOfVariation($transactions->pluck('amount_usd')),
            'skewness' => $this->calculateSkewness($transactions->pluck('amount_usd')),
            'kurtosis' => $this->calculateKurtosis($transactions->pluck('amount_usd')),
            'quartiles' => $this->calculateQuartiles($transactions->pluck('amount_usd')),
            'outliers' => $this->detectOutliers($transactions->pluck('amount_usd')),
        ];
    }

    /**
     * Get transaction trends.
     */
    private function getTransactionTrends($filters)
    {
        $query = PatentTransaction::select(
            DB::raw('DATE_FORMAT(transaction_date, "%Y-%m") as month'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount_usd) as total_amount'),
            DB::raw('AVG(amount_usd) as avg_amount')
        )
            ->whereNotNull('transaction_date');

        $this->applyFilters($query, $filters);

        $monthlyData = $query->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'monthly_data' => $monthlyData,
            'growth_rate' => $this->calculateGrowthRate($monthlyData->pluck('total_amount')),
            'trend_direction' => $this->determineTrendDirection($monthlyData->pluck('total_amount')),
            'seasonal_index' => $this->calculateSeasonalIndex($monthlyData),
        ];
    }

    /**
     * Get transaction patterns.
     */
    private function getTransactionPatterns($filters)
    {
        $query = PatentTransaction::query();
        $this->applyFilters($query, $filters);

        return [
            'day_of_week_pattern' => $this->getDayOfWeekPattern($query),
            'hour_pattern' => $this->getHourPattern($query),
            'month_pattern' => $this->getMonthPattern($query),
            'quarter_pattern' => $this->getQuarterPattern($query),
            'payment_method_pattern' => $this->getPaymentMethodPattern($query),
            'status_pattern' => $this->getStatusPattern($query),
        ];
    }

    /**
     * Get transaction correlations.
     */
    private function getTransactionCorrelations($filters)
    {
        $query = PatentTransaction::query();
        $this->applyFilters($query, $filters);

        $transactions = $query->get();

        return [
            'amount_vs_time' => $this->calculateCorrelation(
                $transactions->pluck('amount_usd'),
                $transactions->pluck('created_at')->map(fn($date) => $date->timestamp)
            ),
            'amount_vs_country' => $this->getAmountCountryCorrelation($transactions),
            'amount_vs_type' => $this->getAmountTypeCorrelation($transactions),
            'status_vs_amount' => $this->getStatusAmountCorrelation($transactions),
        ];
    }

    /**
     * Get seasonality analysis.
     */
    private function getSeasonalityAnalysis($filters)
    {
        $query = PatentTransaction::select(
            DB::raw('MONTH(transaction_date) as month'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount_usd) as total_amount')
        )
            ->whereNotNull('transaction_date');

        $this->applyFilters($query, $filters);

        $monthlyData = $query->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'monthly_seasonality' => $monthlyData,
            'peak_months' => $this->identifyPeakMonths($monthlyData),
            'low_months' => $this->identifyLowMonths($monthlyData),
            'seasonal_strength' => $this->calculateSeasonalStrength($monthlyData),
        ];
    }

    /**
     * Get transaction probabilities.
     */
    private function getTransactionProbabilities($filters)
    {
        $query = PatentTransaction::query();
        $this->applyFilters($query, $filters);

        $transactions = $query->get();

        return [
            'approval_probability' => $this->calculateApprovalProbability($transactions),
            'payment_probability' => $this->calculatePaymentProbability($transactions),
            'rejection_probability' => $this->calculateRejectionProbability($transactions),
            'amount_probability_distribution' => $this->getAmountProbabilityDistribution($transactions),
            'country_success_probability' => $this->getCountrySuccessProbability($transactions),
            'type_success_probability' => $this->getTypeSuccessProbability($transactions),
        ];
    }

    /**
     * Get risk analysis.
     */
    private function getRiskAnalysis($filters)
    {
        $query = PatentTransaction::query();
        $this->applyFilters($query, $filters);

        $transactions = $query->get();

        return [
            'high_risk_transactions' => $this->identifyHighRiskTransactions($transactions),
            'risk_factors' => $this->identifyRiskFactors($transactions),
            'risk_score_distribution' => $this->calculateRiskScoreDistribution($transactions),
            'mitigation_strategies' => $this->getMitigationStrategies($transactions),
        ];
    }

    /**
     * Get success rates.
     */
    private function getSuccessRates($filters)
    {
        $query = PatentTransaction::query();
        $this->applyFilters($query, $filters);

        $transactions = $query->get();

        return [
            'overall_success_rate' => $this->calculateOverallSuccessRate($transactions),
            'country_success_rates' => $this->calculateCountrySuccessRates($transactions),
            'type_success_rates' => $this->calculateTypeSuccessRates($transactions),
            'time_based_success_rates' => $this->calculateTimeBasedSuccessRates($transactions),
        ];
    }

    /**
     * Get failure analysis.
     */
    private function getFailureAnalysis($filters)
    {
        $query = PatentTransaction::where('status', 'rejected');
        $this->applyFilters($query, $filters);

        $failedTransactions = $query->get();

        return [
            'failure_rate' => $this->calculateFailureRate($failedTransactions),
            'common_failure_reasons' => $this->getCommonFailureReasons($failedTransactions),
            'failure_patterns' => $this->getFailurePatterns($failedTransactions),
            'recovery_strategies' => $this->getRecoveryStrategies($failedTransactions),
        ];
    }

    /**
     * Get predictive models.
     */
    private function getPredictiveModels($filters)
    {
        $query = PatentTransaction::query();
        $this->applyFilters($query, $filters);

        $transactions = $query->get();

        return [
            'linear_regression_model' => $this->buildLinearRegressionModel($transactions),
            'decision_tree_model' => $this->buildDecisionTreeModel($transactions),
            'neural_network_model' => $this->buildNeuralNetworkModel($transactions),
            'model_accuracy' => $this->calculateModelAccuracy($transactions),
        ];
    }

    /**
     * Get transaction forecasts.
     */
    private function getTransactionForecasts($filters)
    {
        $query = PatentTransaction::select(
            DB::raw('DATE_FORMAT(transaction_date, "%Y-%m") as month'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount_usd) as total_amount')
        )
            ->whereNotNull('transaction_date');

        $this->applyFilters($query, $filters);

        $historicalData = $query->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'next_month_forecast' => $this->forecastNextMonth($historicalData),
            'next_quarter_forecast' => $this->forecastNextQuarter($historicalData),
            'next_year_forecast' => $this->forecastNextYear($historicalData),
            'confidence_intervals' => $this->calculateConfidenceIntervals($historicalData),
        ];
    }

    /**
     * Get revenue projections.
     */
    private function getRevenueProjections($filters)
    {
        $query = PatentTransaction::where('status', 'paid')
            ->select(
                DB::raw('DATE_FORMAT(transaction_date, "%Y-%m") as month'),
                DB::raw('SUM(amount_usd) as revenue')
            )
            ->whereNotNull('transaction_date');

        $this->applyFilters($query, $filters);

        $revenueData = $query->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'monthly_revenue_forecast' => $this->forecastMonthlyRevenue($revenueData),
            'quarterly_revenue_forecast' => $this->forecastQuarterlyRevenue($revenueData),
            'annual_revenue_forecast' => $this->forecastAnnualRevenue($revenueData),
            'revenue_growth_rate' => $this->calculateRevenueGrowthRate($revenueData),
        ];
    }

    /**
     * Get demand forecasting.
     */
    private function getDemandForecasting($filters)
    {
        $query = PatentTransaction::select(
            DB::raw('DATE_FORMAT(transaction_date, "%Y-%m") as month'),
            DB::raw('COUNT(*) as demand')
        )
            ->whereNotNull('transaction_date');

        $this->applyFilters($query, $filters);

        $demandData = $query->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'demand_forecast' => $this->forecastDemand($demandData),
            'capacity_planning' => $this->planCapacity($demandData),
            'resource_allocation' => $this->allocateResources($demandData),
        ];
    }

    /**
     * Get scenario analysis.
     */
    private function getScenarioAnalysis($filters)
    {
        return [
            'best_case_scenario' => $this->calculateBestCaseScenario($filters),
            'worst_case_scenario' => $this->calculateWorstCaseScenario($filters),
            'most_likely_scenario' => $this->calculateMostLikelyScenario($filters),
            'scenario_probabilities' => $this->calculateScenarioProbabilities($filters),
        ];
    }

    /**
     * Get forecasting accuracy.
     */
    private function getForecastingAccuracy($filters)
    {
        return [
            'mae' => $this->calculateMAE($filters), // Mean Absolute Error
            'rmse' => $this->calculateRMSE($filters), // Root Mean Square Error
            'mape' => $this->calculateMAPE($filters), // Mean Absolute Percentage Error
            'accuracy_score' => $this->calculateAccuracyScore($filters),
        ];
    }

    // Statistical calculation methods
    private function calculateStandardDeviation($values)
    {
        $mean = $values->avg();
        $variance = $values->map(fn($x) => pow($x - $mean, 2))->avg();
        return sqrt($variance);
    }

    private function calculateVariance($values)
    {
        $mean = $values->avg();
        return $values->map(fn($x) => pow($x - $mean, 2))->avg();
    }

    private function calculateCoefficientOfVariation($values)
    {
        $mean = $values->avg();
        $stdDev = $this->calculateStandardDeviation($values);
        return $mean != 0 ? $stdDev / $mean : 0;
    }

    private function calculateSkewness($values)
    {
        $mean = $values->avg();
        $stdDev = $this->calculateStandardDeviation($values);
        $n = $values->count();

        if ($stdDev == 0) return 0;

        $skewness = $values->map(fn($x) => pow(($x - $mean) / $stdDev, 3))->sum() / $n;
        return $skewness;
    }

    private function calculateKurtosis($values)
    {
        $mean = $values->avg();
        $stdDev = $this->calculateStandardDeviation($values);
        $n = $values->count();

        if ($stdDev == 0) return 0;

        $kurtosis = $values->map(fn($x) => pow(($x - $mean) / $stdDev, 4))->sum() / $n;
        return $kurtosis - 3; // Excess kurtosis
    }

    private function calculateQuartiles($values)
    {
        $sorted = $values->sort()->values();
        $n = $sorted->count();

        return [
            'q1' => $sorted->get(floor($n * 0.25)),
            'q2' => $sorted->get(floor($n * 0.5)),
            'q3' => $sorted->get(floor($n * 0.75)),
        ];
    }

    private function detectOutliers($values)
    {
        $quartiles = $this->calculateQuartiles($values);
        $iqr = $quartiles['q3'] - $quartiles['q1'];
        $lowerBound = $quartiles['q1'] - 1.5 * $iqr;
        $upperBound = $quartiles['q3'] + 1.5 * $iqr;

        return $values->filter(fn($x) => $x < $lowerBound || $x > $upperBound)->values();
    }

    // Additional helper methods for advanced analytics
    private function calculateGrowthRate($values)
    {
        if ($values->count() < 2) return 0;

        $first = $values->first();
        $last = $values->last();

        return $first != 0 ? (($last - $first) / $first) * 100 : 0;
    }

    private function determineTrendDirection($values)
    {
        if ($values->count() < 2) return 'insufficient_data';

        $first = $values->first();
        $last = $values->last();

        if ($last > $first) return 'increasing';
        if ($last < $first) return 'decreasing';
        return 'stable';
    }

    private function calculateSeasonalIndex($monthlyData)
    {
        $total = $monthlyData->sum('total_amount');
        $average = $total / 12;

        return $monthlyData->mapWithKeys(function ($item) use ($average) {
            return [$item->month => $average != 0 ? $item->total_amount / $average : 0];
        });
    }

    // Placeholder methods for complex calculations
    private function getDayOfWeekPattern($query)
    {
        return [];
    }
    private function getHourPattern($query)
    {
        return [];
    }
    private function getMonthPattern($query)
    {
        return [];
    }
    private function getQuarterPattern($query)
    {
        return [];
    }
    private function getPaymentMethodPattern($query)
    {
        return [];
    }
    private function getStatusPattern($query)
    {
        return [];
    }
    private function calculateCorrelation($x, $y)
    {
        return 0;
    }
    private function getAmountCountryCorrelation($transactions)
    {
        return [];
    }
    private function getAmountTypeCorrelation($transactions)
    {
        return [];
    }
    private function getStatusAmountCorrelation($transactions)
    {
        return [];
    }
    private function identifyPeakMonths($monthlyData)
    {
        return [];
    }
    private function identifyLowMonths($monthlyData)
    {
        return [];
    }
    private function calculateSeasonalStrength($monthlyData)
    {
        return 0;
    }
    private function calculateApprovalProbability($transactions)
    {
        return 0;
    }
    private function calculatePaymentProbability($transactions)
    {
        return 0;
    }
    private function calculateRejectionProbability($transactions)
    {
        return 0;
    }
    private function getAmountProbabilityDistribution($transactions)
    {
        return [];
    }
    private function getCountrySuccessProbability($transactions)
    {
        return [];
    }
    private function getTypeSuccessProbability($transactions)
    {
        return [];
    }
    private function identifyHighRiskTransactions($transactions)
    {
        return [];
    }
    private function identifyRiskFactors($transactions)
    {
        return [];
    }
    private function calculateRiskScoreDistribution($transactions)
    {
        return [];
    }
    private function getMitigationStrategies($transactions)
    {
        return [];
    }
    private function calculateOverallSuccessRate($transactions)
    {
        return 0;
    }
    private function calculateCountrySuccessRates($transactions)
    {
        return [];
    }
    private function calculateTypeSuccessRates($transactions)
    {
        return [];
    }
    private function calculateTimeBasedSuccessRates($transactions)
    {
        return [];
    }
    private function calculateFailureRate($failedTransactions)
    {
        return 0;
    }
    private function getCommonFailureReasons($failedTransactions)
    {
        return [];
    }
    private function getFailurePatterns($failedTransactions)
    {
        return [];
    }
    private function getRecoveryStrategies($failedTransactions)
    {
        return [];
    }
    private function buildLinearRegressionModel($transactions)
    {
        return [];
    }
    private function buildDecisionTreeModel($transactions)
    {
        return [];
    }
    private function buildNeuralNetworkModel($transactions)
    {
        return [];
    }
    private function calculateModelAccuracy($transactions)
    {
        return 0;
    }
    private function forecastNextMonth($historicalData)
    {
        if ($historicalData->count() > 0) {
            return $historicalData->avg('count') * 1.05; // 5% growth assumption
        }
        return 0;
    }
    private function forecastNextQuarter($historicalData)
    {
        if ($historicalData->count() > 0) {
            return $historicalData->sum('count') * 1.1; // 10% growth assumption
        }
        return 0;
    }
    private function forecastNextYear($historicalData)
    {
        if ($historicalData->count() > 0) {
            return $historicalData->sum('count') * 1.2; // 20% growth assumption
        }
        return 0;
    }
    private function calculateConfidenceIntervals($historicalData)
    {
        return [];
    }
    private function forecastMonthlyRevenue($revenueData)
    {
        if ($revenueData->count() > 0) {
            return $revenueData->avg('revenue') * 1.1; // 10% growth assumption
        }
        return 0;
    }
    private function forecastQuarterlyRevenue($revenueData)
    {
        if ($revenueData->count() > 0) {
            return $revenueData->sum('revenue') * 1.15; // 15% growth assumption
        }
        return 0;
    }
    private function forecastAnnualRevenue($revenueData)
    {
        if ($revenueData->count() > 0) {
            return $revenueData->sum('revenue') * 1.2; // 20% growth assumption
        }
        return 0;
    }
    private function calculateRevenueGrowthRate($revenueData)
    {
        if ($revenueData->count() > 1) {
            $first = $revenueData->first()->revenue;
            $last = $revenueData->last()->revenue;
            return $first != 0 ? (($last - $first) / $first) * 100 : 0;
        }
        return 0;
    }
    private function forecastDemand($demandData)
    {
        return [];
    }
    private function planCapacity($demandData)
    {
        return [];
    }
    private function allocateResources($demandData)
    {
        return [];
    }
    private function calculateBestCaseScenario($filters)
    {
        return [];
    }
    private function calculateWorstCaseScenario($filters)
    {
        return [];
    }
    private function calculateMostLikelyScenario($filters)
    {
        return [];
    }
    private function calculateScenarioProbabilities($filters)
    {
        return [];
    }
    private function calculateMAE($filters)
    {
        return 0;
    }
    private function calculateRMSE($filters)
    {
        return 0;
    }
    private function calculateMAPE($filters)
    {
        return 0;
    }
    private function calculateAccuracyScore($filters)
    {
        return 0;
    }
}
