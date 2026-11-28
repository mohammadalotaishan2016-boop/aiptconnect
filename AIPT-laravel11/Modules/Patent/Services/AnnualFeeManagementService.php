<?php

namespace Modules\Patent\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use Modules\Patent\Support\OfficialFeePenaltyCalculator;
use Modules\Patent\Support\OfficialFeeDueDateCalculator;
use Modules\Patent\Support\OfficialFeeRuleContext;

/**
 * Comprehensive Annual Fee Management Service
 * 
 * Handles all annual fee operations including:
 * - Fee calculation with country-specific rules
 * - Client confirmation workflow
 * - Payment processing
 * - Transaction integration
 * - Notification management
 * - Reporting and analytics
 */
class AnnualFeeManagementService
{
    /**
     * Status constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_PAID = 'paid';
    const STATUS_OVERDUE = 'overdue';
    const STATUS_WAIVED = 'waived';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_PARTIALLY_PAID = 'partially_paid';
    const STATUS_PAID_BY_THIRD_PARTY = 'paid_by_third_party';

    /**
     * Statuses that mean the fee is settled (no further payment chase).
     */
    public static function settledStatuses(): array
    {
        return [
            self::STATUS_PAID,
            self::STATUS_PAID_BY_THIRD_PARTY,
            self::STATUS_WAIVED,
            self::STATUS_CANCELLED,
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => __('Pending'),
            self::STATUS_PAID => __('Paid'),
            self::STATUS_OVERDUE => __('Overdue'),
            self::STATUS_WAIVED => __('Waived'),
            self::STATUS_PARTIALLY_PAID => __('Partially Paid'),
            self::STATUS_CANCELLED => __('Cancelled'),
            self::STATUS_PAID_BY_THIRD_PARTY => __('Paid by a third Party'),
        ];
    }

    /**
     * Client confirmation status constants
     */
    const CONFIRMATION_PENDING = 'pending';
    const CONFIRMATION_SENT = 'sent';
    const CONFIRMATION_CONFIRMED = 'confirmed';
    const CONFIRMATION_DECLINED = 'declined';
    const CONFIRMATION_THIRD_PARTY = 'paid_by_third_party';

    /** "Our Office Countries" filter on the deadlines list (pt_countries.name). */
    const OFFICE_COUNTRIES = [
        'Egypt', 'Saudi Arabia', 'Qatar', 'Oman', 'Bahrain', 'Kuwait', 'Jordan', 'Iraq',
        'Nigeria', 'Algeria', 'United Arab Emirates', 'OAPI', 'ARIPO', 'South Africa', 'Morocco', 'Tunisia',
    ];

    /** GCC member states + the GCC patent office itself (pt_countries.name). */
    const GCC_COUNTRIES = [
        'Saudi Arabia', 'United Arab Emirates', 'Qatar', 'Oman', 'Bahrain', 'Kuwait', 'GCC',
    ];

    /** Country groups for the deadlines list filter: key => [label, country names]. */
    public static function countryGroups(): array
    {
        return [
            'office' => [__('Our Office Countries'), self::OFFICE_COUNTRIES],
            'gcc' => [__('GCC Countries'), self::GCC_COUNTRIES],
        ];
    }

    /** Final client answers; changing one of these to another status requires a reason. */
    const CONFIRMATION_DECIDED = [self::CONFIRMATION_CONFIRMED, self::CONFIRMATION_DECLINED, self::CONFIRMATION_THIRD_PARTY];

    /** Separators for the change reason / decision reference inside a history description. */
    const CHANGE_REASON_MARKER = ' - Change reason: ';
    const REFERENCE_MARKER = ' - Ref: ';
    const CONFIRMATION_NO_RESPONSE = 'no_response';
    const CONFIRMATION_ESCALATED = 'escalated';

    /**
     * Priority constants
     */
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_CRITICAL = 'critical';

    /**
     * Get comprehensive dashboard statistics
     */
    public function getDashboardStatistics(array $filters = []): array
    {
        $baseQuery = DB::table('pt_annual_fee_deadlines as afd')
            ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
            ->join('pt_countries as c', 'afd.country_id', '=', 'c.id');

        // Apply filters
        $baseQuery = $this->applyFilters($baseQuery, $filters);

        $today = Carbon::today();
        $thirtyDays = Carbon::today()->addDays(30);
        $sixtyDays = Carbon::today()->addDays(60);
        $ninetyDays = Carbon::today()->addDays(90);

        return [
            // Status Counts
            'total_deadlines' => (clone $baseQuery)->count(),
            'pending_deadlines' => (clone $baseQuery)->where('afd.status', 'pending')->count(),
            'paid_deadlines' => (clone $baseQuery)->where('afd.status', 'paid')->count(),
            'overdue_deadlines' => (clone $baseQuery)->where('afd.status', 'overdue')->count(),
            'waived_deadlines' => (clone $baseQuery)->where('afd.status', 'waived')->count(),
            'partially_paid_deadlines' => (clone $baseQuery)->where('afd.status', 'partially_paid')->count(),

            // Time-based counts
            'due_within_30_days' => (clone $baseQuery)
                ->where('afd.status', 'pending')
                ->whereBetween('afd.due_date', [$today, $thirtyDays])
                ->count(),
            'due_within_60_days' => (clone $baseQuery)
                ->where('afd.status', 'pending')
                ->whereBetween('afd.due_date', [$today, $sixtyDays])
                ->count(),
            'due_within_90_days' => (clone $baseQuery)
                ->where('afd.status', 'pending')
                ->whereBetween('afd.due_date', [$today, $ninetyDays])
                ->count(),

            // Client Confirmation Status
            'pending_confirmation' => (clone $baseQuery)
                ->where('afd.status', 'pending')
                ->where(function ($q) {
                    $q->where('afd.client_confirmation_status', 'pending')
                      ->orWhereNull('afd.client_confirmation_status');
                })
                ->count(),
            'awaiting_response' => (clone $baseQuery)
                ->where('afd.client_confirmation_status', 'sent')
                ->count(),
            'confirmed_by_client' => (clone $baseQuery)
                ->where('afd.client_confirmation_status', 'confirmed')
                ->where('afd.status', 'pending')
                ->count(),
            'declined_by_client' => (clone $baseQuery)
                ->where('afd.client_confirmation_status', 'declined')
                ->count(),

            // Financial Summary
            'total_amount_due' => (clone $baseQuery)
                ->whereIn('afd.status', ['pending', 'overdue', 'partially_paid'])
                ->sum('afd.total_amount_due'),
            'total_amount_paid' => $this->calculateTotalAmountPaid($baseQuery),
            'total_outstanding' => (clone $baseQuery)
                ->whereIn('afd.status', ['pending', 'overdue', 'partially_paid'])
                ->sum(DB::raw('afd.total_amount_due - COALESCE((SELECT SUM(amount_usd) FROM pt_annual_fee_payments WHERE deadline_id = afd.id), 0)')),
            'total_overdue_amount' => (clone $baseQuery)
                ->where('afd.status', 'overdue')
                ->sum('afd.total_amount_due'),
            'total_late_fees' => $this->calculateTotalLateFees($baseQuery),

            // Priority Distribution
            'critical_priority' => (clone $baseQuery)
                ->where('afd.status', '!=', 'paid')
                ->where(function ($q) use ($today) {
                    $q->where('afd.status', 'overdue')
                      ->orWhere('afd.due_date', '<=', $today->copy()->addDays(7));
                })
                ->count(),
            'high_priority' => (clone $baseQuery)
                ->where('afd.status', 'pending')
                ->whereBetween('afd.due_date', [$today->copy()->addDays(8), $today->copy()->addDays(30)])
                ->count(),
        ];
    }

    /**
     * Get deadlines list with advanced filtering and sorting
     */
    public function getDeadlinesList(array $filters = [], int $perPage = 25): \Illuminate\Pagination\LengthAwarePaginator
    {
        return $this->deadlinesListQuery($filters)->paginate($perPage);
    }

    /**
     * Every deadline matching the list filters, unpaginated (Excel export).
     */
    public function getAllDeadlines(array $filters = []): \Illuminate\Support\Collection
    {
        return $this->deadlinesListQuery($filters)->get();
    }

    private function deadlinesListQuery(array $filters): \Illuminate\Database\Query\Builder
    {
        $query = DB::table('pt_annual_fee_deadlines as afd')
            ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
            ->join('pt_countries as c', 'afd.country_id', '=', 'c.id')
            ->leftJoin('pt_clients_fks as cf', function ($join) {
                $join->on('cf.table_id', '=', 'pt.id')
                     ->where('cf.table_type', '=', 'pt_patent_tkts');
            })
            ->leftJoin('pt_clients as cl', 'cl.id', '=', 'cf.pt_client_id');
        
        // Conditionally join associates if column exists
        // Default to false - only join if we can verify column exists
        $hasAssociateColumn = false;
        try {
            // Try a test query to see if column exists
            DB::table('pt_annual_fee_deadlines')->select('associate_id')->limit(1)->get();
            $hasAssociateColumn = true;
        } catch (\Exception $e) {
            // Column doesn't exist, skip join
            $hasAssociateColumn = false;
        }
        
        // Only join if column definitely exists
        if ($hasAssociateColumn) {
            $query->leftJoin('pt_associates as assoc', 'assoc.id', '=', 'afd.associate_id');
        }
        
        // Conditionally join transactions if column exists
        $hasTransactionColumn = DB::getSchemaBuilder()->hasColumn('pt_annual_fee_deadlines', 'transaction_id');
        if ($hasTransactionColumn) {
            $query->leftJoin('pt_transactions as tr', 'tr.id', '=', 'afd.transaction_id');
        }

        
        $selectFields = [
            'afd.*',
            DB::raw("COALESCE((SELECT cdt.aipt_ref FROM pt_country_details_tkts cdt WHERE cdt.table_id = pt.id AND cdt.table_type = 'pt_patent_tkts' AND cdt.country_id = afd.country_id AND (cdt.aipt_ref IS NOT NULL AND cdt.aipt_ref != '') LIMIT 1), pt.aipt_ref) as aipt_ref"),
            'pt.client_ref',
            'pt.application_title',
            'pt.pct_no',
            'pt.pct_date',
            'c.name as country_name',
            'c.code as country_code',
            DB::raw("(SELECT GROUP_CONCAT(DISTINCT pcl.client_name SEPARATOR ', ')
                     FROM pt_clients pcl
                     JOIN pt_clients_fks pcf ON pcf.pt_client_id = pcl.id
                     WHERE pcf.table_id = pt.id AND pcf.table_type = 'pt_patent_tkts'
                     LIMIT 1) as client_names"),
        ];
        
        if ($hasAssociateColumn) {
            $selectFields[] = 'assoc.associate_name';
        } else {
            $selectFields[] = DB::raw('NULL as associate_name');
        }
        
        if ($hasTransactionColumn) {
            $selectFields[] = 'tr.reference_no as transaction_reference';
            $selectFields[] = 'tr.status as transaction_status';
                 $selectFields[] = 'tr.invoice_no as invoice_no';
            $selectFields[] = 'tr.pto_invoice_no as pto_invoice_no';
        } else {
            $selectFields[] = DB::raw('NULL as transaction_reference');
            $selectFields[] = DB::raw('NULL as transaction_status');
        }
        
        $query->select($selectFields);

        // Apply all filters
        $query = $this->applyFilters($query, $filters);

        // Apply search
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('pt.aipt_ref', 'like', "%{$search}%")
                  ->orWhere('pt.client_ref', 'like', "%{$search}%")
                  ->orWhere('pt.application_title', 'like', "%{$search}%")
                  ->orWhere('pt.pct_no', 'like', "%{$search}%")
                  ->orWhere('c.name', 'like', "%{$search}%")
                  ->orWhere('afd.filing_no', 'like', "%{$search}%")
                  ->orWhereExists(function ($subQ) use ($search) {
                      $subQ->select(DB::raw(1))
                           ->from('pt_country_details_tkts as cdt')
                           ->whereColumn('cdt.table_id', 'pt.id')
                           ->where('cdt.table_type', 'pt_patent_tkts')
                           ->whereColumn('cdt.country_id', 'afd.country_id')
                           ->where('cdt.aipt_ref', 'like', "%{$search}%");
                  });
            });
        }

        // Apply sorting
        $sortField = $filters['sort_by'] ?? 'due_date';
        $sortDir = $filters['sort_dir'] ?? 'asc';
        
        $allowedSorts = [
            'due_date' => 'afd.due_date',
            'fee_year' => 'afd.fee_year',
            'country' => 'c.name',
            'amount' => 'afd.total_amount_due',
            'status' => 'afd.status',
            'aipt_ref' => 'pt.aipt_ref',
            'created_at' => 'afd.created_at',
        ];

        $sortColumn = $allowedSorts[$sortField] ?? 'afd.due_date';
        $query->orderBy($sortColumn, $sortDir);

        // Secondary sort by patent ref for consistency
        if ($sortColumn !== 'pt.aipt_ref') {
            $query->orderBy('pt.aipt_ref', 'asc');
        }

        return $query;
    }

    /**
     * Apply filters to query
     */
    protected function applyFilters($query, array $filters)
    {
        if (!empty($filters['status'])) {
            $query->where('afd.status', $filters['status']);
        }

        if (!empty($filters['statuses']) && is_array($filters['statuses'])) {
            $query->whereIn('afd.status', $filters['statuses']);
        }

        $countryGroup = self::countryGroups()[$filters['country_group'] ?? ''] ?? null;
        if ($countryGroup) {
            $query->whereIn('c.name', $countryGroup[1]);
        }

        if (!empty($filters['country_id'])) {
            $query->where('afd.country_id', $filters['country_id']);
        }

        if (!empty($filters['country_detail_id']) && Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')) {
            $query->where('afd.country_detail_id', $filters['country_detail_id']);
        }

        if (!empty($filters['patent_id'])) {
            $query->where('afd.patent_id', $filters['patent_id']);
        }

        if (!empty($filters['client_id'])) {
            $query->whereExists(function ($q) use ($filters) {
                $q->select(DB::raw(1))
                  ->from('pt_clients_fks')
                  ->whereColumn('pt_clients_fks.table_id', 'pt.id')
                  ->where('pt_clients_fks.table_type', 'pt_patent_tkts')
                  ->where('pt_clients_fks.pt_client_id', $filters['client_id']);
            });
        }

        if (!empty($filters['fee_year'])) {
            $query->where('afd.fee_year', (int) $filters['fee_year']);
        }

        if (!empty($filters['due_year'])) {
            $query->whereYear('afd.due_date', (int) $filters['due_year']);
        }

        if (!empty($filters['due_date_from'])) {
            $query->where('afd.due_date', '>=', $filters['due_date_from']);
        }

        if (!empty($filters['due_date_to'])) {
            $query->where('afd.due_date', '<=', $filters['due_date_to']);
        }

        if (!empty($filters['client_confirmation_status'])) {
            $query->where('afd.client_confirmation_status', $filters['client_confirmation_status']);
        }

        if (!empty($filters['confirmation_stage'])) {
            $this->applyWorkflowStageFilter($query, $filters['confirmation_stage']);
        }

        if (!empty($filters['billing_status'])) {
            $query->where('afd.billing_status', $filters['billing_status']);
        }

        if (!empty($filters['priority'])) {
            // Handle priority dynamically based on due date
            $today = Carbon::today();
            switch ($filters['priority']) {
                case 'critical':
                    $query->where(function ($q) use ($today) {
                        $q->where('afd.status', 'overdue')
                          ->orWhere('afd.due_date', '<=', $today->copy()->addDays(7));
                    });
                    break;
                case 'high':
                    $query->where('afd.status', 'pending')
                          ->whereBetween('afd.due_date', [$today->copy()->addDays(8), $today->copy()->addDays(30)]);
                    break;
                case 'medium':
                    $query->where('afd.status', 'pending')
                          ->whereBetween('afd.due_date', [$today->copy()->addDays(31), $today->copy()->addDays(90)]);
                    break;
                case 'low':
                    $query->where('afd.status', 'pending')
                          ->where('afd.due_date', '>', $today->copy()->addDays(90));
                    break;
            }
        }

        return $query;
    }

    /**
     * Get single deadline with full details
     */
    public function getDeadlineDetails(int $deadlineId): ?object
    {
        $deadline = DB::table('pt_annual_fee_deadlines as afd')
            ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
            ->join('pt_countries as c', 'afd.country_id', '=', 'c.id');
        
        // Check which columns exist in the table
        $hasAssociateColumn = false;
        $hasAddedBy = false;
        $hasCreatedBy = false;
        $hasLastModifiedBy = false;
        $hasUpdatedBy = false;
        
        try {
            DB::table('pt_annual_fee_deadlines')->select('associate_id')->limit(1)->get();
            $hasAssociateColumn = true;
        } catch (\Exception $e) {
            $hasAssociateColumn = false;
        }
        
        try {
            DB::table('pt_annual_fee_deadlines')->select('added_by')->limit(1)->get();
            $hasAddedBy = true;
        } catch (\Exception $e) {
            $hasAddedBy = false;
        }
        
        try {
            DB::table('pt_annual_fee_deadlines')->select('created_by')->limit(1)->get();
            $hasCreatedBy = true;
        } catch (\Exception $e) {
            $hasCreatedBy = false;
        }
        
        try {
            DB::table('pt_annual_fee_deadlines')->select('last_modified_by')->limit(1)->get();
            $hasLastModifiedBy = true;
        } catch (\Exception $e) {
            $hasLastModifiedBy = false;
        }
        
        try {
            DB::table('pt_annual_fee_deadlines')->select('updated_by')->limit(1)->get();
            $hasUpdatedBy = true;
        } catch (\Exception $e) {
            $hasUpdatedBy = false;
        }
        
        // Conditionally join users based on available columns
        if ($hasAddedBy) {
            $deadline->leftJoin('users as creator', 'creator.id', '=', 'afd.added_by');
        } elseif ($hasCreatedBy) {
            $deadline->leftJoin('users as creator', 'creator.id', '=', 'afd.created_by');
        }
        
        if ($hasLastModifiedBy) {
            $deadline->leftJoin('users as updater', 'updater.id', '=', 'afd.last_modified_by');
        } elseif ($hasUpdatedBy) {
            $deadline->leftJoin('users as updater', 'updater.id', '=', 'afd.updated_by');
        }
        
        // Only join if column definitely exists
        if ($hasAssociateColumn) {
            $deadline->leftJoin('pt_associates as assoc', 'assoc.id', '=', 'afd.associate_id');
        }
        
        $selectFields = [
            'afd.*',
            DB::raw("COALESCE((SELECT cdt.aipt_ref FROM pt_country_details_tkts cdt WHERE cdt.table_id = pt.id AND cdt.table_type = 'pt_patent_tkts' AND cdt.country_id = afd.country_id AND (cdt.aipt_ref IS NOT NULL AND cdt.aipt_ref != '') LIMIT 1), pt.aipt_ref) as aipt_ref"),
            'pt.client_ref',
            'pt.application_title',
            'pt.pct_no',
            'pt.pct_date',
            'pt.application_status',
            'c.name as country_name',
            'c.code as country_code',
        ];
        
        // Add user name fields conditionally
        if ($hasAddedBy || $hasCreatedBy) {
            $selectFields[] = 'creator.name as created_by_name';
        } else {
            $selectFields[] = DB::raw('NULL as created_by_name');
        }
        
        if ($hasLastModifiedBy || $hasUpdatedBy) {
            $selectFields[] = 'updater.name as updated_by_name';
        } else {
            $selectFields[] = DB::raw('NULL as updated_by_name');
        }
        
        $selectFields[] = DB::raw('NULL as closed_by_name');
        $selectFields[] = DB::raw("(SELECT GROUP_CONCAT(DISTINCT pcl.client_name SEPARATOR ', ')
                     FROM pt_clients pcl
                     JOIN pt_clients_fks pcf ON pcf.pt_client_id = pcl.id
                     WHERE pcf.table_id = pt.id AND pcf.table_type = 'pt_patent_tkts') as client_names");
        $selectFields[] = DB::raw("(SELECT GROUP_CONCAT(DISTINCT pcl.email SEPARATOR ', ')
                         FROM pt_clients pcl
                         JOIN pt_clients_fks pcf ON pcf.pt_client_id = pcl.id
                         WHERE pcf.table_id = pt.id AND pcf.table_type = 'pt_patent_tkts') as client_emails");
        
        // Add associate fields conditionally
        if ($hasAssociateColumn) {
            $selectFields[] = 'assoc.associate_name';
            $selectFields[] = 'assoc.email as associate_email';
        } else {
            $selectFields[] = DB::raw('NULL as associate_name');
            $selectFields[] = DB::raw('NULL as associate_email');
        }
        
        $deadline = $deadline->select($selectFields)
            ->where('afd.id', $deadlineId)
            ->first();

        if (!$deadline) {
            return null;
        }

        // Resolve currency from Official Fee Rules when set (so SAR from /patents/official-fees is shown)
        $officialFeeRule = $this->resolveOfficialFeeRuleForDeadline($deadline);
        if ($officialFeeRule && !empty($officialFeeRule->currency)) {
            $deadline->currency = strtoupper($officialFeeRule->currency);
        }

        // Add calculated fields
        $deadline->days_until_due = (int) Carbon::parse($deadline->due_date)->diffInDays(Carbon::today(), false) * -1;
        $deadline->is_overdue = $deadline->days_until_due < 0 && $deadline->status !== 'paid';
        $deadline->calculated_priority = $this->calculatePriority($deadline);
        $deadline->penalty = $this->penaltySnapshot($deadline);
        
        // Get payment history
        $deadline->payments = DB::table('pt_annual_fee_payments')
            ->where('deadline_id', $deadlineId)
            ->orderBy('payment_date', 'desc')
            ->get();

        // Get communications history
        $deadline->communications = DB::table('pt_annual_fee_client_communications')
            ->where('deadline_id', $deadlineId)
            ->orderBy('created_at', 'desc')
            ->get();

        // Get audit history
        $deadline->history = DB::table('pt_annual_fee_history as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.performed_by')
            ->select('h.*', 'u.name as performed_by_name')
            ->where('h.deadline_id', $deadlineId)
            ->orderBy('h.created_at', 'desc')
            ->limit(50)
            ->get();

        // Get related transaction if exists
        if ($deadline->transaction_id) {
            $deadline->transaction = DB::table('pt_transactions')
                ->where('id', $deadline->transaction_id)
                ->first();
        }

        return $deadline;
    }

    /**
     * Calculate priority based on deadline status and dates
     */
    public function calculatePriority($deadline): string
    {
        if (in_array($deadline->status, self::settledStatuses(), true)) {
            return self::PRIORITY_LOW;
        }

        $daysUntilDue = (int) Carbon::parse($deadline->due_date)->diffInDays(Carbon::today(), false) * -1;

        if ($deadline->status === 'overdue' || $daysUntilDue < 0) {
            return self::PRIORITY_CRITICAL;
        }

        if ($daysUntilDue <= 7) {
            return self::PRIORITY_CRITICAL;
        }

        if ($daysUntilDue <= 30) {
            return self::PRIORITY_HIGH;
        }

        if ($daysUntilDue <= 90) {
            return self::PRIORITY_MEDIUM;
        }

        return self::PRIORITY_LOW;
    }

    /**
     * Calculate fees for a deadline based on country rules
     */
    public function calculateFees(
        int $patentId,
        int $countryId,
        int $feeYear,
        ?string $entityType = null,
        ?int $countryDetailId = null
    ): array {
        // Get country-specific rules
        $rule = DB::table('pt_annual_fee_country_rules')
            ->where('country_id', $countryId)
            ->where('year_number', $feeYear)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('effective_until')
                  ->orWhere('effective_until', '>=', Carbon::today());
            })
            ->orderBy('effective_from', 'desc')
            ->first();

        $patent = DB::table('pt_patent_tkts')->where('id', $patentId)->first();
        $country = DB::table('pt_countries')->where('id', $countryId)->first();

        // Default fee structure if no specific rule found
        $officialFee = $rule ? $rule->official_fee : 0;
        $currency = $rule ? $rule->fee_currency : 'USD';

        // Prefer the exact country designation (main or nested sub-app); dates follow THAT filing
        $countryDetail = null;
        if ($countryDetailId) {
            $countryDetail = DB::table('pt_country_details_tkts')
                ->where('id', $countryDetailId)
                ->first();
        }
        if (! $countryDetail) {
            $countryDetail = DB::table('pt_country_details_tkts')
                ->where('table_id', $patentId)
                ->where('table_type', 'pt_patent_tkts')
                ->where('country_id', $countryId)
                ->first();
        }

        $dateContext = $this->buildOfficialFeeDateContext($patent, $countryDetail);

        // Official Fee Rules (/patents/official-fees) for the designation's applicant type; currency (e.g. SAR) flows through
        $officialFeeRule = OfficialFeeRuleContext::resolveRule($countryId, $feeYear, $dateContext['applicant_type'] ?? null);
        if ($officialFeeRule) {
            $officialFee = (float) $officialFeeRule->official_fee;
            $currency = strtoupper($officialFeeRule->currency ?? 'USD');
        }

        // Apply entity discount if applicable
        $discount = 0;
        $discountReason = null;
        if ($rule && $entityType) {
            if ($entityType === 'small' && $rule->small_entity_discount > 0) {
                $discount = $officialFee * ($rule->small_entity_discount / 100);
                $discountReason = 'Small Entity Discount';
            } elseif ($entityType === 'micro' && $rule->micro_entity_discount > 0) {
                $discount = $officialFee * ($rule->micro_entity_discount / 100);
                $discountReason = 'Micro Entity Discount';
            }
        }

        // Due date: prefer Official Fee due_date_rules engine; fall back to country_rules offsets
        $dueDate = null;
        $gracePeriodEnd = null;
        $gracePeriodDays = $rule ? (int) $rule->grace_period_days : 0;
        $dueDateExplanation = null;
        $dueDateCase = null;
        $dueDateSource = null;
        $filingDate = null;
        $hasRealDates = ! empty(array_filter(array_intersect_key($dateContext, array_flip(OfficialFeeRuleContext::DATE_KEYS))));

        if (! empty($dateContext['filing_date'])) {
            $filingDate = Carbon::parse($dateContext['filing_date']);
        } elseif (! empty($dateContext['pct_date'])) {
            $filingDate = Carbon::parse($dateContext['pct_date']);
        } elseif ($patent) {
            $filingDate = Carbon::parse($patent->created_at);
        } else {
            $filingDate = Carbon::today();
        }

        if ($officialFeeRule) {
            try {
                $dueDateRules = is_string($officialFeeRule->due_date_rules ?? null)
                    ? json_decode($officialFeeRule->due_date_rules, true)
                    : ($officialFeeRule->due_date_rules ?? null);

                $calc = OfficialFeeDueDateCalculator::calculate(
                    $feeYear,
                    $dueDateRules,
                    $dateContext,
                    isset($officialFeeRule->due_date_month) ? (int) $officialFeeRule->due_date_month : null
                );
                $dueDate = $calc['due_date'];
                $gracePeriodEnd = $calc['grace_period_end'];
                $dueDateExplanation = $calc['explanation'];
                $dueDateCase = $calc['case'] ?? null;
                $dueDateSource = 'official_fee_rule';
                if ($gracePeriodEnd) {
                    $gracePeriodDays = (int) $dueDate->diffInDays($gracePeriodEnd, true);
                }
            } catch (\Throwable $e) {
                Log::warning('Official fee due-date calc failed, using fallback', [
                    'patent_id' => $patentId,
                    'country_id' => $countryId,
                    'fee_year' => $feeYear,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (! $dueDate) {
            $dueDateBasis = $rule ? $rule->due_date_basis : 'filing_date';
            $monthOffset = $rule ? $rule->due_month_offset : 12;
            $basisDate = $filingDate;
            if ($dueDateBasis === 'grant_date' && ! empty($dateContext['grant_date'])) {
                $basisDate = Carbon::parse($dateContext['grant_date']);
            } elseif ($dueDateBasis === 'priority_date' && ! empty($dateContext['priority_date'])) {
                $basisDate = Carbon::parse($dateContext['priority_date']);
            }
            $dueDate = $basisDate->copy()->addYearsNoOverflow((int) ($feeYear - 1))->addMonthsNoOverflow((int) ($monthOffset - 12));
            $gracePeriodEnd = $gracePeriodDays > 0 ? $dueDate->copy()->addDays((int) $gracePeriodDays) : null;
            // Without any real application date the basis is the record's created_at / today — not a real deadline
            $dueDateSource = $hasRealDates ? 'country_rule' : 'estimated';
        }

        // Standard service fee (can be configured)
        $serviceFee = 50.00; // Default service fee
        $agentFee = 0;

        // Get associate for this country if assigned (only if column exists)
        $associate = null;
        // Use raw SQL check to avoid caching issues
        try {
            $hasAssociateColumn = DB::selectOne("
                SELECT COUNT(*) as count 
                FROM information_schema.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'pt_annual_fee_deadlines' 
                AND COLUMN_NAME = 'associate_id'
            ");
            $hasAssociateColumn = $hasAssociateColumn && $hasAssociateColumn->count > 0;
        } catch (\Exception $e) {
            $hasAssociateColumn = false;
        }
        
        if ($hasAssociateColumn && $countryDetail && $countryDetail->associate_id) {
            $associate = DB::table('pt_associates')->where('id', $countryDetail->associate_id)->first();
            // Agent fee could be calculated based on associate's rates
        }

        // Late Payment Penalty Rules from Official Fee Rules (e.g. /official-fees/1279/edit)
        $lateFees = 0.0;
        $penaltyTierLabel = null;
        $penaltyDetail = null;
        if ($officialFeeRule && ! empty($officialFeeRule->penalty_rules) && $dueDate) {
            $penaltyConfig = is_array($officialFeeRule->penalty_rules)
                ? $officialFeeRule->penalty_rules
                : json_decode($officialFeeRule->penalty_rules, true);

            $normalized = OfficialFeePenaltyCalculator::normalizeConfig($penaltyConfig);
            if ($normalized['enabled'] && ! empty($normalized['tiers'])) {
                $netBase = max(0, $officialFee - $discount);
                $penaltyResult = OfficialFeePenaltyCalculator::calculate(
                    $netBase,
                    $dueDate,
                    $penaltyConfig,
                    Carbon::today(),
                    $gracePeriodEnd
                );
                $lateFees = (float) ($penaltyResult['penalty_amount'] ?? 0);
                $penaltyTierLabel = $penaltyResult['tier_label'] ?? null;
                $penaltyDetail = $penaltyResult['effect_description'] ?? null;
            }
        }

        $totalAmountDue = $officialFee - $discount + $serviceFee + $agentFee + $lateFees;

        $result = [
            'patent_id' => $patentId,
            'country_id' => $countryId,
            'country_detail_id' => $countryDetail->id ?? $countryDetailId,
            'fee_year' => $feeYear,
            'official_fee' => round($officialFee, 2),
            'agent_fee' => round($agentFee, 2),
            'service_fee' => round($serviceFee, 2),
            'discount_amount' => round($discount, 2),
            'discount_reason' => $discountReason,
            'surcharge' => 0,
            'late_fees' => round($lateFees, 2),
            'penalty_tier_label' => $penaltyTierLabel,
            'penalty_detail' => $penaltyDetail,
            'total_amount_due' => round($totalAmountDue, 2),
            'currency' => $currency,
            'due_date' => $dueDate->format('Y-m-d'),
            'grace_period_end' => $gracePeriodEnd ? $gracePeriodEnd->format('Y-m-d') : null,
            'grace_period_days' => $gracePeriodDays,
            'filing_date' => $filingDate->format('Y-m-d'),
            'due_date_explanation' => $dueDateExplanation,
            'due_date_case' => $dueDateCase['label'] ?? null,
            'due_date_source' => $dueDateSource,
            'due_date_reliable' => $dueDateSource !== 'estimated',
            'rule_id' => $rule ? $rule->id : null,
            'official_fee_rule_id' => $officialFeeRule->id ?? null,
            'calculation_details' => json_encode([
                'official_fee_rule_id' => $officialFeeRule->id ?? null,
                'applicant_type' => $officialFeeRule->applicant_type ?? null,
                'designation_applicant_type' => $dateContext['applicant_type'] ?? null,
                'route' => $dateContext['route'] ?? null,
                'is_divisional' => $dateContext['is_divisional'] ?? null,
                'due_date_case' => $dueDateCase,
                'due_date_source' => $dueDateSource,
                'due_date_explanation' => $dueDateExplanation,
                'calculated_at' => now()->toDateTimeString(),
            ]),
        ];
        
        // Only include associate_id if column exists
        if ($hasAssociateColumn && $associate) {
            $result['associate_id'] = $associate->id;
        }
        
        return $result;
    }

    /**
     * Whether an annual fee already exists for this patent / country / year,
     * scoped to a country designation when country_detail_id is set.
     * Nested sub-apps share the main patent_id but keep their own fee rows.
     */
    public function deadlineExists(int $patentId, int $countryId, int $feeYear, ?int $countryDetailId = null): bool
    {
        $query = DB::table('pt_annual_fee_deadlines')
            ->where('patent_id', $patentId)
            ->where('country_id', $countryId)
            ->where('fee_year', $feeYear);

        if ($countryDetailId && Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')) {
            return (clone $query)->where('country_detail_id', $countryDetailId)->exists();
        }

        return $query->exists();
    }

    /**
     * Collect date inputs used by OfficialFeeDueDateCalculator.
     */
    protected function buildOfficialFeeDateContext(?object $patent, ?object $countryDetail): array
    {
        if ($countryDetail) {
            $isMain = ($countryDetail->table_type ?? null) === 'pt_patent_tkts';

            return OfficialFeeRuleContext::forCountryDetail($countryDetail, $isMain ? $patent : null);
        }

        $context = [];
        foreach (['pct_date', 'priority_date'] as $key) {
            if (! empty($patent->{$key} ?? null)) {
                try {
                    $context[$key] = Carbon::parse($patent->{$key})->toDateString();
                } catch (\Throwable $e) {
                    // skip invalid
                }
            }
        }
        $context['route'] = OfficialFeeDueDateCalculator::normalizeRoute($patent->route ?? null);
        $context['is_divisional'] = false;
        $context['applicant_type'] = null;

        return $context;
    }

    /**
     * Create a new annual fee deadline
     */
    public function createDeadline(array $data): int
    {
        $data['status'] = $data['status'] ?? self::STATUS_PENDING;
        $data['client_confirmation_status'] = $data['client_confirmation_status'] ?? self::CONFIRMATION_PENDING;
        $data['created_by'] = $data['created_by'] ?? auth()->id();
        $data['created_at'] = now();
        $data['updated_at'] = now();

        // Prefer the specific country designation (main or nested); fall back to patent+country
        if ((empty($data['filing_date']) || empty($data['filing_no'])) && (isset($data['country_detail_id']) || (isset($data['patent_id']) && isset($data['country_id'])))) {
            $countryDetails = null;
            if (! empty($data['country_detail_id'])) {
                $countryDetails = DB::table('pt_country_details_tkts')
                    ->where('id', $data['country_detail_id'])
                    ->first();
            }
            if (! $countryDetails && isset($data['patent_id'], $data['country_id'])) {
                $countryDetails = DB::table('pt_country_details_tkts')
                    ->where('table_id', $data['patent_id'])
                    ->where('table_type', 'pt_patent_tkts')
                    ->where('country_id', $data['country_id'])
                    ->first();
            }

            if ($countryDetails) {
                if (empty($data['country_detail_id'])) {
                    $data['country_detail_id'] = $countryDetails->id;
                }
                if (empty($data['filing_date'])) {
                    $data['filing_date'] = $countryDetails->filing_date ?? null;
                }
                if (empty($data['filing_no'])) {
                    $data['filing_no'] = $countryDetails->filing_no ?? null;
                }
            }
        }

        if (isset($data['country_detail_id']) && ! Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')) {
            unset($data['country_detail_id']);
        }

        // Calculate total if not provided
        if (!isset($data['total_amount_due'])) {
            $data['total_amount_due'] = 
                ($data['official_fee'] ?? 0) +
                ($data['agent_fee'] ?? 0) +
                ($data['service_fee'] ?? 0) +
                ($data['surcharge'] ?? 0) +
                ($data['late_fees'] ?? 0) -
                ($data['discount_amount'] ?? 0);
        }

        // Remove associate_id if column doesn't exist
        // Use raw SQL check to avoid caching issues
        try {
            $hasAssociateColumn = DB::selectOne("
                SELECT COUNT(*) as count 
                FROM information_schema.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'pt_annual_fee_deadlines' 
                AND COLUMN_NAME = 'associate_id'
            ");
            $hasAssociateColumn = $hasAssociateColumn && $hasAssociateColumn->count > 0;
        } catch (\Exception $e) {
            $hasAssociateColumn = false;
        }
        
        if (!$hasAssociateColumn && isset($data['associate_id'])) {
            unset($data['associate_id']);
        }
        
        // Remove null values that might cause issues with NOT NULL columns that we've made nullable
        $data = array_filter($data, function($value) {
            return $value !== null;
        });

        // calculateFees() output carries display-only keys (explanations, labels); keep real columns only
        $data = array_intersect_key($data, array_flip(Schema::getColumnListing('pt_annual_fee_deadlines')));

        $deadlineId = DB::table('pt_annual_fee_deadlines')->insertGetId($data);

        // Log creation
        $this->logHistory($deadlineId, 'created', null, null, null, 'Annual fee deadline created');

        return $deadlineId;
    }

    /**
     * Update deadline
     */
    public function updateDeadline(int $deadlineId, array $data): bool
    {
        $existing = DB::table('pt_annual_fee_deadlines')->where('id', $deadlineId)->first();
        
        if (!$existing) {
            return false;
        }

        $data['updated_at'] = now();
        $data['updated_by'] = auth()->id();
        $data['last_action'] = 'updated';
        $data['last_action_at'] = now();

        // Recalculate total if components changed
        if (isset($data['official_fee']) || isset($data['agent_fee']) || isset($data['service_fee']) || 
            isset($data['surcharge']) || isset($data['late_fees']) || isset($data['discount_amount'])) {
            $data['total_amount_due'] = 
                ($data['official_fee'] ?? $existing->official_fee ?? 0) +
                ($data['agent_fee'] ?? $existing->agent_fee ?? 0) +
                ($data['service_fee'] ?? $existing->service_fee ?? 0) +
                ($data['surcharge'] ?? $existing->surcharge ?? 0) +
                ($data['late_fees'] ?? $existing->late_fees ?? 0) -
                ($data['discount_amount'] ?? $existing->discount_amount ?? 0);
        }

        // Log changes
        foreach ($data as $field => $newValue) {
            if (!in_array($field, ['updated_at', 'updated_by', 'last_action', 'last_action_at'])) {
                $oldValue = $existing->$field ?? null;
                if ($oldValue !== $newValue) {
                    $this->logHistory($deadlineId, 'field_updated', $field, $oldValue, $newValue);
                }
            }
        }

        return DB::table('pt_annual_fee_deadlines')->where('id', $deadlineId)->update($data) > 0;
    }

    /**
     * Process client confirmation
     */
    public function processClientConfirmation(int $deadlineId, string $status, ?string $confirmedBy = null, ?string $instructions = null, ?string $declineReason = null, ?string $changeReason = null, ?string $reference = null, ?string $referenceDate = null): bool
    {
        $deadline = DB::table('pt_annual_fee_deadlines')->where('id', $deadlineId)->first();
        
        if (!$deadline) {
            return false;
        }

        $updateData = [
            'client_confirmation_status' => $status,
            'updated_at' => now(),
            'updated_by' => auth()->id(),
            'last_action' => 'client_confirmation_' . $status,
            'last_action_at' => now(),
        ];

        if ($status === self::CONFIRMATION_PENDING) {
            $updateData['client_confirmation_responded_at'] = null;
            $updateData['client_confirmation_by'] = null;
            $updateData['client_instructions'] = null;
            $updateData['client_decline_reason'] = null;
            $updateData['client_confirmation_notes'] = null;
            $updateData['client_confirmation_date'] = null;
        } else {
            $updateData['client_confirmation_responded_at'] = now();
            $updateData['client_confirmation_by'] = $confirmedBy;

            // Reference & date of the client's decision (shown in the Excel export)
            if ($reference !== null) {
                $updateData['client_confirmation_notes'] = $reference;
                $updateData['client_confirmation_date'] = $referenceDate ? Carbon::parse($referenceDate) : null;
            }

            if ($status === self::CONFIRMATION_CONFIRMED) {
                $updateData['client_instructions'] = $instructions;
            } elseif ($status === self::CONFIRMATION_DECLINED) {
                $updateData['client_decline_reason'] = $declineReason;
            }
        }

        $result = DB::table('pt_annual_fee_deadlines')
            ->where('id', $deadlineId)
            ->update($updateData);

        // Log the action
        $this->logHistory($deadlineId, 'client_confirmation', 'client_confirmation_status', 
            $deadline->client_confirmation_status, $status, 
            "Client confirmation: {$status}" . ($declineReason ? " - Reason: {$declineReason}" : '')
                . ($reference !== null ? self::REFERENCE_MARKER . $reference . ($updateData['client_confirmation_date'] ? ' (' . $updateData['client_confirmation_date']->format('Y-m-d H:i') . ')' : '') : '')
                . ($changeReason ? self::CHANGE_REASON_MARKER . $changeReason : ''));

        return $result > 0;
    }

    /**
     * Send client confirmation request
     */
    public function sendClientConfirmationRequest(int $deadlineId): bool
    {
        $deadline = $this->getDeadlineDetails($deadlineId);
        
        if (!$deadline || !$deadline->client_emails) {
            Log::warning("Cannot send confirmation for deadline {$deadlineId}: No client emails found");
            return false;
        }

        // Update status
        DB::table('pt_annual_fee_deadlines')
            ->where('id', $deadlineId)
            ->update([
                'client_confirmation_status' => self::CONFIRMATION_SENT,
                'client_confirmation_sent_at' => now(),
                'updated_at' => now(),
            ]);

        // Create communication record
        $communicationId = DB::table('pt_annual_fee_client_communications')->insertGetId([
            'deadline_id' => $deadlineId,
            'patent_id' => $deadline->patent_id,
            'communication_type' => 'confirmation_request',
            'sent_to_email' => $deadline->client_emails,
            'sent_to_name' => $deadline->client_names,
            'subject' => "Annual Fee Payment Confirmation Required - {$deadline->aipt_ref} ({$deadline->country_name})",
            'body' => $this->generateConfirmationEmailBody($deadline),
            'status' => 'pending',
            'sent_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Log the action
        $this->logHistory($deadlineId, 'confirmation_sent', null, null, null, 
            "Confirmation request sent to {$deadline->client_emails}");

        // TODO: Actually send the email using Mail facade
        // Mail::to($deadline->client_emails)->send(new AnnualFeeConfirmationMail($deadline));

        // Mark as sent
        DB::table('pt_annual_fee_client_communications')
            ->where('id', $communicationId)
            ->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

        return true;
    }

    /**
     * Generate confirmation email body
     */
    protected function generateConfirmationEmailBody($deadline): string
    {
        $dueDate = Carbon::parse($deadline->due_date)->format('F d, Y');
        
        return "
Dear Client,

We are writing to inform you that an annual fee payment is due for the following patent:

Patent Reference: {$deadline->aipt_ref}
Application Title: {$deadline->application_title}
Country: {$deadline->country_name}
Fee Year: {$deadline->fee_year}
Due Date: {$dueDate}
Amount Due: {$deadline->currency} " . number_format($deadline->total_amount_due, 2) . "

Please confirm your intention to pay this annual fee by responding to this email or contacting our office.

Fee Breakdown:
- Official Fee: {$deadline->currency} " . number_format($deadline->official_fee ?? 0, 2) . "
- Service Fee: {$deadline->currency} " . number_format($deadline->service_fee ?? 0, 2) . "
- Agent Fee: {$deadline->currency} " . number_format($deadline->agent_fee ?? 0, 2) . "
" . ($deadline->discount_amount > 0 ? "- Discount: -{$deadline->currency} " . number_format($deadline->discount_amount, 2) . " ({$deadline->discount_reason})\n" : "") . "

IMPORTANT: Failure to pay this fee by the due date may result in late fees or the loss of patent rights.

Please reply with one of the following:
1. CONFIRM - Proceed with payment
2. DECLINE - Do not proceed (please provide reason)
3. QUESTIONS - I need more information

Best regards,
Patent Management Team
        ";
    }

    /**
     * Record payment for a deadline
     */
    public function recordPayment(int $deadlineId, array $paymentData): int
    {
        $deadline = DB::table('pt_annual_fee_deadlines')->where('id', $deadlineId)->first();
        
        if (!$deadline) {
            throw new \Exception("Deadline not found");
        }

        DB::beginTransaction();

        try {
            // Create payment record
            $paymentData['deadline_id'] = $deadlineId;
            $paymentData['patent_id'] = $deadline->patent_id;
            $paymentData['recorded_by'] = auth()->id();
            $paymentData['created_at'] = now();
            $paymentData['updated_at'] = now();

            // Calculate USD amount if exchange rate provided
            if (!isset($paymentData['amount_usd']) && isset($paymentData['exchange_rate'])) {
                $paymentData['amount_usd'] = $paymentData['amount_paid'] * $paymentData['exchange_rate'];
            } elseif (!isset($paymentData['amount_usd'])) {
                $paymentData['amount_usd'] = $paymentData['amount_paid'];
            }

            $paymentId = DB::table('pt_annual_fee_payments')->insertGetId($paymentData);

            // Update deadline
            $totalPaid = DB::table('pt_annual_fee_payments')
                ->where('deadline_id', $deadlineId)
                ->sum('amount_paid');

            $newStatus = $deadline->status;
            if ($totalPaid >= $deadline->total_amount_due) {
                $newStatus = self::STATUS_PAID;
            } elseif ($totalPaid > 0) {
                $newStatus = self::STATUS_PARTIALLY_PAID;
            }

            DB::table('pt_annual_fee_deadlines')
                ->where('id', $deadlineId)
                ->update([
                    'amount_paid' => $totalPaid,
                    'status' => $newStatus,
                    'paid_date' => $newStatus === self::STATUS_PAID ? $paymentData['payment_date'] : null,
                    'billing_status' => $newStatus === self::STATUS_PAID ? 'paid' : 'partially_paid',
                    'updated_at' => now(),
                    'updated_by' => auth()->id(),
                    'last_action' => 'payment_recorded',
                    'last_action_at' => now(),
                ]);

            // Log the payment
            $this->logHistory($deadlineId, 'payment_recorded', 'amount_paid', 
                $deadline->amount_paid, $totalPaid, 
                "Payment of {$paymentData['currency']} " . number_format($paymentData['amount_paid'], 2) . " recorded");

            DB::commit();

            return $paymentId;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Create transaction for annual fee
     */
    public function createTransaction(int $deadlineId, array $transactionData = []): int
    {
        $deadline = $this->getDeadlineDetails($deadlineId);
        
        if (!$deadline) {
            throw new \Exception("Deadline not found");
        }

        // Generate reference number
        $referenceNo = 'AF-' . date('Y') . '-' . str_pad($deadlineId, 6, '0', STR_PAD_LEFT);

        // Transaction type for Annual Fees - Patent
        // First try to find "annual fees-patent" type (case-insensitive), then fallback to "Renewal", then ID 11, then first available
        $transactionTypeId = DB::table('actions_type_transactions')
            ->whereRaw('LOWER(name) LIKE ?', ['%annual fees-patent%'])
            ->value('id');
        
        if (!$transactionTypeId) {
            $transactionTypeId = DB::table('actions_type_transactions')
                ->whereRaw('LOWER(name) LIKE ?', ['%annual fee%patent%'])
                ->value('id');
        }
        
        if (!$transactionTypeId) {
            $transactionTypeId = DB::table('actions_type_transactions')
                ->where('name', 'LIKE', '%Renewal%')
                ->value('id');
        }
        
        if (!$transactionTypeId) {
            $transactionTypeId = DB::table('actions_type_transactions')->where('id', 11)->value('id');
        }
        
        if (!$transactionTypeId) {
            $transactionTypeId = DB::table('actions_type_transactions')->first()?->id ?? 1;
        }

        // Filter out null values from passed data to prevent overriding defaults
        $transactionData = array_filter($transactionData, fn($v) => $v !== null);
        
        $transactionData = array_merge([
            'patent_id' => $deadline->patent_id,
            'aipt_ref' => $deadline->aipt_ref,
            'country' => $deadline->country_name,
            'amount' => $deadline->total_amount_due,
            'currency' => $deadline->currency ?? 'USD',
            'amount_usd' => $deadline->total_amount_due,
            'exchange_rate' => 1.0,
            'transaction_date' => now(),
            'deadline' => $deadline->due_date,
            'description' => "Annual Fee Year {$deadline->fee_year} - {$deadline->country_name}",
            'status' => 'pending',
            'bill_status' => 'not_billed',
            'created_by' => auth()->id(),
            'reference_no' => $referenceNo,
            'transaction_type_id' => $transactionTypeId,
        ], $transactionData);
        
        // Final safety check - ensure transaction_type_id is never null
        if (empty($transactionData['transaction_type_id'])) {
            $transactionData['transaction_type_id'] = DB::table('actions_type_transactions')->first()?->id ?? 1;
        }

        $transactionId = DB::table('pt_transactions')->insertGetId(array_merge($transactionData, [
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        // Link transaction to deadline
        DB::table('pt_annual_fee_deadlines')
            ->where('id', $deadlineId)
            ->update([
                'transaction_id' => $transactionId,
                'billing_status' => 'invoice_created',
                'updated_at' => now(),
            ]);

        // Log the action
        $this->logHistory($deadlineId, 'transaction_created', 'transaction_id', null, $transactionId, 
            "Transaction {$referenceNo} created");

        return $transactionId;
    }

    /**
     * Update overdue statuses
     */
    /**
     * Daily job: mark past-due open deadlines overdue and keep their late fees on the current penalty tier.
     * Late fees only change when a penalty rule is configured; manually entered late fees are otherwise kept.
     */
    public function updateOverdueStatuses(?Carbon $asOf = null): array
    {
        $today = ($asOf ?? Carbon::today())->copy()->startOfDay();

        $query = DB::table('pt_annual_fee_deadlines')
            ->whereIn('status', [self::STATUS_PENDING, self::STATUS_OVERDUE])
            ->where('due_date', '<', $today->toDateString());
        if (Schema::hasColumn('pt_annual_fee_deadlines', 'is_closed')) {
            $query->where(fn ($q) => $q->whereNull('is_closed')->orWhere('is_closed', false));
        }

        $updated = 0;
        $markedOverdue = 0;
        $lateFeesChanged = 0;
        $errors = [];

        foreach ($query->orderBy('id')->get() as $deadline) {
            try {
                $changes = [];
                if ($deadline->status === self::STATUS_PENDING) {
                    $changes['status'] = self::STATUS_OVERDUE;
                    $changes['priority'] = self::PRIORITY_CRITICAL;
                    $changes['last_action'] = 'marked_overdue';
                }

                $oldLate = round((float) ($deadline->late_fees ?? 0), 2);
                $newLate = $this->calculateLateFees($deadline, $today);
                $lateChanged = $newLate !== null && abs($newLate - $oldLate) >= 0.01;
                if ($lateChanged) {
                    $changes['late_fees'] = $newLate;
                    $changes['total_amount_due'] = round(
                        (float) ($deadline->official_fee ?? 0)
                        + (float) ($deadline->agent_fee ?? 0)
                        + (float) ($deadline->service_fee ?? 0)
                        + (float) ($deadline->surcharge ?? 0)
                        + $newLate
                        - (float) ($deadline->discount_amount ?? 0),
                        2
                    );
                    $changes['last_action'] = $changes['last_action'] ?? 'late_fees_updated';
                }

                if (! $changes) {
                    continue;
                }

                $changes['updated_at'] = now();
                $changes['last_action_at'] = now();
                $changes = array_intersect_key($changes, array_flip(Schema::getColumnListing('pt_annual_fee_deadlines')));

                DB::transaction(function () use ($deadline, $changes, $lateChanged, $oldLate, $newLate) {
                    DB::table('pt_annual_fee_deadlines')->where('id', $deadline->id)->update($changes);

                    if (isset($changes['status'])) {
                        $this->logHistory($deadline->id, 'status_changed', 'status',
                            self::STATUS_PENDING, self::STATUS_OVERDUE,
                            'Automatically marked as overdue');
                    }
                    if ($lateChanged) {
                        $this->logHistory($deadline->id, 'late_fees_updated', 'late_fees', $oldLate, $newLate,
                            'Late fees moved to the current penalty tier');
                    }
                });

                $updated++;
                $markedOverdue += isset($changes['status']) ? 1 : 0;
                $lateFeesChanged += $lateChanged ? 1 : 0;
            } catch (\Exception $e) {
                $errors[] = "Deadline {$deadline->id}: " . $e->getMessage();
                Log::error("Error updating overdue status for deadline {$deadline->id}: " . $e->getMessage());
            }
        }

        return [
            'updated' => $updated,
            'marked_overdue' => $markedOverdue,
            'late_fees_changed' => $lateFeesChanged,
            'errors' => $errors,
        ];
    }

    /**
     * Late fee owed on $asOf, or null when no penalty rule is configured for the deadline.
     */
    protected function calculateLateFees($deadline, ?Carbon $asOf = null): ?float
    {
        $snapshot = $this->penaltySnapshot($deadline, $asOf);

        return $snapshot['source'] === 'none' ? null : $snapshot['live_late_fees'];
    }

    /**
     * Penalty position of a deadline on $asOf: which tier applies, what it costs, when the next tier starts,
     * and the full dated tier schedule. Sources: the Official Fee Rule's penalty tiers, else the legacy
     * pt_annual_fee_country_rules surcharge; with neither, nothing is calculated ('none').
     */
    public function penaltySnapshot(object $deadline, ?Carbon $asOf = null): array
    {
        $asOf = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $base = round((float) ($deadline->official_fee ?? 0), 2);
        $saved = round((float) ($deadline->late_fees ?? 0), 2);
        $due = ! empty($deadline->due_date) ? Carbon::parse($deadline->due_date)->startOfDay() : null;
        $graceEnd = ! empty($deadline->grace_period_end) ? Carbon::parse($deadline->grace_period_end)->startOfDay() : null;
        $frozen = in_array($deadline->status ?? null, [
            self::STATUS_PAID, self::STATUS_PAID_BY_THIRD_PARTY, self::STATUS_WAIVED, self::STATUS_CANCELLED,
        ], true) || ! empty($deadline->is_closed);

        $snapshot = [
            'source' => 'none',
            'rule_id' => null,
            'rule_applicant_type' => null,
            'base' => $base,
            'as_of' => $asOf->toDateString(),
            'frozen' => $frozen,
            'is_overdue' => $due !== null && $asOf->gt($due),
            'grace_period_end' => $graceEnd?->toDateString(),
            'in_grace' => $graceEnd !== null && $due !== null && $asOf->gt($due) && $asOf->lte($graceEnd),
            'count_from' => 'due_date',
            'periods_elapsed' => 0,
            'period_unit' => null,
            'current' => null,
            'next' => null,
            'schedule' => [],
            'saved_late_fees' => $saved,
            'live_late_fees' => $saved,
            'out_of_sync' => false,
        ];

        if (! $due) {
            return $this->finishSnapshot($snapshot, $deadline);
        }

        $rule = $this->resolveOfficialFeeRuleForDeadline($deadline);
        $config = $rule && ! empty($rule->penalty_rules)
            ? (is_array($rule->penalty_rules) ? $rule->penalty_rules : json_decode($rule->penalty_rules, true))
            : null;
        $normalized = $config ? OfficialFeePenaltyCalculator::normalizeConfig($config) : null;

        if ($normalized && $normalized['enabled'] && $normalized['tiers']) {
            $origin = $normalized['count_from'] === OfficialFeePenaltyCalculator::COUNT_FROM_GRACE_END && $graceEnd
                ? $graceEnd
                : $due;
            $result = OfficialFeePenaltyCalculator::calculate($base, $due, $config, $asOf, $graceEnd);

            $snapshot['source'] = 'official_fee_rule';
            $snapshot['rule_id'] = (int) $rule->id;
            $snapshot['rule_applicant_type'] = $rule->applicant_type ?? null;
            $snapshot['count_from'] = $origin->equalTo($due) ? 'due_date' : 'grace_period_end';
            $snapshot['periods_elapsed'] = (int) $result['periods_elapsed'];
            $snapshot['period_unit'] = $normalized['period_unit'];
            $snapshot['live_late_fees'] = round((float) $result['penalty_amount'], 2);
            $snapshot['schedule'] = $this->penaltySchedule($base, $due, $graceEnd, $origin, $config, $normalized, $asOf);

            if ($asOf->gt($origin)) {
                $snapshot['current'] = [
                    'label' => $result['tier_label'] ?? null,
                    'penalty' => round((float) $result['penalty_amount'], 2),
                    'effect' => $result['effect_description'] ?? null,
                ];
            }
            foreach ($snapshot['schedule'] as $row) {
                if ($row['starts_on'] > $asOf->toDateString() && $row['penalty'] !== ($snapshot['current']['penalty'] ?? 0.0)) {
                    $snapshot['next'] = $row;
                    break;
                }
            }
        } else {
            $countryRule = Schema::hasTable('pt_annual_fee_country_rules')
                ? DB::table('pt_annual_fee_country_rules')
                    ->where('country_id', $deadline->country_id)
                    ->where('year_number', $deadline->fee_year)
                    ->where('is_active', true)
                    ->first()
                : null;
            $percent = (float) ($countryRule->late_payment_surcharge_percent ?? 0);
            $fixed = (float) ($countryRule->late_payment_surcharge_fixed ?? 0);

            if ($countryRule && ($percent > 0 || $fixed > 0)) {
                $amount = round(max($base * $percent / 100, $fixed), 2);
                $late = $asOf->gt($graceEnd ?? $due) ? $amount : 0.0;
                $snapshot['source'] = 'country_rule';
                $snapshot['rule_id'] = (int) $countryRule->id;
                $snapshot['live_late_fees'] = $late;
                $snapshot['current'] = $late > 0 ? ['label' => 'Late payment surcharge', 'penalty' => $late, 'effect' => null] : null;
                $snapshot['schedule'] = [[
                    'label' => 'Late payment surcharge',
                    'starts_on' => ($graceEnd ?? $due)->copy()->addDay()->toDateString(),
                    'ends_on' => null,
                    'penalty' => $amount,
                    'total' => round($base + $amount, 2),
                    'active' => $late > 0,
                ]];
                if ($late <= 0) {
                    $snapshot['next'] = $snapshot['schedule'][0];
                }
            }
        }

        if ($frozen) {
            $snapshot['live_late_fees'] = $saved;
        }

        return $this->finishSnapshot($snapshot, $deadline);
    }

    protected function finishSnapshot(array $snapshot, object $deadline): array
    {
        $snapshot['out_of_sync'] = ! $snapshot['frozen']
            && $snapshot['source'] !== 'none'
            && abs($snapshot['live_late_fees'] - $snapshot['saved_late_fees']) >= 0.01;
        $snapshot['live_total'] = round(
            (float) ($deadline->official_fee ?? 0)
            + (float) ($deadline->agent_fee ?? 0)
            + (float) ($deadline->service_fee ?? 0)
            + (float) ($deadline->surcharge ?? 0)
            + $snapshot['live_late_fees']
            - (float) ($deadline->discount_amount ?? 0),
            2
        );

        return $snapshot;
    }

    /**
     * Dated rows for each penalty tier (start/end use the same period arithmetic as the charge).
     *
     * @return array<int, array{label: ?string, starts_on: string, ends_on: ?string, penalty: float, total: float, active: bool}>
     */
    protected function penaltySchedule(float $base, Carbon $due, ?Carbon $graceEnd, Carbon $origin, array $config, array $normalized, Carbon $asOf): array
    {
        $rows = [];
        foreach ($normalized['tiers'] as $tier) {
            $from = max(1, (int) $tier['from']);
            $to = $tier['to'] !== null ? (int) $tier['to'] : null;
            $start = $from === 1
                ? $origin->copy()
                : OfficialFeePenaltyCalculator::endDateForPeriodIndex($origin, $from - 1, $normalized)->addDay();
            $end = $to !== null ? OfficialFeePenaltyCalculator::endDateForPeriodIndex($origin, $to, $normalized) : null;

            $probe = $start->gt($origin) ? $start : $origin->copy()->addDay();
            $charge = OfficialFeePenaltyCalculator::calculate($base, $due, $config, $probe, $graceEnd);

            $rows[] = [
                'label' => $tier['label'] ?: null,
                'starts_on' => $start->toDateString(),
                'ends_on' => $end?->toDateString(),
                'penalty' => round((float) $charge['penalty_amount'], 2),
                'total' => round((float) $charge['total_official_fee'], 2),
                'active' => $asOf->gt($origin) && $asOf->gte($start) && ($end === null || $asOf->lte($end)),
            ];
        }

        return $rows;
    }

    /**
     * Resolve the best-matching official fee rule for an annual fee deadline.
     * When the designation has no applicant type, the schedule whose fee equals the saved official fee wins.
     */
    protected function resolveOfficialFeeRuleForDeadline(object $deadline): ?object
    {
        if (empty($deadline->country_id) || empty($deadline->fee_year)) {
            return null;
        }

        $applicantType = $this->applicantTypeForDeadline($deadline);
        $rule = OfficialFeeRuleContext::resolveRule((int) $deadline->country_id, (int) $deadline->fee_year, $applicantType);

        $savedFee = isset($deadline->official_fee) ? round((float) $deadline->official_fee, 2) : null;
        if ($applicantType === null && $rule && $savedFee !== null && round((float) $rule->official_fee, 2) !== $savedFee) {
            $alternative = OfficialFeeRuleContext::resolveRule((int) $deadline->country_id, (int) $deadline->fee_year, 'individual');
            if ($alternative && round((float) $alternative->official_fee, 2) === $savedFee) {
                return $alternative;
            }
        }

        return $rule;
    }

    /**
     * Applicant type of the deadline's country designation (divisionals inherit from the parent designation).
     */
    protected function applicantTypeForDeadline(object $deadline): ?string
    {
        if (! Schema::hasColumn('pt_country_details_tkts', 'applicant_type')) {
            return null;
        }

        $detailId = $deadline->country_detail_id ?? null;
        if (! $detailId && ! empty($deadline->patent_id)) {
            $detailId = DB::table('pt_country_details_tkts')
                ->where('table_id', $deadline->patent_id)
                ->where('table_type', 'pt_patent_tkts')
                ->where('country_id', $deadline->country_id)
                ->value('id');
        }

        return $detailId
            ? (OfficialFeeRuleContext::forCountryDetail((int) $detailId)['applicant_type'] ?? null)
            : null;
    }

    /**
     * Generate annual fee deadlines for all active patents
     */
    public function generateDeadlinesForAllPatents(int $startYear = null, int $endYear = null): array
    {
        $startYear = $startYear ?? Carbon::now()->year;
        $endYear = $endYear ?? $startYear + 2;

        $results = [
            'created' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        // Get all active patents with countries
        $patents = DB::table('pt_patent_tkts as pt')
            ->join('pt_country_fks as cf', function ($join) {
                $join->on('cf.table_id', '=', 'pt.id')
                     ->where('cf.table_type', '=', 'pt_patent_tkts');
            })
            ->join('pt_countries as c', 'c.id', '=', 'cf.country_id')
            ->leftJoin('pt_country_details_tkts as cdt', function ($join) {
                $join->on('cdt.table_id', '=', 'pt.id')
                     ->on('cdt.country_id', '=', 'c.id')
                     ->where('cdt.table_type', '=', 'pt_patent_tkts');
            })
            ->where('pt.application_status', 'Active')
            ->select([
                'pt.id as patent_id',
                'c.id as country_id',
                'pt.pct_date',
                'pt.created_at',
                'cdt.filing_date',
            ])
            ->get();

        foreach ($patents as $patent) {
            $filingDate = $patent->filing_date ?? $patent->pct_date ?? $patent->created_at;
            if (!$filingDate) {
                $results['skipped']++;
                continue;
            }

            $filingYear = Carbon::parse($filingDate)->year;

            for ($year = $startYear; $year <= $endYear; $year++) {
                $feeYear = $year - $filingYear + 1;
                
                // Skip if fee year is not valid (too early or too late)
                if ($feeYear < 2 || $feeYear > 20) {
                    continue;
                }

                try {
                    // Check if deadline already exists
                    $exists = DB::table('pt_annual_fee_deadlines')
                        ->where('patent_id', $patent->patent_id)
                        ->where('country_id', $patent->country_id)
                        ->where('fee_year', $feeYear)
                        ->exists();

                    if ($exists) {
                        $results['skipped']++;
                        continue;
                    }

                    // Calculate fees
                    $feeData = $this->calculateFees($patent->patent_id, $patent->country_id, $feeYear);
                    if (empty($feeData['due_date_reliable'])) {
                        $results['skipped']++;
                        continue;
                    }

                    // Create deadline
                    $this->createDeadline($feeData);
                    $results['created']++;

                } catch (\Exception $e) {
                    $results['errors'][] = "Patent {$patent->patent_id}, Country {$patent->country_id}, Year {$feeYear}: " . $e->getMessage();
                    Log::error("Error generating deadline: " . $e->getMessage());
                }
            }
        }

        return $results;
    }

    /**
     * Get report data
     */
    public function getReportData(array $filters = []): array
    {
        $baseQuery = DB::table('pt_annual_fee_deadlines as afd')
            ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
            ->join('pt_countries as c', 'afd.country_id', '=', 'c.id');

        $baseQuery = $this->applyFilters($baseQuery, $filters);

        return [
            // Summary Statistics
            'summary' => $this->getDashboardStatistics($filters),

            // By Country
            'by_country' => (clone $baseQuery)
                ->select([
                    'c.name as country_name',
                    'c.id as country_id',
                    DB::raw('COUNT(*) as total_deadlines'),
                    DB::raw("SUM(CASE WHEN afd.status = 'pending' THEN 1 ELSE 0 END) as pending"),
                    DB::raw("SUM(CASE WHEN afd.status = 'paid' THEN 1 ELSE 0 END) as paid"),
                    DB::raw("SUM(CASE WHEN afd.status = 'overdue' THEN 1 ELSE 0 END) as overdue"),
                    DB::raw('SUM(afd.total_amount_due) as total_amount'),
                    DB::raw('COALESCE((SELECT SUM(amount_usd) FROM pt_annual_fee_payments WHERE deadline_id = afd.id), 0) as amount_paid'),
                ])
                ->groupBy('c.id', 'c.name')
                ->orderBy('total_amount', 'desc')
                ->get(),

            // By Fee Year
            'by_year' => (clone $baseQuery)
                ->select([
                    'afd.fee_year',
                    DB::raw('COUNT(*) as total_deadlines'),
                    DB::raw("SUM(CASE WHEN afd.status = 'pending' THEN 1 ELSE 0 END) as pending"),
                    DB::raw("SUM(CASE WHEN afd.status = 'paid' THEN 1 ELSE 0 END) as paid"),
                    DB::raw("SUM(CASE WHEN afd.status = 'overdue' THEN 1 ELSE 0 END) as overdue"),
                    DB::raw('SUM(afd.total_amount_due) as total_amount'),
                ])
                ->groupBy('afd.fee_year')
                ->orderBy('afd.fee_year', 'asc')
                ->get(),

            // By Month (Due Date)
            'by_month' => (clone $baseQuery)
                ->select([
                    DB::raw('DATE_FORMAT(afd.due_date, "%Y-%m") as month'),
                    DB::raw('COUNT(*) as total_deadlines'),
                    DB::raw('SUM(afd.total_amount_due) as total_amount'),
                    DB::raw("COALESCE((SELECT SUM(amount_usd) FROM pt_annual_fee_payments WHERE deadline_id = afd.id), 0) as amount_paid"),
                ])
                ->groupBy(DB::raw('DATE_FORMAT(afd.due_date, "%Y-%m")'))
                ->orderBy('month', 'asc')
                ->get(),

            // Client Confirmation Status
            'by_confirmation_status' => (clone $baseQuery)
                ->select([
                    'afd.client_confirmation_status',
                    DB::raw('COUNT(*) as count'),
                    DB::raw('SUM(afd.total_amount_due) as total_amount'),
                ])
                ->groupBy('afd.client_confirmation_status')
                ->get(),

            // Upcoming Critical Deadlines
            'critical_deadlines' => (clone $baseQuery)
                ->where('afd.status', '!=', 'paid')
                ->where('afd.status', '!=', 'waived')
                ->where('afd.due_date', '<=', Carbon::today()->addDays(30))
                ->select([
                    'afd.*',
                    DB::raw("COALESCE((SELECT cdt.aipt_ref FROM pt_country_details_tkts cdt WHERE cdt.table_id = pt.id AND cdt.table_type = 'pt_patent_tkts' AND cdt.country_id = afd.country_id AND (cdt.aipt_ref IS NOT NULL AND cdt.aipt_ref != '') LIMIT 1), pt.aipt_ref) as aipt_ref"),
                    'pt.application_title',
                    'c.name as country_name',
                ])
                ->orderBy('afd.due_date', 'asc')
                ->limit(20)
                ->get(),
        ];
    }

    /**
     * Payment workflow steps that are stored only in pt_annual_fee_history
     * (no dedicated columns): the latest row per field is the current answer.
     */
    const WORKFLOW_CLIENT_PAID = 'workflow_client_paid';
    const WORKFLOW_GOV_PAID = 'workflow_gov_paid';

    /**
     * Workflow stage => [icon, label, colour]. Single source for the list filter, list rows,
     * the show page card and the Excel tabs — edit names/colours here only.
     */
    public static function paymentWorkflowStages(): array
    {
        return [
            'awaiting' => ['clock', __('Awaiting Confirmation'), '#FFFFFF'],
            'confirmed' => ['check', __('Confirmed-unpaid'), '#FFFF00'],
            'client-paid' => ['hand-holding-usd', __('Client Paid - Office Unpaid'), '#217E21'],
            'third-party' => ['handshake', __('Paid by Third Party'), '#FFA500'],
            'declined' => ['times-circle', __('Declined'), '#FF0000'],
            'advance' => ['exclamation-triangle', __('Office Paid Before Client'), '#7C3AED'],
            'done' => ['check-double', __('Client & Office Paid'), '#00008B'],
        ];
    }

    /** Black text on light backgrounds, white on dark ones (perceived brightness, YIQ). */
    public static function textColorOn(string $hex): string
    {
        [$r, $g, $b] = array_map('hexdec', str_split(ltrim($hex, '#'), 2));

        return ($r * 299 + $g * 587 + $b * 114) / 1000 >= 150 ? '#000000' : '#FFFFFF';
    }

    /**
     * Derive the workflow stage from the confirmation status and the two payment answers.
     */
    public static function paymentWorkflowStage(?string $confirmationStatus, ?bool $clientPaid, ?bool $govPaid): string
    {
        if ($confirmationStatus === self::CONFIRMATION_DECLINED) {
            return 'declined';
        }
        if ($confirmationStatus === self::CONFIRMATION_THIRD_PARTY) {
            return 'third-party';
        }
        if ($confirmationStatus !== self::CONFIRMATION_CONFIRMED) {
            return 'awaiting';
        }
        if ($clientPaid) {
            return $govPaid ? 'done' : 'client-paid';
        }
        // client not paid (or not answered yet)
        return $govPaid ? 'advance' : 'confirmed';
    }

    /**
     * Latest payment workflow answers for many deadlines in one query.
     * Returns [deadline_id => ['client_paid' => ?bool, 'gov_paid' => ?bool]].
     */
    public function getPaymentWorkflowStates(array $deadlineIds): array
    {
        $states = array_fill_keys($deadlineIds, ['client_paid' => null, 'gov_paid' => null]);
        if (!$deadlineIds) {
            return $states;
        }

        $latestIds = DB::table('pt_annual_fee_history')
            ->selectRaw('MAX(id)')
            ->whereIn('deadline_id', $deadlineIds)
            ->whereIn('field_changed', [self::WORKFLOW_CLIENT_PAID, self::WORKFLOW_GOV_PAID])
            ->groupBy('deadline_id', 'field_changed');

        $rows = DB::table('pt_annual_fee_history')
            ->whereIn('id', $latestIds)
            ->get(['deadline_id', 'field_changed', 'new_value']);

        foreach ($rows as $row) {
            $key = $row->field_changed === self::WORKFLOW_CLIENT_PAID ? 'client_paid' : 'gov_paid';
            $states[$row->deadline_id][$key] = $row->new_value === '1';
        }

        return $states;
    }

    /**
     * Set ->workflow_stage on each deadline row (one history query for all of them).
     */
    public function attachWorkflowStages(iterable $deadlines): void
    {
        $ids = [];
        foreach ($deadlines as $deadline) {
            $ids[] = $deadline->id;
        }

        $states = $this->getPaymentWorkflowStates($ids);
        foreach ($deadlines as $deadline) {
            $state = $states[$deadline->id];
            $deadline->workflow_stage = self::paymentWorkflowStage(
                $deadline->client_confirmation_status, $state['client_paid'], $state['gov_paid']
            );
        }
    }

    /**
     * Restrict a deadlines query (aliased afd) to one workflow stage.
     */
    protected function applyWorkflowStageFilter($query, string $stage): void
    {
        $latest = fn (string $field) => "(SELECT h.new_value FROM pt_annual_fee_history h WHERE h.deadline_id = afd.id AND h.field_changed = '{$field}' ORDER BY h.id DESC LIMIT 1)";
        $cp = $latest(self::WORKFLOW_CLIENT_PAID);
        $gp = $latest(self::WORKFLOW_GOV_PAID);
        $confirmed = "afd.client_confirmation_status = 'confirmed'";

        $sql = match ($stage) {
            'awaiting' => "COALESCE(afd.client_confirmation_status, 'pending') NOT IN ('confirmed', 'declined', 'paid_by_third_party')",
            'declined' => "afd.client_confirmation_status = 'declined'",
            'third-party' => "afd.client_confirmation_status = 'paid_by_third_party'",
            // client not paid / not answered yet, office not paid
            'confirmed' => "{$confirmed} AND COALESCE({$cp}, '0') = '0' AND COALESCE({$gp}, '0') = '0'",
            'advance' => "{$confirmed} AND COALESCE({$cp}, '0') = '0' AND {$gp} = '1'",
            'client-paid' => "{$confirmed} AND {$cp} = '1' AND COALESCE({$gp}, '0') = '0'",
            'done' => "{$confirmed} AND {$cp} = '1' AND {$gp} = '1'",
            default => null,
        };

        if ($sql) {
            $query->whereRaw("({$sql})");
        }
    }

    /**
     * Current payment workflow answers + its audit log for a deadline.
     * client_paid / gov_paid are true, false or null (not answered yet).
     */
    public function getPaymentWorkflow(int $deadlineId): array
    {
        $log = DB::table('pt_annual_fee_history as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.performed_by')
            ->select('h.id', 'h.action', 'h.field_changed', 'h.old_value', 'h.new_value', 'h.description', 'h.created_at', 'u.name as performed_by_name')
            ->where('h.deadline_id', $deadlineId)
            ->whereIn('h.field_changed', ['client_confirmation_status', self::WORKFLOW_CLIENT_PAID, self::WORKFLOW_GOV_PAID])
            ->orderByDesc('h.id')
            ->get();

        $latest = fn (string $field) => optional($log->firstWhere('field_changed', $field))->new_value;
        $toBool = fn ($v) => $v === null ? null : $v === '1';

        return [
            'client_paid' => $toBool($latest(self::WORKFLOW_CLIENT_PAID)),
            'gov_paid' => $toBool($latest(self::WORKFLOW_GOV_PAID)),
            'log' => $log,
        ];
    }

    /**
     * Record a payment workflow answer (client paid us / we paid the government office).
     *
     * @throws \InvalidArgumentException when the step is not allowed in the current state
     */
    public function setPaymentWorkflowStep(
        int $deadlineId,
        string $step,
        bool $value,
        int $userId,
        ?string $ipAddress,
        ?string $userAgent,
        bool $acknowledged = false,
        ?string $changeReason = null
    ): void {
        $deadline = DB::table('pt_annual_fee_deadlines')->where('id', $deadlineId)->first();
        if (!$deadline) {
            throw new \InvalidArgumentException('Deadline not found.');
        }
        if ($deadline->client_confirmation_status !== self::CONFIRMATION_CONFIRMED) {
            throw new \InvalidArgumentException('The client must confirm before recording payments.');
        }

        $workflow = $this->getPaymentWorkflow($deadlineId);
        $field = $step === 'client_paid' ? self::WORKFLOW_CLIENT_PAID : self::WORKFLOW_GOV_PAID;
        $old = $workflow[$step];

        if ($step === 'gov_paid') {
            if ($workflow['client_paid'] === null) {
                throw new \InvalidArgumentException('Answer whether the client paid first.');
            }
            if ($value && $workflow['client_paid'] !== true && !$acknowledged) {
                throw new \InvalidArgumentException('Paying the government office before the client pays requires confirmation.');
            }
        }

        if ($old === $value) {
            return;
        }

        // Any change after the first answer needs a reason
        $changeReason = trim((string) $changeReason);
        if ($old !== null && $changeReason === '') {
            throw new \InvalidArgumentException('Please enter the reason for changing this answer.');
        }

        $description = $step === 'client_paid'
            ? 'Client paid us: ' . ($value ? 'Yes' : 'No')
            : 'Paid government office: ' . ($value ? 'Yes' : 'No')
                . ($value && $workflow['client_paid'] !== true ? ' (before client payment — confirmed by user)' : '');
        if ($changeReason !== '') {
            $description .= self::CHANGE_REASON_MARKER . $changeReason;
        }

        DB::transaction(function () use ($deadlineId, $field, $old, $value, $description, $userId, $ipAddress, $userAgent) {
            DB::table('pt_annual_fee_history')->insert([
                'deadline_id' => $deadlineId,
                'action' => $field,
                'field_changed' => $field,
                'old_value' => $old === null ? null : ($old ? '1' : '0'),
                'new_value' => $value ? '1' : '0',
                'description' => $description,
                'performed_by' => $userId,
                'ip_address' => $ipAddress,
                'user_agent' => substr($userAgent ?? '', 0, 500),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('pt_annual_fee_deadlines')->where('id', $deadlineId)->update([
                'updated_by' => $userId,
                'last_action' => $field . '_' . ($value ? 'yes' : 'no'),
                'last_action_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * Log history entry (public wrapper)
     */
    public function logDeadlineHistory(int $deadlineId, string $action, ?string $fieldChanged = null, $oldValue = null, $newValue = null, ?string $description = null): void
    {
        $this->logHistory($deadlineId, $action, $fieldChanged, $oldValue, $newValue, $description);
    }

    /**
     * Log history entry
     */
    protected function logHistory(int $deadlineId, string $action, ?string $fieldChanged = null, $oldValue = null, $newValue = null, ?string $description = null): void
    {
        try {
            DB::table('pt_annual_fee_history')->insert([
                'deadline_id' => $deadlineId,
                'action' => $action,
                'field_changed' => $fieldChanged,
                'old_value' => is_array($oldValue) ? json_encode($oldValue) : $oldValue,
                'new_value' => is_array($newValue) ? json_encode($newValue) : $newValue,
                'description' => $description,
                'performed_by' => auth()->id() ?? 1,
                'ip_address' => request()->ip(),
                'user_agent' => substr(request()->userAgent() ?? '', 0, 500),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning("Failed to log annual fee history: " . $e->getMessage());
        }
    }

    /**
     * Calculate payment probability for a deadline
     * Uses AI-like scoring based on multiple factors
     */
    public function calculatePaymentProbability(int $deadlineId): array
    {
        $deadline = $this->getDeadlineDetails($deadlineId);
        
        if (!$deadline) {
            return ['probability' => 0, 'factors' => [], 'recommendation' => 'Deadline not found'];
        }

        $factors = [];
        $score = 50; // Base score

        // Factor 1: Client Payment History (Weight: 25%)
        $clientHistory = $this->getClientPaymentHistory($deadline->patent_id);
        $historyScore = $clientHistory['on_time_rate'] ?? 50;
        $factors['payment_history'] = [
            'name' => 'Payment History',
            'score' => $historyScore,
            'weight' => 25,
            'detail' => "Client has {$clientHistory['total_paid']}/{$clientHistory['total_deadlines']} fees paid on time",
            'impact' => $historyScore >= 75 ? 'positive' : ($historyScore >= 50 ? 'neutral' : 'negative')
        ];
        $score += (($historyScore - 50) * 0.25);

        // Factor 2: Confirmation Status (Weight: 20%)
        $confStatus = $deadline->client_confirmation_status ?? 'pending';
        $confScore = match($confStatus) {
            'confirmed' => 95,
            'sent' => 60,
            'pending' => 40,
            'declined' => 10,
            default => 30
        };
        $factors['confirmation_status'] = [
            'name' => 'Client Confirmation',
            'score' => $confScore,
            'weight' => 20,
            'detail' => "Status: " . ucfirst(str_replace('_', ' ', $confStatus)),
            'impact' => $confScore >= 70 ? 'positive' : ($confScore >= 40 ? 'neutral' : 'negative')
        ];
        $score += (($confScore - 50) * 0.20);

        // Factor 3: Days Until Due (Weight: 20%)
        $daysUntilDue = (int) Carbon::parse($deadline->due_date)->diffInDays(Carbon::today(), false) * -1;
        $dueScore = $daysUntilDue < 0 ? max(10, 50 + $daysUntilDue) : min(90, 50 + ($daysUntilDue * 0.5));
        $factors['time_remaining'] = [
            'name' => 'Time Remaining',
            'score' => $dueScore,
            'weight' => 20,
            'detail' => $daysUntilDue < 0 ? abs($daysUntilDue) . " days overdue" : ($daysUntilDue == 0 ? "Due today" : $daysUntilDue . " days left"),
            'impact' => $daysUntilDue > 30 ? 'positive' : ($daysUntilDue >= 0 ? 'neutral' : 'negative')
        ];
        $score += (($dueScore - 50) * 0.20);

        // Factor 4: Amount Size (Weight: 15%)
        $amount = $deadline->total_amount_due ?? 0;
        $amountScore = $amount < 500 ? 80 : ($amount < 2000 ? 70 : ($amount < 5000 ? 55 : 40));
        $factors['amount_size'] = [
            'name' => 'Fee Amount',
            'score' => $amountScore,
            'weight' => 15,
            'detail' => "$" . number_format($amount, 2) . " - " . ($amount < 1000 ? "Low" : ($amount < 3000 ? "Medium" : "High")),
            'impact' => $amountScore >= 70 ? 'positive' : ($amountScore >= 50 ? 'neutral' : 'negative')
        ];
        $score += (($amountScore - 50) * 0.15);

        // Factor 5: Country Risk (Weight: 10%)
        $countryRisk = $this->getCountryPaymentRisk($deadline->country_id);
        $countryScore = 100 - ($countryRisk['risk_level'] ?? 30);
        $factors['country_risk'] = [
            'name' => 'Country Risk',
            'score' => $countryScore,
            'weight' => 10,
            'detail' => $deadline->country_name . " - " . ($countryRisk['risk_label'] ?? 'Medium Risk'),
            'impact' => $countryScore >= 70 ? 'positive' : ($countryScore >= 50 ? 'neutral' : 'negative')
        ];
        $score += (($countryScore - 50) * 0.10);

        // Factor 6: Communication Response (Weight: 10%)
        $commScore = $this->getClientCommunicationScore($deadline->patent_id);
        $factors['communication'] = [
            'name' => 'Client Responsiveness',
            'score' => $commScore,
            'weight' => 10,
            'detail' => $commScore >= 70 ? "Highly responsive" : ($commScore >= 50 ? "Moderately responsive" : "Low responsiveness"),
            'impact' => $commScore >= 70 ? 'positive' : ($commScore >= 50 ? 'neutral' : 'negative')
        ];
        $score += (($commScore - 50) * 0.10);

        // Clamp final score
        $finalScore = max(5, min(98, $score));

        // Generate recommendation
        $recommendation = $this->generatePaymentRecommendation($finalScore, $factors, $deadline);

        // Predict expected payment date
        $expectedPaymentDate = $this->predictPaymentDate($deadline, $finalScore);

        return [
            'probability' => round($finalScore, 1),
            'probability_label' => $this->getProbabilityLabel($finalScore),
            'probability_color' => $this->getProbabilityColor($finalScore),
            'factors' => $factors,
            'recommendation' => $recommendation,
            'expected_payment_date' => $expectedPaymentDate,
            'risk_level' => $finalScore >= 70 ? 'low' : ($finalScore >= 50 ? 'medium' : 'high'),
            'action_items' => $this->getActionItems($factors, $deadline),
            'trend' => $this->calculateTrend($deadline)
        ];
    }

    /**
     * Get client payment history stats
     */
    protected function getClientPaymentHistory(int $patentId): array
    {
        $stats = DB::table('pt_annual_fee_deadlines as d')
            ->join('pt_patent_tkts as p', 'd.patent_id', '=', 'p.id')
            ->leftJoin('pt_clients_fks as cf', function($join) {
                $join->on('cf.table_id', '=', 'p.id')
                     ->where('cf.table_type', '=', 'pt_patent_tkts');
            })
            ->where('p.id', $patentId)
            ->orWhere(function($q) use ($patentId) {
                $patent = DB::table('pt_patent_tkts')->where('id', $patentId)->first();
                if ($patent) {
                    $q->whereExists(function($subQ) use ($patent) {
                        $subQ->select(DB::raw(1))
                             ->from('pt_clients_fks as cf2')
                             ->whereRaw('cf2.table_id = p.id')
                             ->where('cf2.table_type', 'pt_patent_tkts')
                             ->whereIn('cf2.pt_client_id', function($innerQ) use ($patent) {
                                 $innerQ->select('pt_client_id')
                                        ->from('pt_clients_fks')
                                        ->where('table_id', $patent->id)
                                        ->where('table_type', 'pt_patent_tkts');
                             });
                    });
                }
            })
            ->selectRaw("
                COUNT(*) as total_deadlines,
                SUM(CASE WHEN d.status = 'paid' THEN 1 ELSE 0 END) as total_paid,
                SUM(CASE WHEN d.status = 'paid' AND d.paid_date <= d.due_date THEN 1 ELSE 0 END) as paid_on_time,
                SUM(CASE WHEN d.status = 'overdue' THEN 1 ELSE 0 END) as overdue_count,
                AVG(CASE WHEN d.status = 'paid' THEN DATEDIFF(d.paid_date, d.due_date) ELSE NULL END) as avg_days_late
            ")
            ->first();

        $totalDeadlines = $stats->total_deadlines ?? 1;
        $onTimeRate = $totalDeadlines > 0 
            ? (($stats->paid_on_time ?? 0) / $totalDeadlines) * 100 
            : 50;

        return [
            'total_deadlines' => $totalDeadlines,
            'total_paid' => $stats->total_paid ?? 0,
            'paid_on_time' => $stats->paid_on_time ?? 0,
            'overdue_count' => $stats->overdue_count ?? 0,
            'avg_days_late' => round($stats->avg_days_late ?? 0, 1),
            'on_time_rate' => round($onTimeRate, 1)
        ];
    }

    /**
     * Get country payment risk level
     */
    protected function getCountryPaymentRisk(int $countryId): array
    {
        // Calculate risk based on historical data
        $stats = DB::table('pt_annual_fee_deadlines as d')
            ->where('d.country_id', $countryId)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN d.status = 'overdue' THEN 1 ELSE 0 END) as overdue,
                SUM(CASE WHEN d.status = 'paid' AND d.paid_date > d.due_date THEN 1 ELSE 0 END) as late_paid
            ")
            ->first();

        $total = $stats->total ?? 1;
        $overdue = ($stats->overdue ?? 0) + ($stats->late_paid ?? 0);
        $riskLevel = $total > 0 ? ($overdue / $total) * 100 : 30;

        return [
            'risk_level' => min(80, $riskLevel),
            'risk_label' => $riskLevel < 20 ? 'Low Risk' : ($riskLevel < 40 ? 'Medium Risk' : 'High Risk')
        ];
    }

    /**
     * Get client communication responsiveness score
     */
    protected function getClientCommunicationScore(int $patentId): int
    {
        $responses = DB::table('pt_annual_fee_client_communications')
            ->where('patent_id', $patentId)
            ->selectRaw("
                COUNT(*) as total_sent,
                SUM(CASE WHEN responded_at IS NOT NULL THEN 1 ELSE 0 END) as responded,
                AVG(CASE WHEN responded_at IS NOT NULL THEN DATEDIFF(responded_at, sent_at) ELSE NULL END) as avg_response_days
            ")
            ->first();

        if (!$responses || $responses->total_sent == 0) {
            return 50; // Default score
        }

        $responseRate = ($responses->responded / $responses->total_sent) * 100;
        $avgDays = $responses->avg_response_days ?? 7;
        
        // Score based on response rate and speed
        $score = ($responseRate * 0.7) + (max(0, 100 - ($avgDays * 5)) * 0.3);
        
        return min(95, max(10, round($score)));
    }

    /**
     * Generate payment recommendation
     */
    protected function generatePaymentRecommendation(float $probability, array $factors, object $deadline): string
    {
        if ($probability >= 85) {
            return "✅ High likelihood of payment. Continue standard follow-up procedures.";
        } elseif ($probability >= 70) {
            return "👍 Good payment probability. Send a gentle reminder 7 days before due date.";
        } elseif ($probability >= 50) {
            $lowestFactor = collect($factors)->sortBy('score')->first();
            return "⚠️ Moderate risk. Focus on improving: {$lowestFactor['name']}. Consider direct client contact.";
        } elseif ($probability >= 30) {
            return "🔶 At risk of non-payment. Recommend immediate escalation and personal outreach to client.";
        } else {
            return "🚨 High risk of non-payment. Escalate immediately. Consider alternative payment arrangements or fee waiver discussion.";
        }
    }

    /**
     * Predict expected payment date
     */
    protected function predictPaymentDate(object $deadline, float $probability): ?string
    {
        $dueDate = Carbon::parse($deadline->due_date);
        $today = Carbon::today();
        
        if ($deadline->status === 'paid') {
            return $deadline->paid_date;
        }

        if ($probability >= 80) {
            // Likely to pay before or on due date
            $predictedDate = $dueDate->copy()->subDays(rand(1, 5));
        } elseif ($probability >= 60) {
            // Likely to pay around due date
            $predictedDate = $dueDate->copy()->addDays(rand(0, 10));
        } elseif ($probability >= 40) {
            // Likely late payment
            $predictedDate = $dueDate->copy()->addDays(rand(15, 45));
        } else {
            // May not pay or very late
            $predictedDate = $dueDate->copy()->addDays(rand(60, 120));
        }

        // Don't predict past dates
        if ($predictedDate->lt($today)) {
            $predictedDate = $today->copy()->addDays(rand(7, 30));
        }

        return $predictedDate->format('Y-m-d');
    }

    /**
     * Get probability label
     */
    protected function getProbabilityLabel(float $probability): string
    {
        if ($probability >= 85) return 'Very High';
        if ($probability >= 70) return 'High';
        if ($probability >= 55) return 'Moderate';
        if ($probability >= 40) return 'Low';
        return 'Very Low';
    }

    /**
     * Get probability color for UI
     */
    protected function getProbabilityColor(float $probability): string
    {
        if ($probability >= 75) return '#10b981'; // Green
        if ($probability >= 55) return '#f59e0b'; // Orange
        return '#ef4444'; // Red
    }

    /**
     * Get action items based on factors
     */
    protected function getActionItems(array $factors, object $deadline): array
    {
        $items = [];
        
        foreach ($factors as $key => $factor) {
            if ($factor['score'] < 50) {
                switch ($key) {
                    case 'payment_history':
                        $items[] = ['priority' => 'high', 'action' => 'Review client payment history and consider payment plan options'];
                        break;
                    case 'confirmation_status':
                        $items[] = ['priority' => 'high', 'action' => 'Send confirmation request immediately if not already sent'];
                        break;
                    case 'time_remaining':
                        $items[] = ['priority' => 'urgent', 'action' => 'Escalate - deadline approaching or passed'];
                        break;
                    case 'amount_size':
                        $items[] = ['priority' => 'medium', 'action' => 'Consider offering installment payment option'];
                        break;
                    case 'communication':
                        $items[] = ['priority' => 'high', 'action' => 'Try alternative communication channels (phone, in-person)'];
                        break;
                }
            }
        }

        if ($deadline->client_confirmation_status === 'pending') {
            $items[] = ['priority' => 'medium', 'action' => 'Send client confirmation request'];
        }

        return $items;
    }

    /**
     * Calculate payment trend (improving/declining/stable)
     */
    protected function calculateTrend(object $deadline): array
    {
        // Simple trend based on recent history
        $recentHistory = DB::table('pt_annual_fee_history')
            ->where('deadline_id', $deadline->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $positiveActions = ['payment_recorded', 'client_confirmation_confirmed', 'confirmation_sent'];
        $negativeActions = ['status_changed_to_overdue', 'client_confirmation_declined', 'reminder_ignored'];

        $positiveCount = $recentHistory->filter(fn($h) => in_array($h->action, $positiveActions))->count();
        $negativeCount = $recentHistory->filter(fn($h) => in_array($h->action, $negativeActions))->count();

        if ($positiveCount > $negativeCount) {
            return ['direction' => 'up', 'label' => 'Improving', 'color' => '#10b981'];
        } elseif ($negativeCount > $positiveCount) {
            return ['direction' => 'down', 'label' => 'Declining', 'color' => '#ef4444'];
        }
        return ['direction' => 'stable', 'label' => 'Stable', 'color' => '#64748b'];
    }

    /**
     * Fast probability score for dashboards / lists (no heavy history queries).
     */
    public function calculateQuickProbability($deadline): float
    {
        $probability = 50.0;

        $daysUntilDue = (int) Carbon::parse($deadline->due_date)->diffInDays(Carbon::today(), false) * -1;
        if ($daysUntilDue < 0) {
            $probability -= min(30, abs($daysUntilDue) * 2);
        } elseif ($daysUntilDue > 60) {
            $probability += 15;
        } elseif ($daysUntilDue > 30) {
            $probability += 10;
        }

        if (($deadline->status ?? '') === 'overdue') {
            $probability -= 15;
        }

        $conf = $deadline->client_confirmation_status ?? null;
        if ($conf === 'confirmed') {
            $probability += 25;
        } elseif ($conf === 'declined') {
            $probability -= 40;
        } elseif ($conf === 'sent') {
            $probability += 5;
        } elseif ($conf === 'escalated') {
            $probability -= 10;
        }

        $amount = (float) ($deadline->total_amount_due ?? 0);
        if ($amount > 10000) {
            $probability -= 10;
        } elseif ($amount > 5000) {
            $probability -= 5;
        }

        $billing = $deadline->billing_status ?? null;
        if ($billing === 'invoice_created') {
            $probability += 5;
        }

        return max(0, min(100, round($probability, 1)));
    }

    /**
     * Get overall portfolio payment probability
     */
    public function getPortfolioProbability(array $filters = []): array
    {
        $dash = $this->buildProbabilityAnalyticsDashboard($filters);

        return [
            'total_amount' => $dash['kpis']['open_amount'],
            'expected_amount' => $dash['kpis']['expected_collection'],
            'average_probability' => $dash['kpis']['avg_probability'],
            'high_risk_count' => $dash['risk']['high']['count'],
            'total_deadlines' => $dash['kpis']['open_count'],
        ];
    }

    /**
     * Production Probability Analytics dashboard payload.
     * Answers: will clients pay, how much cash to expect, where risk concentrates,
     * aging, confirmation funnel, countries/clients, fee years, and next actions.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildProbabilityAnalyticsDashboard(array $filters = []): array
    {
        $today = Carbon::today();
        $periodDays = max(7, min(730, (int) ($filters['period'] ?? 90)));
        $horizonEnd = $today->copy()->addDays((int) $periodDays);

        $openQuery = DB::table('pt_annual_fee_deadlines as afd')
            ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
            ->join('pt_countries as c', 'afd.country_id', '=', 'c.id')
            ->whereIn('afd.status', ['pending', 'overdue', 'partially_paid']);

        if (! empty($filters['country_id'])) {
            $openQuery->where('afd.country_id', (int) $filters['country_id']);
        }
        if (! empty($filters['client_confirmation_status'])) {
            $openQuery->where('afd.client_confirmation_status', $filters['client_confirmation_status']);
        }
        if (! empty($filters['status']) && in_array($filters['status'], ['pending', 'overdue', 'partially_paid'], true)) {
            $openQuery->where('afd.status', $filters['status']);
        }
        if (! empty($filters['due_date_from'])) {
            $openQuery->where('afd.due_date', '>=', $filters['due_date_from']);
        }
        // Default horizon: overdue always included + dues within period
        if (! empty($filters['due_date_to'])) {
            $openQuery->where(function ($q) use ($filters, $today) {
                $q->where('afd.due_date', '<=', $filters['due_date_to'])
                    ->orWhere('afd.due_date', '<', $today->toDateString())
                    ->orWhere('afd.status', 'overdue');
            });
        } else {
            $openQuery->where(function ($q) use ($horizonEnd, $today) {
                $q->where('afd.due_date', '<=', $horizonEnd->toDateString())
                    ->orWhere('afd.due_date', '<', $today->toDateString())
                    ->orWhere('afd.status', 'overdue');
            });
        }

        $openRows = $openQuery->select([
            'afd.id',
            'afd.patent_id',
            'afd.country_id',
            'afd.fee_year',
            'afd.due_date',
            'afd.status',
            'afd.total_amount_due',
            'afd.currency',
            'afd.client_confirmation_status',
            'afd.billing_status',
            'afd.priority',
            'afd.late_fees',
            'pt.aipt_ref',
            'pt.application_title',
            'c.name as country_name',
            'c.code as country_code',
            DB::raw("(SELECT GROUP_CONCAT(DISTINCT cl.client_name SEPARATOR ', ')
                FROM pt_clients_fks cf
                JOIN pt_clients cl ON cl.id = cf.pt_client_id
                WHERE cf.table_id = pt.id AND cf.table_type = 'pt_patent_tkts'
                LIMIT 1) as client_names"),
        ])->get();

        $scored = $openRows->map(function ($row) use ($today) {
            $prob = $this->calculateQuickProbability($row);
            $amount = (float) ($row->total_amount_due ?? 0);
            $due = Carbon::parse($row->due_date)->startOfDay();
            $daysUntil = (int) ($due->diffInDays($today, false) * -1);
            $riskBand = $prob < 45 ? 'high' : ($prob < 70 ? 'medium' : 'low');

            $aging = 'later';
            if ($daysUntil < 0) {
                $aging = 'overdue';
            } elseif ($daysUntil <= 7) {
                $aging = 'd7';
            } elseif ($daysUntil <= 30) {
                $aging = 'd30';
            } elseif ($daysUntil <= 60) {
                $aging = 'd60';
            } elseif ($daysUntil <= 90) {
                $aging = 'd90';
            }

            $amountBand = 'xl';
            if ($amount < 500) {
                $amountBand = 'xs';
            } elseif ($amount < 1500) {
                $amountBand = 's';
            } elseif ($amount < 5000) {
                $amountBand = 'm';
            } elseif ($amount < 15000) {
                $amountBand = 'l';
            }

            return (object) array_merge((array) $row, [
                'probability' => $prob,
                'amount' => $amount,
                'expected' => round($amount * ($prob / 100), 2),
                'at_risk' => round($amount * (1 - $prob / 100), 2),
                'days_until' => $daysUntil,
                'risk_band' => $riskBand,
                'aging' => $aging,
                'amount_band' => $amountBand,
                'conf' => $row->client_confirmation_status ?? 'pending',
            ]);
        });

        if (! empty($filters['risk_level'])) {
            $scored = $scored->filter(fn ($r) => $r->risk_band === $filters['risk_level'])->values();
        }

        $openCount = $scored->count();
        $openAmount = round($scored->sum('amount'), 2);
        $expected = round($scored->sum('expected'), 2);
        $atRiskAmt = round($scored->sum('at_risk'), 2);
        $avgProb = $openCount ? round($scored->avg('probability'), 1) : 0.0;
        $weightedProb = $openAmount > 0
            ? round(($expected / $openAmount) * 100, 1)
            : 0.0;

        $riskBuckets = [
            'high' => ['count' => 0, 'amount' => 0.0, 'expected' => 0.0],
            'medium' => ['count' => 0, 'amount' => 0.0, 'expected' => 0.0],
            'low' => ['count' => 0, 'amount' => 0.0, 'expected' => 0.0],
        ];
        foreach ($scored as $r) {
            $riskBuckets[$r->risk_band]['count']++;
            $riskBuckets[$r->risk_band]['amount'] += $r->amount;
            $riskBuckets[$r->risk_band]['expected'] += $r->expected;
        }
        foreach ($riskBuckets as $k => $v) {
            $riskBuckets[$k]['amount'] = round($v['amount'], 2);
            $riskBuckets[$k]['expected'] = round($v['expected'], 2);
        }

        $agingLabels = [
            'overdue' => 'Overdue',
            'd7' => 'Due in 7 days',
            'd30' => 'Due in 8–30 days',
            'd60' => 'Due in 31–60 days',
            'd90' => 'Due in 61–90 days',
            'later' => 'Due after 90 days',
        ];
        $aging = [];
        foreach ($agingLabels as $key => $label) {
            $group = $scored->where('aging', $key);
            $aging[] = [
                'key' => $key,
                'label' => $label,
                'count' => $group->count(),
                'amount' => round($group->sum('amount'), 2),
                'expected' => round($group->sum('expected'), 2),
                'avg_probability' => $group->count() ? round($group->avg('probability'), 1) : 0,
            ];
        }

        $confOrder = ['pending', 'sent', 'confirmed', 'declined', 'no_response', 'escalated'];
        $confirmation = [];
        foreach ($confOrder as $status) {
            $group = $scored->where('conf', $status);
            if ($group->isEmpty() && ! in_array($status, ['pending', 'sent', 'confirmed', 'declined'], true)) {
                continue;
            }
            $confirmation[] = [
                'status' => $status,
                'label' => ucfirst(str_replace('_', ' ', $status)),
                'count' => $group->count(),
                'amount' => round($group->sum('amount'), 2),
                'avg_probability' => $group->count() ? round($group->avg('probability'), 1) : 0,
            ];
        }

        $byCountry = $scored->groupBy('country_id')->map(function ($group) {
            $first = $group->first();

            return [
                'country_id' => $first->country_id,
                'name' => $first->country_name,
                'code' => $first->country_code,
                'count' => $group->count(),
                'amount' => round($group->sum('amount'), 2),
                'expected' => round($group->sum('expected'), 2),
                'avg_probability' => round($group->avg('probability'), 1),
                'high_risk' => $group->where('risk_band', 'high')->count(),
                'overdue' => $group->where('aging', 'overdue')->count(),
            ];
        })->sortByDesc('amount')->values()->take(12)->all();

        $byCurrency = $scored->groupBy(fn ($r) => $r->currency ?: 'USD')->map(function ($group, $currency) {
            return [
                'currency' => $currency,
                'count' => $group->count(),
                'amount' => round($group->sum('amount'), 2),
                'expected' => round($group->sum('expected'), 2),
                'avg_probability' => round($group->avg('probability'), 1),
            ];
        })->sortByDesc('amount')->values()->all();

        $byFeeYear = $scored->groupBy('fee_year')->map(function ($group, $year) {
            return [
                'fee_year' => (int) $year,
                'count' => $group->count(),
                'amount' => round($group->sum('amount'), 2),
                'expected' => round($group->sum('expected'), 2),
                'avg_probability' => round($group->avg('probability'), 1),
            ];
        })->sortBy('fee_year')->values()->all();

        $amountBands = [
            'xs' => '< 500',
            's' => '500 – 1,500',
            'm' => '1,500 – 5,000',
            'l' => '5,000 – 15,000',
            'xl' => '15,000+',
        ];
        $byAmountBand = [];
        foreach ($amountBands as $key => $label) {
            $group = $scored->where('amount_band', $key);
            $byAmountBand[] = [
                'key' => $key,
                'label' => $label,
                'count' => $group->count(),
                'amount' => round($group->sum('amount'), 2),
                'avg_probability' => $group->count() ? round($group->avg('probability'), 1) : 0,
            ];
        }

        // Clients: aggregate by client_names string (multi-client patents share name list)
        $byClient = $scored->groupBy(fn ($r) => trim((string) ($r->client_names ?: 'Unassigned')))
            ->map(function ($group, $name) {
                return [
                    'name' => $name,
                    'count' => $group->count(),
                    'amount' => round($group->sum('amount'), 2),
                    'expected' => round($group->sum('expected'), 2),
                    'avg_probability' => round($group->avg('probability'), 1),
                    'high_risk' => $group->where('risk_band', 'high')->count(),
                ];
            });
        $topReliableClients = $byClient->sortByDesc('avg_probability')->values()->take(8)->all();
        $topRiskClients = $byClient->sortBy('avg_probability')->values()->take(8)->all();

        // Cashflow next 6 calendar months (open dues falling in each month)
        $cashflow = [];
        for ($i = 0; $i < 6; $i++) {
            $monthStart = $today->copy()->startOfMonth()->addMonths($i);
            $monthEnd = $monthStart->copy()->endOfMonth();
            $group = $scored->filter(function ($r) use ($monthStart, $monthEnd) {
                $d = Carbon::parse($r->due_date);

                return $d->betweenIncluded($monthStart, $monthEnd);
            });
            $cashflow[] = [
                'month' => $monthStart->format('Y-m'),
                'label' => $monthStart->format('M Y'),
                'count' => $group->count(),
                'amount' => round($group->sum('amount'), 2),
                'expected' => round($group->sum('expected'), 2),
                'avg_probability' => $group->count() ? round($group->avg('probability'), 1) : 0,
            ];
        }

        // Historical collection (paid in last 12 months) for trend context
        $paidLast12 = DB::table('pt_annual_fee_deadlines')
            ->where('status', 'paid')
            ->whereNotNull('paid_date')
            ->where('paid_date', '>=', $today->copy()->subMonths(12)->toDateString())
            ->when(! empty($filters['country_id']), fn ($q) => $q->where('country_id', (int) $filters['country_id']))
            ->selectRaw('DATE_FORMAT(paid_date, "%Y-%m") as ym, COUNT(*) as cnt, SUM(total_amount_due) as amt')
            ->groupBy('ym')
            ->orderBy('ym')
            ->get()
            ->keyBy('ym');

        $collectionTrend = [];
        for ($i = 11; $i >= 0; $i--) {
            $m = $today->copy()->startOfMonth()->subMonths($i);
            $key = $m->format('Y-m');
            $row = $paidLast12->get($key);
            $collectionTrend[] = [
                'month' => $key,
                'label' => $m->format('M Y'),
                'count' => (int) ($row->cnt ?? 0),
                'amount' => round((float) ($row->amt ?? 0), 2),
            ];
        }

        $onTimePaid = DB::table('pt_annual_fee_deadlines')
            ->where('status', 'paid')
            ->whereNotNull('paid_date')
            ->whereNotNull('due_date')
            ->when(! empty($filters['country_id']), fn ($q) => $q->where('country_id', (int) $filters['country_id']))
            ->selectRaw('
                COUNT(*) as total_paid,
                SUM(CASE WHEN paid_date <= due_date THEN 1 ELSE 0 END) as on_time,
                SUM(CASE WHEN paid_date > due_date THEN 1 ELSE 0 END) as late,
                AVG(DATEDIFF(paid_date, due_date)) as avg_days_vs_due
            ')
            ->first();

        $totalPaidHist = (int) ($onTimePaid->total_paid ?? 0);
        $paymentDiscipline = [
            'total_paid' => $totalPaidHist,
            'on_time' => (int) ($onTimePaid->on_time ?? 0),
            'late' => (int) ($onTimePaid->late ?? 0),
            'on_time_rate' => $totalPaidHist > 0
                ? round(((int) $onTimePaid->on_time / $totalPaidHist) * 100, 1)
                : null,
            'avg_days_vs_due' => $onTimePaid->avg_days_vs_due !== null
                ? round((float) $onTimePaid->avg_days_vs_due, 1)
                : null,
        ];

        $statusMix = [
            'pending' => [
                'count' => $scored->where('status', 'pending')->count(),
                'amount' => round($scored->where('status', 'pending')->sum('amount'), 2),
            ],
            'overdue' => [
                'count' => $scored->where('status', 'overdue')->count(),
                'amount' => round($scored->where('status', 'overdue')->sum('amount'), 2),
            ],
            'partially_paid' => [
                'count' => $scored->where('status', 'partially_paid')->count(),
                'amount' => round($scored->where('status', 'partially_paid')->sum('amount'), 2),
            ],
        ];

        $highRiskList = $scored
            ->sortBy([
                ['probability', 'asc'],
                ['days_until', 'asc'],
            ])
            ->take(15)
            ->map(fn ($r) => [
                'id' => $r->id,
                'aipt_ref' => $r->aipt_ref,
                'client_names' => $r->client_names,
                'country_name' => $r->country_name,
                'fee_year' => $r->fee_year,
                'due_date' => Carbon::parse($r->due_date)->toDateString(),
                'days_until' => $r->days_until,
                'amount' => $r->amount,
                'currency' => $r->currency ?: 'USD',
                'probability' => $r->probability,
                'risk_band' => $r->risk_band,
                'status' => $r->status,
                'confirmation' => $r->conf,
            ])
            ->values()
            ->all();

        $soonest = $scored->where('days_until', '>=', 0)->sortBy('days_until')->take(8)->map(fn ($r) => [
            'id' => $r->id,
            'aipt_ref' => $r->aipt_ref,
            'due_date' => Carbon::parse($r->due_date)->toDateString(),
            'days_until' => $r->days_until,
            'amount' => $r->amount,
            'currency' => $r->currency ?: 'USD',
            'probability' => $r->probability,
            'country_name' => $r->country_name,
        ])->values()->all();

        $insights = $this->buildProbabilityInsights([
            'avg_probability' => $avgProb,
            'weighted_probability' => $weightedProb,
            'open_count' => $openCount,
            'open_amount' => $openAmount,
            'expected' => $expected,
            'at_risk' => $atRiskAmt,
            'risk' => $riskBuckets,
            'aging' => $aging,
            'confirmation' => $confirmation,
            'by_country' => $byCountry,
            'payment_discipline' => $paymentDiscipline,
            'status_mix' => $statusMix,
        ]);

        $confirmedCount = (int) (collect($confirmation)->firstWhere('status', 'confirmed')['count'] ?? 0);
        $declinedCount = (int) (collect($confirmation)->firstWhere('status', 'declined')['count'] ?? 0);

        $factorImpact = [
            [
                'name' => 'Overdue / time pressure',
                'detail' => ($aging[0]['count'] ?? 0) . ' overdue · ' . ($aging[1]['count'] ?? 0) . ' due ≤7 days',
                'severity' => ($aging[0]['count'] ?? 0) + ($aging[1]['count'] ?? 0) > 0 ? 'negative' : 'positive',
            ],
            [
                'name' => 'Client confirmation',
                'detail' => $confirmedCount . ' confirmed · ' . $declinedCount . ' declined',
                'severity' => $declinedCount > 0
                    ? 'negative'
                    : ($confirmedCount > 0 ? 'positive' : 'neutral'),
            ],
            [
                'name' => 'Historical on-time rate',
                'detail' => $paymentDiscipline['on_time_rate'] !== null
                    ? $paymentDiscipline['on_time_rate'] . '% on-time (' . $paymentDiscipline['total_paid'] . ' paid)'
                    : 'Insufficient paid history',
                'severity' => $paymentDiscipline['on_time_rate'] === null
                    ? 'neutral'
                    : ($paymentDiscipline['on_time_rate'] >= 70 ? 'positive' : ($paymentDiscipline['on_time_rate'] >= 45 ? 'neutral' : 'negative')),
            ],
            [
                'name' => 'Concentration risk',
                'detail' => ! empty($byCountry)
                    ? ($byCountry[0]['name'] ?? '—') . ' holds '
                        . ($openAmount > 0 ? round(($byCountry[0]['amount'] / $openAmount) * 100, 0) : 0)
                        . '% of open amount'
                    : 'No open fees',
                'severity' => (! empty($byCountry) && $openAmount > 0 && ($byCountry[0]['amount'] / $openAmount) > 0.45)
                    ? 'negative'
                    : 'neutral',
            ],
        ];

        return [
            'meta' => [
                'generated_at' => now()->toDateTimeString(),
                'period_days' => $periodDays,
                'horizon_end' => $horizonEnd->toDateString(),
                'filters' => [
                    'country_id' => $filters['country_id'] ?? null,
                    'risk_level' => $filters['risk_level'] ?? null,
                    'client_confirmation_status' => $filters['client_confirmation_status'] ?? null,
                    'status' => $filters['status'] ?? null,
                ],
            ],
            'kpis' => [
                'open_count' => $openCount,
                'open_amount' => $openAmount,
                'expected_collection' => $expected,
                'at_risk_amount' => $atRiskAmt,
                'avg_probability' => $avgProb,
                'weighted_probability' => $weightedProb,
                'overdue_count' => $statusMix['overdue']['count'],
                'overdue_amount' => $statusMix['overdue']['amount'],
                'due_7_count' => $aging[1]['count'] ?? 0,
                'due_30_count' => ($aging[1]['count'] ?? 0) + ($aging[2]['count'] ?? 0),
                'collection_gap_pct' => $openAmount > 0
                    ? round(($atRiskAmt / $openAmount) * 100, 1)
                    : 0,
            ],
            'risk' => $riskBuckets,
            'aging' => $aging,
            'confirmation' => $confirmation,
            'status_mix' => $statusMix,
            'by_country' => $byCountry,
            'by_currency' => $byCurrency,
            'by_fee_year' => $byFeeYear,
            'by_amount_band' => $byAmountBand,
            'top_reliable_clients' => $topReliableClients,
            'top_risk_clients' => $topRiskClients,
            'cashflow' => $cashflow,
            'collection_trend' => $collectionTrend,
            'payment_discipline' => $paymentDiscipline,
            'high_risk_list' => $highRiskList,
            'upcoming_list' => $soonest,
            'factor_impact' => $factorImpact,
            'insights' => $insights,
            'charts' => [
                'risk_labels' => ['High risk', 'Medium risk', 'Low risk'],
                'risk_counts' => [
                    $riskBuckets['high']['count'],
                    $riskBuckets['medium']['count'],
                    $riskBuckets['low']['count'],
                ],
                'risk_amounts' => [
                    $riskBuckets['high']['amount'],
                    $riskBuckets['medium']['amount'],
                    $riskBuckets['low']['amount'],
                ],
                'aging_labels' => array_column($aging, 'label'),
                'aging_counts' => array_column($aging, 'count'),
                'aging_amounts' => array_column($aging, 'amount'),
                'country_labels' => array_column($byCountry, 'code'),
                'country_amounts' => array_column($byCountry, 'amount'),
                'country_probs' => array_column($byCountry, 'avg_probability'),
                'cashflow_labels' => array_column($cashflow, 'label'),
                'cashflow_due' => array_column($cashflow, 'amount'),
                'cashflow_expected' => array_column($cashflow, 'expected'),
                'trend_labels' => array_column($collectionTrend, 'label'),
                'trend_amounts' => array_column($collectionTrend, 'amount'),
                'trend_counts' => array_column($collectionTrend, 'count'),
                'conf_labels' => array_column($confirmation, 'label'),
                'conf_counts' => array_column($confirmation, 'count'),
                'fee_year_labels' => array_map(fn ($r) => 'Y' . $r['fee_year'], $byFeeYear),
                'fee_year_amounts' => array_column($byFeeYear, 'amount'),
                'fee_year_probs' => array_column($byFeeYear, 'avg_probability'),
            ],
        ];
    }

    /**
     * Rule-based executive insights (no external AI dependency).
     *
     * @param  array<string, mixed>  $ctx
     * @return list<array{tone: string, title: string, body: string}>
     */
    protected function buildProbabilityInsights(array $ctx): array
    {
        $insights = [];
        $avg = (float) ($ctx['avg_probability'] ?? 0);
        $weighted = (float) ($ctx['weighted_probability'] ?? 0);
        $open = (int) ($ctx['open_count'] ?? 0);
        $openAmt = (float) ($ctx['open_amount'] ?? 0);
        $atRisk = (float) ($ctx['at_risk'] ?? 0);
        $overdue = (int) ($ctx['status_mix']['overdue']['count'] ?? 0);
        $overdueAmt = (float) ($ctx['status_mix']['overdue']['amount'] ?? 0);

        if ($open === 0) {
            $insights[] = [
                'tone' => 'success',
                'title' => 'No open renewals in this window',
                'body' => 'There are no pending/overdue annual fees matching the current filters. Widen the period or clear filters to see a broader portfolio view.',
            ];

            return $insights;
        }

        $insights[] = [
            'tone' => $weighted >= 70 ? 'success' : ($weighted >= 50 ? 'warning' : 'danger'),
            'title' => 'Portfolio collection outlook',
            'body' => sprintf(
                'Across %d open fees (%.0f total), amount-weighted payment probability is %.1f%% — expected collection ≈ %.0f, with ≈ %.0f still at risk.',
                $open,
                $openAmt,
                $weighted,
                (float) ($ctx['expected'] ?? 0),
                $atRisk
            ),
        ];

        if ($overdue > 0) {
            $insights[] = [
                'tone' => 'danger',
                'title' => 'Overdue requires immediate action',
                'body' => sprintf(
                    '%d fee(s) are overdue totaling %.0f. Prioritize confirmation chase, associate instructions, and payment follow-up before further late penalties accrue.',
                    $overdue,
                    $overdueAmt
                ),
            ];
        }

        $declined = 0;
        $confirmed = 0;
        $pendingConf = 0;
        foreach ($ctx['confirmation'] ?? [] as $row) {
            if (($row['status'] ?? '') === 'declined') {
                $declined = (int) $row['count'];
            }
            if (($row['status'] ?? '') === 'confirmed') {
                $confirmed = (int) $row['count'];
            }
            if (($row['status'] ?? '') === 'pending') {
                $pendingConf = (int) $row['count'];
            }
        }
        if ($declined > 0) {
            $insights[] = [
                'tone' => 'danger',
                'title' => 'Client declines in the funnel',
                'body' => "{$declined} fee(s) marked declined — re-engage the client, document instructions, or escalate before the grace/penalty window closes.",
            ];
        } elseif ($pendingConf > max(3, (int) floor($open * 0.4))) {
            $insights[] = [
                'tone' => 'warning',
                'title' => 'Confirmation backlog',
                'body' => "{$pendingConf} fees still lack client confirmation. Sending reminders typically lifts collection probability for near-term dues.",
            ];
        } elseif ($confirmed > 0) {
            $insights[] = [
                'tone' => 'success',
                'title' => 'Confirmations supporting collection',
                'body' => "{$confirmed} fee(s) are client-confirmed — keep payment logistics (invoice / associate) moving so confirmed intent converts to cash.",
            ];
        }

        $countries = $ctx['by_country'] ?? [];
        if (! empty($countries) && $openAmt > 0) {
            $top = $countries[0];
            $share = round(($top['amount'] / $openAmt) * 100, 0);
            if ($share >= 40) {
                $insights[] = [
                    'tone' => 'warning',
                    'title' => 'Country concentration',
                    'body' => sprintf(
                        '%s represents %d%% of open amount (avg probability %.1f%%, %d high-risk). Diversify follow-up capacity or deepen coverage for this jurisdiction.',
                        $top['name'],
                        $share,
                        $top['avg_probability'],
                        $top['high_risk']
                    ),
                ];
            }
        }

        $disc = $ctx['payment_discipline'] ?? [];
        if (($disc['on_time_rate'] ?? null) !== null) {
            $insights[] = [
                'tone' => $disc['on_time_rate'] >= 70 ? 'success' : 'info',
                'title' => 'Historical payment discipline',
                'body' => sprintf(
                    'Of %d paid fees on record, %.1f%% were on/before due date (avg days vs due: %s). Use this as a baseline when judging current open risk.',
                    $disc['total_paid'],
                    $disc['on_time_rate'],
                    $disc['avg_days_vs_due'] === null ? 'n/a' : $disc['avg_days_vs_due']
                ),
            ];
        }

        if (abs($avg - $weighted) >= 8) {
            $insights[] = [
                'tone' => 'info',
                'title' => 'Large fees skew the outlook',
                'body' => sprintf(
                    'Simple average probability is %.1f%% while amount-weighted is %.1f%% — higher-value renewals are %s than the typical fee. Focus analysts on the weighted view for cash planning.',
                    $avg,
                    $weighted,
                    $weighted < $avg ? 'riskier' : 'safer'
                ),
            ];
        }

        return $insights;
    }

    /**
     * Calculate total amount paid from payments table
     * This method calculates from the payments table to avoid dependency on amount_paid column
     */
    protected function calculateTotalAmountPaid($baseQuery): float
    {
        // Get deadline IDs from the base query (respects all filters)
        $deadlineIds = (clone $baseQuery)->pluck('afd.id');
        
        if ($deadlineIds->isEmpty()) {
            return 0;
        }
        
        // Calculate total from payments table
        return DB::table('pt_annual_fee_payments')
            ->whereIn('deadline_id', $deadlineIds)
            ->sum('amount_usd') ?? 0;
    }

    /**
     * Calculate total late fees and surcharges
     * This method handles cases where surcharge column might not exist
     */
    protected function calculateTotalLateFees($baseQuery): float
    {
        // Check if surcharge column exists in the table
        $hasSurchargeColumn = DB::getSchemaBuilder()->hasColumn('pt_annual_fee_deadlines', 'surcharge');
        
        if ($hasSurchargeColumn) {
            // Use both late_fees and surcharge if column exists
            return (clone $baseQuery)->sum(DB::raw('COALESCE(afd.late_fees, 0) + COALESCE(afd.surcharge, 0)')) ?? 0;
        } else {
            // If surcharge column doesn't exist, just use late_fees
            return (clone $baseQuery)->sum(DB::raw('COALESCE(afd.late_fees, 0)')) ?? 0;
        }
    }

    /* =========================================================================
        AnnualFeeManagementController — queries and try/catch blocks moved as-is.
        Actions return ['success' => bool, ...]: 'reason' for an expected outcome
        (not_found, duplicate, paid, ...), 'error' for a caught exception message.
    ========================================================================== */

    public function getCountries(array $columns = ['*']): Collection
    {
        return DB::table('pt_countries')->orderBy('name')->get($columns);
    }

    public function getClients(): Collection
    {
        return DB::table('pt_clients')->orderBy('client_name')->get();
    }

    public function getFeeYears(): Collection
    {
        return DB::table('pt_annual_fee_deadlines')
            ->select('fee_year')
            ->distinct()
            ->orderBy('fee_year')
            ->pluck('fee_year');
    }

    public function getDueYears(): Collection
    {
        return DB::table('pt_annual_fee_deadlines')
            ->selectRaw('YEAR(due_date) as y')
            ->whereNotNull('due_date')
            ->distinct()
            ->orderBy('y')
            ->pluck('y');
    }

    public function getRecentActivity(): Collection
    {
        // Get recent activity from history table
        $recentActivity = collect();
        if (Schema::hasTable('pt_annual_fee_history')) {
            $recentActivity = DB::table('pt_annual_fee_history as h')
                ->leftJoin('pt_annual_fee_deadlines as d', 'h.deadline_id', '=', 'd.id')
                ->leftJoin('users as u', 'h.performed_by', '=', 'u.id')
                ->select([
                    'h.*',
                    'd.fee_year',
                    'u.name as user_name',
                    DB::raw("CASE
                        WHEN h.action LIKE '%payment%' THEN 'payment'
                        WHEN h.action LIKE '%reminder%' OR h.action LIKE '%notification%' THEN 'reminder'
                        WHEN h.action LIKE '%overdue%' THEN 'overdue'
                        ELSE 'created'
                    END as type")
                ])
                ->orderBy('h.created_at', 'desc')
                ->limit(10)
                ->get();
        }

        return $recentActivity;
    }

    public function getPayments(int $deadlineId): Collection
    {
        return DB::table('pt_annual_fee_payments')
            ->where('deadline_id', $deadlineId)
            ->orderBy('payment_date', 'desc')
            ->get();
    }

    /**
     * Country details with filing_no for active patents (create form).
     */
    public function getActiveCountryDetails(): Collection
    {
        return DB::table('pt_country_details_tkts as cdt')
            ->join('pt_patent_tkts as pt', function($join) {
                $join->on('pt.id', '=', 'cdt.table_id')
                     ->where('cdt.table_type', '=', 'pt_patent_tkts');
            })
            ->where('pt.application_status', 'Active')
            ->whereNotNull('cdt.filing_no')
            ->select(
                'cdt.id as country_detail_id',
                'cdt.filing_no',
                'cdt.country_id',
                'pt.id as patent_id',
                'pt.aipt_ref',
                'pt.application_title'
            )
            ->orderBy('cdt.filing_no')
            ->get();
    }

    /**
     * All deadlines matching the export filters (no pagination).
     */
    public function getExportRows(array $filters): Collection
    {
        $query = DB::table('pt_annual_fee_deadlines as afd')
            ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
            ->join('pt_countries as c', 'afd.country_id', '=', 'c.id')
            ->select([
                'afd.*',
                'pt.aipt_ref',
                'pt.client_ref',
                'pt.application_title',
                'c.name as country_name',
            ]);

        // Apply filters
        if (!empty($filters['status'])) {
            $query->where('afd.status', $filters['status']);
        }
        if (!empty($filters['country_id'])) {
            $query->where('afd.country_id', $filters['country_id']);
        }
        if (!empty($filters['due_date_from'])) {
            $query->where('afd.due_date', '>=', $filters['due_date_from']);
        }
        if (!empty($filters['due_date_to'])) {
            $query->where('afd.due_date', '<=', $filters['due_date_to']);
        }

        return $query->orderBy('afd.due_date')->get();
    }

    /**
     * @param array $data the request fields AnnualFeeManagementController::store reads
     * @return array{success: bool, id?: int, reason?: string, error?: string}
     */
    public function store(array $data): array
    {
        try {
            // Check for duplicate (scoped to country designation when provided)
            $countryDetailId = filled($data['country_detail_id'] ?? null)
                ? (int) $data['country_detail_id']
                : null;
            $exists = $this->deadlineExists(
                (int) $data['patent_id'],
                (int) $data['country_id'],
                (int) $data['fee_year'],
                $countryDetailId
            );

            if ($exists) {
                return ['success' => false, 'reason' => 'duplicate'];
            }

            $officialFee = floatval($data['official_fee'] ?? 0);
            $agentFee = floatval($data['agent_fee'] ?? 0);
            $serviceFee = floatval($data['service_fee'] ?? 0);
            $lateFees = floatval($data['late_fees'] ?? 0);
            $totalAmount = $data['total_amount_due'] ?? ($officialFee + $agentFee + $serviceFee + $lateFees);

            // Get filing_no and filing_date from country_detail if country_detail_id is provided
            $filingNo = null;
            $filingDate = null;
            if ($countryDetailId) {
                $countryDetail = DB::table('pt_country_details_tkts')
                    ->where('id', $countryDetailId)
                    ->first();
                if ($countryDetail) {
                    $filingNo = $countryDetail->filing_no;
                    $filingDate = $countryDetail->filing_date;
                }
            }

            $auto = $this->autoCalculation(
                (int) $data['patent_id'],
                (int) $data['country_id'],
                (int) $data['fee_year'],
                $countryDetailId
            );
            $submittedDue = Carbon::parse($data['due_date']);

            $deadlineId = $this->createDeadline([
                'patent_id' => $data['patent_id'],
                'country_id' => $data['country_id'],
                'country_detail_id' => $countryDetailId,
                'fee_year' => $data['fee_year'],
                'due_date' => $data['due_date'],
                'grace_period_end' => ($data['grace_period_end'] ?? null) ?: $this->graceForSubmittedDue($auto, $submittedDue),
                'calculation_details' => $this->calculationDetailsFor($auto, $submittedDue),
                'official_fee' => $officialFee,
                'agent_fee' => $agentFee,
                'service_fee' => $serviceFee,
                'late_fees' => $lateFees,
                'total_amount_due' => $totalAmount,
                'currency' => strtoupper($data['currency']),
                'notes' => $data['notes'] ?? null,
                'filing_no' => $filingNo ?? ($data['filing_no'] ?? null),
                'filing_date' => $filingDate ?? ($data['filing_date'] ?? null),
                'status' => $data['status'] ?? 'pending',
            ]);

            return ['success' => true, 'id' => $deadlineId];

        } catch (\Exception $e) {
            Log::error('Error creating annual fee deadline: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Creates several annual fees starting from a year (one transaction; failed years are collected, not thrown).
     *
     * @param array $data the request fields AnnualFeeManagementController::bulkStore reads
     * @return array{success: bool, created?: array, skipped?: array, errors?: array, error?: string}
     */
    public function bulkStore(array $data): array
    {
        try {
            $patentId = $data['patent_id'];
            $countryId = $data['country_id'];
            $startYear = intval($data['start_year']);
            $count = intval($data['count']);
            $baseDueDate = filled($data['due_date_base'] ?? null)
                ? Carbon::parse($data['due_date_base'])
                : null;
            $currency = strtoupper($data['currency']);

            $officialFee = floatval($data['official_fee'] ?? 0);
            $agentFee = floatval($data['agent_fee'] ?? 0);
            $serviceFee = floatval($data['service_fee'] ?? 0);

            // Build per-year fee entries (custom distribution or uniform fallback)
            $feeEntries = [];
            if (filled($data['fees'] ?? null) && is_array($data['fees'])) {
                foreach ($data['fees'] as $entry) {
                    $feeEntries[] = [
                        'fee_year' => intval($entry['fee_year']),
                        'official_fee' => floatval($entry['official_fee'] ?? 0),
                        'service_fee' => floatval($entry['service_fee'] ?? 0),
                        'due_date' => $entry['due_date'] ?? null,
                        'late_fees' => floatval($entry['late_fees'] ?? 0),
                    ];
                }
            } else {
                for ($i = 0; $i < $count; $i++) {
                    $feeEntries[] = [
                        'fee_year' => $startYear + $i,
                        'official_fee' => $officialFee,
                        'service_fee' => $serviceFee,
                    ];
                }
            }

            // Get filing_no and filing_date from country_detail if country_detail_id is provided
            $filingNo = null;
            $filingDate = null;
            $countryDetailId = filled($data['country_detail_id'] ?? null)
                ? (int) $data['country_detail_id']
                : null;
            if ($countryDetailId) {
                $countryDetail = DB::table('pt_country_details_tkts')
                    ->where('id', $countryDetailId)
                    ->first();
                if ($countryDetail) {
                    $filingNo = $countryDetail->filing_no;
                    $filingDate = $countryDetail->filing_date;
                }
            }

            $created = [];
            $skipped = [];
            $errors = [];

            DB::beginTransaction();

            for ($i = 0; $i < count($feeEntries); $i++) {
                $entry = $feeEntries[$i];
                $feeYear = $entry['fee_year'];
                $yearOfficialFee = $entry['official_fee'];
                $yearServiceFee = $entry['service_fee'];
                $yearLateFees = $entry['late_fees'] ?? 0;
                $totalAmount = $yearOfficialFee + $agentFee + $yearServiceFee + $yearLateFees;

                // Check if already exists (per country designation — sub-apps independent)
                $exists = $this->deadlineExists(
                    (int) $patentId,
                    (int) $countryId,
                    (int) $feeYear,
                    $countryDetailId
                );

                if ($exists) {
                    $skipped[] = $feeYear;
                    continue;
                }

                // Prefer per-year due date from Official Fee Rules engine; then auto-calc; then optional base
                $dueDate = null;
                $auto = $this->autoCalculation((int) $patentId, (int) $countryId, (int) $feeYear, $countryDetailId);
                $submittedDue = ! empty($entry['due_date']) ? Carbon::parse($entry['due_date']) : null;
                $gracePeriodEnd = $this->graceForSubmittedDue($auto, $submittedDue);
                $calculationDetails = $this->calculationDetailsFor($auto, $submittedDue);
                if ($submittedDue) {
                    $dueDate = $submittedDue;
                } elseif ($auto && ! empty($auto['due_date_reliable'])) {
                    $dueDate = Carbon::parse($auto['due_date']);
                    if ($yearOfficialFee <= 0 && ! empty($auto['official_fee'])) {
                        $yearOfficialFee = (float) $auto['official_fee'];
                    }
                    if ($yearLateFees <= 0 && ! empty($auto['late_fees'])) {
                        $yearLateFees = (float) $auto['late_fees'];
                    }
                    $totalAmount = $yearOfficialFee + $agentFee + $yearServiceFee + $yearLateFees;
                    if (! empty($auto['currency'])) {
                        $currency = strtoupper($auto['currency']);
                    }
                }

                if (! $dueDate && $baseDueDate) {
                    $dueDate = $baseDueDate->copy()->addYearsNoOverflow((int) ($feeYear - $startYear));
                    $calculationDetails = $this->calculationDetailsFor($auto, $dueDate);
                }

                if (! $dueDate) {
                    $errors[] = "Year {$feeYear}: could not compute due date. Set filing/PCT/grant dates and Official Fee Rules.";
                    continue;
                }

                try {
                    $deadlineId = $this->createDeadline([
                        'patent_id' => $patentId,
                        'country_id' => $countryId,
                        'country_detail_id' => $countryDetailId,
                        'fee_year' => $feeYear,
                        'due_date' => $dueDate->format('Y-m-d'),
                        'grace_period_end' => $gracePeriodEnd
                            ?? (($data['grace_period_end'] ?? null)
                                ? Carbon::parse($data['grace_period_end'])->addYearsNoOverflow((int) ($feeYear - $startYear))->format('Y-m-d')
                                : null),
                        'official_fee' => $yearOfficialFee,
                        'agent_fee' => $agentFee,
                        'service_fee' => $yearServiceFee,
                        'late_fees' => $yearLateFees,
                        'total_amount_due' => $totalAmount,
                        'currency' => $currency,
                        'notes' => $data['notes'] ?? null,
                        'filing_no' => $filingNo ?? ($data['filing_no'] ?? null),
                        'filing_date' => $filingDate ?? ($data['filing_date'] ?? null),
                        'status' => $data['status'] ?? 'pending',
                        'calculation_details' => $calculationDetails,
                    ]);

                    $created[] = [
                        'id' => $deadlineId,
                        'year' => $feeYear,
                        'due_date' => $dueDate->format('Y-m-d'),
                        'amount' => $totalAmount,
                    ];
                } catch (\Exception $e) {
                    $errors[] = "Year $feeYear: " . $e->getMessage();
                    Log::error("Error creating annual fee for year $feeYear: " . $e->getMessage());
                }
            }

            DB::commit();

            return ['success' => true, 'created' => $created, 'skipped' => $skipped, 'errors' => $errors];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in bulk creating annual fee deadlines: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, updated?: bool, error?: string}
     */
    public function tryUpdateDeadline(int $deadlineId, array $data): array
    {
        try {
            return ['success' => true, 'updated' => $this->updateDeadline($deadlineId, $data)];
        } catch (\Exception $e) {
            Log::error('Error updating annual fee deadline: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, reason?: string, error?: string}
     */
    public function destroy(int $id): array
    {
        try {
            $deadline = DB::table('pt_annual_fee_deadlines')->where('id', $id)->first();

            if (!$deadline) {
                return ['success' => false, 'reason' => 'not_found'];
            }

            // Don't allow deletion of settled deadlines
            if (in_array($deadline->status, [
                self::STATUS_PAID,
                self::STATUS_PAID_BY_THIRD_PARTY,
            ], true)) {
                return ['success' => false, 'reason' => 'paid'];
            }

            DB::table('pt_annual_fee_deadlines')->where('id', $id)->delete();

            return ['success' => true];

        } catch (\Exception $e) {
            Log::error('Error deleting annual fee deadline: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, deadline?: object, reason?: string, error?: string}
     */
    public function trySendConfirmationRequest(int $id): array
    {
        try {
            // Get deadline details to check for client email
            $deadline = $this->getDeadlineDetails($id);

            if (!$deadline) {
                return ['success' => false, 'reason' => 'not_found'];
            }

            // Check if client email exists
            if (empty($deadline->client_emails)) {
                return ['success' => false, 'reason' => 'no_email', 'deadline' => $deadline];
            }

            $result = $this->sendClientConfirmationRequest($id);

            if ($result) {
                return ['success' => true, 'deadline' => $deadline];
            }

            return ['success' => false, 'reason' => 'failed'];

        } catch (\Exception $e) {
            Log::error('Error sending confirmation request: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, processed?: bool, error?: string}
     */
    public function getClientConfirmationStatus(int $deadlineId): ?string
    {
        return DB::table('pt_annual_fee_deadlines')->where('id', $deadlineId)->value('client_confirmation_status');
    }

    /**
     * @return array{success: bool, processed?: bool, error?: string}
     */
    public function tryProcessClientConfirmation(
        $deadlineId,
        $status,
        $confirmedBy,
        $instructions,
        $declineReason,
        ?string $changeReason = null,
        ?string $reference = null,
        ?string $referenceDate = null
    ): array {
        try {
            $result = $this->processClientConfirmation(
                $deadlineId,
                $status,
                $confirmedBy,
                $instructions,
                $declineReason,
                $changeReason,
                $reference,
                $referenceDate
            );

            return ['success' => true, 'processed' => $result];

        } catch (\Exception $e) {
            Log::error('Error processing confirmation: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, payment_id?: int, error?: string}
     */
    public function tryRecordPayment(int $deadlineId, array $paymentData): array
    {
        try {
            return ['success' => true, 'payment_id' => $this->recordPayment($deadlineId, $paymentData)];
        } catch (\Exception $e) {
            Log::error('Error recording payment: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, transaction_id?: int, patent_id?: int, error?: string}
     */
    public function tryCreateTransaction(int $deadlineId, array $transactionData): array
    {
        try {
            $transactionId = $this->createTransaction($deadlineId, $transactionData);

            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'patent_id' => $this->getDeadlineDetails($deadlineId)->patent_id ?? 0,
            ];

        } catch (\Exception $e) {
            Log::error('Error creating transaction: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Closes an open deadline or reopens a closed one, and logs it in the history.
     *
     * @return array{success: bool, is_closed?: bool, reason?: string, error?: string}
     */
    public function toggleClosed(int $id, $reason, $userId): array
    {
        try {
            $deadline = DB::table('pt_annual_fee_deadlines')->where('id', $id)->first();

            if (!$deadline) {
                return ['success' => false, 'reason' => 'not_found'];
            }

            $isClosed = !$deadline->is_closed;

            DB::table('pt_annual_fee_deadlines')
                ->where('id', $id)
                ->update([
                    'is_closed' => $isClosed,
                    'closed_at' => $isClosed ? now() : null,
                    'closed_by' => $isClosed ? $userId : null,
                    'closed_reason' => $isClosed ? $reason : null,
                    'updated_at' => now(),
                ]);

            // Log history
            $this->logDeadlineHistory($id, $isClosed ? 'closed' : 'reopened', 'is_closed', !$isClosed, $isClosed, $reason);

            return ['success' => true, 'is_closed' => $isClosed];

        } catch (\Exception $e) {
            Log::error('Error toggling closed status: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, results?: array, error?: string}
     */
    public function tryGenerateDeadlinesForAllPatents($startYear, $endYear): array
    {
        try {
            return ['success' => true, 'results' => $this->generateDeadlinesForAllPatents($startYear, $endYear)];
        } catch (\Exception $e) {
            Log::error('Error generating deadlines: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, results?: array, error?: string}
     */
    public function tryUpdateOverdueStatuses(): array
    {
        try {
            return ['success' => true, 'results' => $this->updateOverdueStatuses()];
        } catch (\Exception $e) {
            Log::error('Error updating overdue statuses: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Runs one bulk action per deadline; a failing deadline is collected in 'errors' and the rest continue.
     *
     * @return array{processed: int, errors: array}
     */
    public function bulkAction(string $action, array $deadlineIds): array
    {
        $processed = 0;
        $errors = [];

        foreach ($deadlineIds as $deadlineId) {
            try {
                switch ($action) {
                    case 'send_confirmation':
                        $this->sendClientConfirmationRequest($deadlineId);
                        break;
                    case 'mark_overdue':
                        $this->updateDeadline($deadlineId, ['status' => 'overdue']);
                        break;
                    case 'cancel':
                        $this->updateDeadline($deadlineId, ['status' => 'cancelled']);
                        break;
                }
                $processed++;
            } catch (\Exception $e) {
                $errors[] = "ID {$deadlineId}: " . $e->getMessage();
            }
        }

        return ['processed' => $processed, 'errors' => $errors];
    }

    /**
     * Server-side calculation for a fee year; null when it cannot be computed at all.
     */
    protected function autoCalculation(int $patentId, int $countryId, int $feeYear, ?int $countryDetailId): ?array
    {
        try {
            return $this->calculateFees($patentId, $countryId, $feeYear, null, $countryDetailId);
        } catch (\Throwable $e) {
            Log::warning('Annual fee auto-calculation failed', [
                'patent_id' => $patentId,
                'country_id' => $countryId,
                'fee_year' => $feeYear,
                'country_detail_id' => $countryDetailId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * The rule's grace end only belongs to the calculated due date; a manually changed date gets none.
     */
    protected function graceForSubmittedDue(?array $auto, ?Carbon $submittedDue): ?string
    {
        if (! $auto || empty($auto['due_date_reliable']) || empty($auto['grace_period_end'])) {
            return null;
        }
        if ($submittedDue && $submittedDue->toDateString() !== $auto['due_date']) {
            return null;
        }

        return $auto['grace_period_end'];
    }

    /**
     * Audit JSON: which rule/case produced the date, and whether the saved date was overridden by hand.
     */
    protected function calculationDetailsFor(?array $auto, ?Carbon $submittedDue): ?string
    {
        if (! $auto) {
            return $submittedDue
                ? json_encode(['due_date_source' => 'manual', 'saved_due_date' => $submittedDue->toDateString()])
                : null;
        }

        $details = json_decode($auto['calculation_details'] ?? '[]', true) ?: [];
        $calculated = ! empty($auto['due_date_reliable']) ? $auto['due_date'] : null;
        $saved = $submittedDue ? $submittedDue->toDateString() : $calculated;

        $details['calculated_due_date'] = $calculated;
        $details['saved_due_date'] = $saved;
        $details['manual_override'] = $saved !== null && $saved !== $calculated;

        return json_encode($details);
    }

    /**
     * @return array{success: bool, data?: array, error?: string}
     */
    public function tryCalculateFees($patentId, $countryId, $feeYear, $entityType, $countryDetailId): array
    {
        try {
            return ['success' => true, 'data' => $this->calculateFees($patentId, $countryId, $feeYear, $entityType, $countryDetailId)];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, data?: array, error?: string}
     */
    public function tryGetDashboardStatistics(array $filters): array
    {
        try {
            return ['success' => true, 'data' => $this->getDashboardStatistics($filters)];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, data?: array, error?: string}
     */
    public function tryCalculatePaymentProbability(int $deadlineId): array
    {
        try {
            return ['success' => true, 'data' => $this->calculatePaymentProbability($deadlineId)];
        } catch (\Exception $e) {
            Log::error('Error calculating payment probability: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, data?: array, error?: string}
     */
    public function tryGetPortfolioProbability(array $filters): array
    {
        try {
            return ['success' => true, 'data' => $this->getPortfolioProbability($filters)];
        } catch (\Exception $e) {
            Log::error('Error calculating portfolio probability: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}

