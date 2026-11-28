<?php

namespace Modules\Patent\Services;

use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Entities\Country;
use App\Models\User;

class ComprehensiveAnnualFeeService
{
    /**
     * Calculate annual fees for a patent based on country-specific rules
     */
    public function calculateAnnualFees(PatentTicket $patent, Country $country, int $feeYear): array
    {
        try {
            // Get applicable fee rules
            $feeRule = $this->getApplicableFeeRule($country, $patent->patent_type ?? 'patent', $feeYear);
            
            if (!$feeRule) {
                throw new \Exception("No fee rule found for country {$country->name}, patent type {$patent->patent_type}, year {$feeYear}");
            }

            $calculation = [
                'patent_id' => $patent->id,
                'country_id' => $country->id,
                'fee_rule_id' => $feeRule->id,
                'fee_year' => $feeYear,
                'base_fee_amount' => $feeRule->fee_amount,
                'currency' => $feeRule->currency,
                'additional_fees' => 0.00,
                'discount_amount' => 0.00,
                'late_fees' => 0.00,
                'total_amount_due' => $feeRule->fee_amount,
                'calculation_details' => []
            ];

            // Calculate due date based on dynamic rules
            $calculation['due_date'] = $this->calculateDueDate($patent, $feeRule, $feeYear);
            $calculation['grace_period_end'] = $this->calculateGracePeriodEnd($calculation['due_date'], $feeRule);

            // Apply additional fees
            $calculation['additional_fees'] = $this->calculateAdditionalFees($patent, $feeRule);
            $calculation['total_amount_due'] += $calculation['additional_fees'];

            // Apply discounts
            $calculation['discount_amount'] = $this->calculateDiscounts($patent, $feeRule, $calculation['total_amount_due']);
            $calculation['total_amount_due'] -= $calculation['discount_amount'];

            // Calculate late fees if applicable
            if ($this->isOverdue($calculation['due_date'], $feeRule)) {
                $calculation['late_fees'] = $this->calculateLateFees($calculation['total_amount_due'], $feeRule, $calculation['due_date']);
                $calculation['total_amount_due'] += $calculation['late_fees'];
            }

            // Convert to USD
            $calculation['exchange_rate'] = $this->getExchangeRate($feeRule->currency);
            $calculation['amount_usd'] = $calculation['total_amount_due'] * $calculation['exchange_rate'];

            // Determine status
            $calculation['status'] = $this->determineStatus($calculation['due_date'], $feeRule);

            return $calculation;

        } catch (\Exception $e) {
            Log::error("Error calculating annual fees: " . $e->getMessage(), [
                'patent_id' => $patent->id,
                'country_id' => $country->id,
                'fee_year' => $feeYear
            ]);
            throw $e;
        }
    }

    /**
     * Generate annual fee deadlines for a patent across all countries
     */
    public function generateDeadlinesForPatent(PatentTicket $patent, int $startYear = null, int $endYear = null): array
    {
        $deadlines = [];
        $startYear = $startYear ?? $this->getPatentStartYear($patent);
        $endYear = $endYear ?? $startYear + 20; // Default 20-year period

        // Get all countries for this patent
        $countries = $this->getPatentCountries($patent);

        foreach ($countries as $country) {
            for ($year = $startYear; $year <= $endYear; $year++) {
                try {
                    $calculation = $this->calculateAnnualFees($patent, $country, $year);
                    $deadline = $this->createDeadline($calculation);
                    $deadlines[] = $deadline;
                } catch (\Exception $e) {
                    Log::warning("Could not generate deadline for patent {$patent->id}, country {$country->name}, year {$year}: " . $e->getMessage());
                }
            }
        }

        return $deadlines;
    }

    /**
     * Generate deadlines for all patents (bulk operation)
     */
    public function generateAllDeadlines(int $startYear = null, int $endYear = null): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => []
        ];

        $patents = PatentTicket::with(['countries'])->get();
        
        foreach ($patents as $patent) {
            try {
                $deadlines = $this->generateDeadlinesForPatent($patent, $startYear, $endYear);
                $results['success'] += count($deadlines);
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = [
                    'patent_id' => $patent->id,
                    'error' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Process payment for an annual fee deadline
     */
    public function processPayment(int $deadlineId, array $paymentData): array
    {
        DB::beginTransaction();
        
        try {
            $deadline = DB::table('pt_annual_fee_deadlines')->find($deadlineId);
            
            if (!$deadline) {
                throw new \Exception("Deadline not found");
            }

            // Create payment record
            $paymentId = DB::table('pt_annual_fee_payments')->insertGetId([
                'deadline_id' => $deadlineId,
                'patent_id' => $deadline->patent_id,
                'amount_paid' => $paymentData['amount'],
                'currency' => $paymentData['currency'] ?? 'USD',
                'exchange_rate' => $paymentData['exchange_rate'] ?? 1.00000000,
                'amount_usd' => $paymentData['amount'] * ($paymentData['exchange_rate'] ?? 1.00000000),
                'payment_date' => $paymentData['payment_date'] ?? now()->toDateString(),
                'payment_method' => $paymentData['payment_method'] ?? 'bank_transfer',
                'payment_reference' => $paymentData['payment_reference'] ?? null,
                'transaction_id' => $paymentData['transaction_id'] ?? null,
                'bank_name' => $paymentData['bank_name'] ?? null,
                'status' => $paymentData['status'] ?? 'confirmed',
                'is_verified' => $paymentData['is_verified'] ?? true,
                'verified_date' => $paymentData['is_verified'] ? now() : null,
                'verified_by' => $paymentData['is_verified'] ? auth()->id() : null,
                'notes' => $paymentData['notes'] ?? null,
                'recorded_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Update deadline status
            $totalPaid = DB::table('pt_annual_fee_payments')
                ->where('deadline_id', $deadlineId)
                ->where('status', 'confirmed')
                ->sum('amount_usd');

            $status = $this->determinePaymentStatus($totalPaid, $deadline->total_amount_due);
            
            DB::table('pt_annual_fee_deadlines')->where('id', $deadlineId)->update([
                'amount_paid' => $totalPaid,
                'last_payment_date' => now()->toDateString(),
                'status' => $status,
                'payment_status' => $status === 'paid' ? 'paid' : 'partial',
                'updated_at' => now()
            ]);

            // Update patent record
            $this->updatePatentFeeStatus($deadline->patent_id);

            DB::commit();

            return [
                'success' => true,
                'payment_id' => $paymentId,
                'new_status' => $status,
                'total_paid' => $totalPaid
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error processing payment: " . $e->getMessage(), $paymentData);
            throw $e;
        }
    }

    /**
     * Create installment plan for a deadline
     */
    public function createInstallmentPlan(int $deadlineId, array $installmentData): array
    {
        DB::beginTransaction();
        
        try {
            $deadline = DB::table('pt_annual_fee_deadlines')->find($deadlineId);
            
            if (!$deadline) {
                throw new \Exception("Deadline not found");
            }

            $totalInstallments = $installmentData['total_installments'] ?? 3;
            $installmentAmount = $deadline->total_amount_due / $totalInstallments;
            $paymentInterval = $installmentData['payment_interval_days'] ?? 30;

            $installments = [];
            $currentDate = now();

            for ($i = 1; $i <= $totalInstallments; $i++) {
                $dueDate = $currentDate->copy()->addDays((int) ($paymentInterval * $i));
                
                $installmentId = DB::table('pt_annual_fee_installments')->insertGetId([
                    'deadline_id' => $deadlineId,
                    'patent_id' => $deadline->patent_id,
                    'installment_number' => $i,
                    'total_installments' => $totalInstallments,
                    'installment_amount' => $installmentAmount,
                    'currency' => $deadline->currency,
                    'amount_usd' => $installmentAmount * $deadline->exchange_rate,
                    'due_date' => $dueDate->toDateString(),
                    'grace_period_end' => $dueDate->copy()->addDays(30)->toDateString(),
                    'status' => 'pending',
                    'created_by' => auth()->id(),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                $installments[] = [
                    'id' => $installmentId,
                    'installment_number' => $i,
                    'amount' => $installmentAmount,
                    'due_date' => $dueDate->toDateString()
                ];
            }

            DB::commit();

            return [
                'success' => true,
                'installments' => $installments,
                'total_amount' => $deadline->total_amount_due,
                'installment_amount' => $installmentAmount
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error creating installment plan: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Process waiver request
     */
    public function processWaiverRequest(int $deadlineId, array $waiverData): array
    {
        DB::beginTransaction();
        
        try {
            $deadline = DB::table('pt_annual_fee_deadlines')->find($deadlineId);
            
            if (!$deadline) {
                throw new \Exception("Deadline not found");
            }

            $waiverId = DB::table('pt_annual_fee_waivers')->insertGetId([
                'deadline_id' => $deadlineId,
                'patent_id' => $deadline->patent_id,
                'waiver_type' => $waiverData['waiver_type'],
                'waived_amount' => $waiverData['waived_amount'],
                'currency' => $deadline->currency,
                'waived_amount_usd' => $waiverData['waived_amount'] * $deadline->exchange_rate,
                'waiver_reason' => $waiverData['waiver_reason'],
                'supporting_documents' => json_encode($waiverData['supporting_documents'] ?? []),
                'legal_justification' => $waiverData['legal_justification'] ?? null,
                'status' => 'pending',
                'requested_by' => auth()->id(),
                'effective_from' => $waiverData['effective_from'] ?? now()->toDateString(),
                'effective_until' => $waiverData['effective_until'] ?? null,
                'notes' => $waiverData['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            DB::commit();

            return [
                'success' => true,
                'waiver_id' => $waiverId,
                'status' => 'pending'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error processing waiver request: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Approve or reject waiver
     */
    public function processWaiverApproval(int $waiverId, bool $approved, string $notes = null): array
    {
        DB::beginTransaction();
        
        try {
            $waiver = DB::table('pt_annual_fee_waivers')->find($waiverId);
            
            if (!$waiver) {
                throw new \Exception("Waiver not found");
            }

            $status = $approved ? 'approved' : 'rejected';
            
            DB::table('pt_annual_fee_waivers')->where('id', $waiverId)->update([
                'status' => $status,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'approval_notes' => $notes,
                'updated_at' => now()
            ]);

            if ($approved) {
                // Update deadline status
                DB::table('pt_annual_fee_deadlines')->where('id', $waiver->deadline_id)->update([
                    'is_waived' => true,
                    'waiver_reason' => $waiver->waiver_reason,
                    'status' => 'waived',
                    'updated_at' => now()
                ]);

                // Update patent record
                $this->updatePatentFeeStatus($waiver->patent_id);
            }

            DB::commit();

            return [
                'success' => true,
                'status' => $status,
                'waiver_id' => $waiverId
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error processing waiver approval: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Send notifications for upcoming or overdue fees
     */
    public function sendNotifications(string $notificationType = 'due_date_reminder', int $daysAhead = 30): array
    {
        $results = [
            'sent' => 0,
            'failed' => 0,
            'errors' => []
        ];

        $query = DB::table('pt_annual_fee_deadlines as afd')
            ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
            ->join('pt_countries as c', 'afd.country_id', '=', 'c.id')
            ->where('afd.status', 'pending')
            ->where('afd.notification_sent', false);

        // Adjust query based on notification type
        switch ($notificationType) {
            case 'due_date_reminder':
                $query->whereBetween('afd.due_date', [
                    now()->addDays((int) $daysAhead)->toDateString(),
                    now()->addDays((int) ($daysAhead + 7))->toDateString()
                ]);
                break;
            case 'overdue_notice':
                $query->where('afd.due_date', '<', now()->toDateString());
                break;
        }

        $deadlines = $query->select('afd.*', 'pt.aipt_ref', 'pt.application_title', 'c.name as country_name')->get();

        foreach ($deadlines as $deadline) {
            try {
                $this->sendNotification($deadline, $notificationType);
                $results['sent']++;
                
                // Update notification status
                DB::table('pt_annual_fee_deadlines')->where('id', $deadline->id)->update([
                    'notification_sent' => true,
                    'last_notification_date' => now(),
                    'notification_count' => DB::raw('notification_count + 1')
                ]);
                
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = [
                    'deadline_id' => $deadline->id,
                    'error' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Get analytics data for reporting
     */
    public function getAnalytics(array $filters = []): array
    {
        $query = DB::table('pt_annual_fee_deadlines as afd')
            ->leftJoin('pt_countries as c', 'afd.country_id', '=', 'c.id')
            ->leftJoin('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id');

        // Apply filters
        if (isset($filters['country_id'])) {
            $query->where('afd.country_id', $filters['country_id']);
        }

        if (isset($filters['date_from'])) {
            $query->where('afd.due_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('afd.due_date', '<=', $filters['date_to']);
        }

        if (isset($filters['status'])) {
            $query->where('afd.status', $filters['status']);
        }

        // Get deadline IDs for calculating payments
        $deadlineIds = (clone $query)->pluck('afd.id');
        $totalAmountPaid = 0;
        if ($deadlineIds->isNotEmpty()) {
            $totalAmountPaid = DB::table('pt_annual_fee_payments')
                ->whereIn('deadline_id', $deadlineIds)
                ->sum('amount_usd') ?? 0;
        }

        $analytics = [
            'total_deadlines' => $query->count(),
            'total_amount_due' => $query->sum('afd.total_amount_due'),
            'total_amount_paid' => $totalAmountPaid,
            'total_overdue' => $query->where('afd.status', 'overdue')->count(),
            'total_waived' => $query->where('afd.status', 'waived')->count(),
            'by_status' => $query->select('afd.status', DB::raw('COUNT(*) as count'))
                ->groupBy('afd.status')
                ->get()
                ->pluck('count', 'status'),
            'by_country' => $query->select('c.name as country', DB::raw('SUM(afd.total_amount_due) as total'))
                ->groupBy('c.name')
                ->get()
                ->pluck('total', 'country'),
            'payment_methods' => DB::table('pt_annual_fee_payments')
                ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount_usd) as total'))
                ->groupBy('payment_method')
                ->get()
        ];

        return $analytics;
    }

    // Private helper methods

    private function getApplicableFeeRule(Country $country, string $patentType, int $year)
    {
        return DB::table('pt_annual_fee_rules')
            ->where('country_id', $country->id)
            ->where('patent_type', $patentType)
            ->where('year_from', '<=', $year)
            ->where(function ($query) use ($year) {
                $query->whereNull('year_to')
                      ->orWhere('year_to', '>=', $year);
            })
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('effective_from')
                      ->orWhere('effective_from', '<=', now()->toDateString());
            })
            ->where(function ($query) {
                $query->whereNull('effective_until')
                      ->orWhere('effective_until', '>=', now()->toDateString());
            })
            ->orderBy('year_from', 'desc')
            ->first();
    }

    private function calculateDueDate(PatentTicket $patent, $feeRule, int $feeYear): string
    {
        $filingDate = Carbon::parse($patent->pct_date ?? $patent->created_at);
        
        // Parse dynamic due date rules from JSON
        $dueDateRules = json_decode($feeRule->due_date_rules, true) ?? [];
        
        $calculatedDate = $filingDate;
        
        foreach ($dueDateRules as $rule) {
            $calculatedDate = $this->applyDueDateRule($calculatedDate, $rule);
        }
        
        return $calculatedDate->toDateString();
    }

    private function applyDueDateRule(Carbon $date, array $rule): Carbon
    {
        switch ($rule['type']) {
            case 'add_years':
                return $date->addYears((int) $rule['value']);
            case 'add_months':
                return $date->addMonths((int) $rule['value']);
            case 'add_days':
                return $date->addDays((int) $rule['value']);
            case 'set_month':
                return $date->month((int) $rule['value']);
            case 'set_day':
                return $date->day((int) $rule['value']);
            default:
                return $date;
        }
    }

    private function calculateGracePeriodEnd(string $dueDate, $feeRule): ?string
    {
        if ($feeRule->grace_period_days <= 0) {
            return null;
        }
        
        return Carbon::parse($dueDate)->addDays((int) $feeRule->grace_period_days)->toDateString();
    }

    private function calculateAdditionalFees(PatentTicket $patent, $feeRule): float
    {
        $additionalFees = json_decode($feeRule->additional_fees, true) ?? [];
        $total = 0.00;
        
        foreach ($additionalFees as $fee) {
            if ($this->evaluateFeeCondition($fee, $patent)) {
                $total += $fee['amount'];
            }
        }
        
        return $total;
    }

    private function calculateDiscounts(PatentTicket $patent, $feeRule, float $amount): float
    {
        $discountRules = json_decode($feeRule->discount_rules, true) ?? [];
        $total = 0.00;
        
        foreach ($discountRules as $rule) {
            if ($this->evaluateDiscountCondition($rule, $patent)) {
                if ($rule['type'] === 'percentage') {
                    $total += $amount * ($rule['value'] / 100);
                } else {
                    $total += $rule['value'];
                }
            }
        }
        
        return $total;
    }

    private function calculateLateFees(float $amount, $feeRule, string $dueDate): float
    {
        $lateFeeRules = json_decode($feeRule->late_fee_rules, true) ?? [];
        $total = 0.00;
        
        $overdueDays = (int) now()->diffInDays(Carbon::parse($dueDate), true);
        
        foreach ($lateFeeRules as $rule) {
            if ($overdueDays >= $rule['days']) {
                if ($rule['type'] === 'percentage') {
                    $total += $amount * ($rule['value'] / 100);
                } else {
                    $total += $rule['value'];
                }
            }
        }
        
        // Add fixed late fees
        if ($overdueDays >= $feeRule->late_fee_calculation_days) {
            $total += $feeRule->late_fee_fixed;
            $total += $amount * ($feeRule->late_fee_percentage / 100);
        }
        
        return $total;
    }

    private function determineStatus(string $dueDate, $feeRule): string
    {
        $dueDateCarbon = Carbon::parse($dueDate);
        $now = now();
        
        if ($now->isAfter($dueDateCarbon->addDays((int) $feeRule->grace_period_days))) {
            return 'overdue';
        }
        
        return 'pending';
    }

    private function determinePaymentStatus(float $totalPaid, float $totalDue): string
    {
        if ($totalPaid >= $totalDue) {
            return 'paid';
        } elseif ($totalPaid > 0) {
            return 'partially_paid';
        }
        
        return 'pending';
    }

    private function getExchangeRate(string $currency): float
    {
        if ($currency === 'USD') {
            return 1.0;
        }
        
        // In a real implementation, you would call an exchange rate API
        // For now, return mock rates
        $rates = [
            'EUR' => 1.10,
            'GBP' => 1.25,
            'JPY' => 0.007,
            'SAR' => 0.27
        ];
        
        return $rates[$currency] ?? 1.0;
    }

    private function createDeadline(array $calculation): object
    {
        $deadlineId = DB::table('pt_annual_fee_deadlines')->insertGetId([
            'patent_id' => $calculation['patent_id'],
            'country_id' => $calculation['country_id'],
            'fee_rule_id' => $calculation['fee_rule_id'],
            'fee_year' => $calculation['fee_year'],
            'filing_date' => now()->toDateString(), // Should be actual filing date
            'due_date' => $calculation['due_date'],
            'grace_period_end' => $calculation['grace_period_end'],
            'base_fee_amount' => $calculation['base_fee_amount'],
            'additional_fees' => $calculation['additional_fees'],
            'discount_amount' => $calculation['discount_amount'],
            'late_fees' => $calculation['late_fees'],
            'total_amount_due' => $calculation['total_amount_due'],
            'currency' => $calculation['currency'],
            'exchange_rate' => $calculation['exchange_rate'],
            'amount_usd' => $calculation['amount_usd'],
            'status' => $calculation['status'],
            'payment_status' => 'not_paid',
            'calculation_details' => json_encode($calculation['calculation_details']),
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return (object) ['id' => $deadlineId, 'calculation' => $calculation];
    }

    private function getPatentStartYear(PatentTicket $patent): int
    {
        if ($patent->pct_date) {
            return Carbon::parse($patent->pct_date)->year;
        }
        
        return Carbon::parse($patent->created_at)->year;
    }

    private function getPatentCountries(PatentTicket $patent): array
    {
        // This should be implemented based on your patent-country relationship
        return DB::table('pt_countries')->get()->toArray();
    }

    private function updatePatentFeeStatus(int $patentId): void
    {
        $latestDeadline = DB::table('pt_annual_fee_deadlines')
            ->where('patent_id', $patentId)
            ->orderBy('fee_year', 'desc')
            ->first();

        if ($latestDeadline) {
            DB::table('pt_patent_tkts')->where('id', $patentId)->update([
                'annual_fee_status' => $latestDeadline->status,
                'total_annual_fees_paid' => DB::table('pt_annual_fee_deadlines')
                    ->where('patent_id', $patentId)
                    ->where('status', 'paid')
                    ->sum('total_amount_due'),
                'last_annual_fee_paid_date' => DB::table('pt_annual_fee_deadlines')
                    ->where('patent_id', $patentId)
                    ->where('status', 'paid')
                    ->max('paid_date'),
                'updated_at' => now()
            ]);
        }
    }

    private function sendNotification(object $deadline, string $notificationType): void
    {
        // Implementation would depend on your notification system
        // This is a placeholder for the actual notification logic
        Log::info("Sending {$notificationType} notification for deadline {$deadline->id}");
    }

    private function evaluateFeeCondition(array $fee, PatentTicket $patent): bool
    {
        // Implement condition evaluation logic
        return true; // Placeholder
    }

    private function evaluateDiscountCondition(array $rule, PatentTicket $patent): bool
    {
        // Implement discount condition evaluation logic
        return false; // Placeholder
    }

    private function isOverdue(string $dueDate, $feeRule): bool
    {
        $gracePeriodEnd = Carbon::parse($dueDate)->addDays((int) $feeRule->grace_period_days);
        return now()->isAfter($gracePeriodEnd);
    }

    /* =========================================================================
        ComprehensiveAnnualFeeController — queries and try/catch blocks moved as-is.
        That controller is NOT routed (Routes/annual_fees_routes.php is never loaded) and these queries use tables
        that may not exist (pt_annual_fee_rules, pt_annual_fee_waivers, pt_annual_fee_installments,
        pt_annual_fee_notifications). Actions return ['success' => bool, 'reason' => …, 'error' => …, <data>].
    ========================================================================== */

    /**
     * Annual fee deadlines list with its filters (status, country_id, patent_type, date_from, date_to, search).
     */
    public function paginateDeadlines(array $filters): LengthAwarePaginator
    {
        $query = DB::table('pt_annual_fee_deadlines as afd')
            ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
            ->join('pt_countries as c', 'afd.country_id', '=', 'c.id')
            ->join('pt_annual_fee_rules as afr', 'afd.fee_rule_id', '=', 'afr.id')
            ->select([
                'afd.*',
                'pt.aipt_ref',
                'pt.application_title',
                'c.name as country_name',
                'afr.patent_type',
                'afr.currency as rule_currency'
            ]);

        // Apply filters
        if (filled($filters['status'] ?? null)) {
            $query->where('afd.status', $filters['status']);
        }

        if (filled($filters['country_id'] ?? null)) {
            $query->where('afd.country_id', $filters['country_id']);
        }

        if (filled($filters['patent_type'] ?? null)) {
            $query->where('afr.patent_type', $filters['patent_type']);
        }

        if (filled($filters['date_from'] ?? null)) {
            $query->where('afd.due_date', '>=', $filters['date_from']);
        }

        if (filled($filters['date_to'] ?? null)) {
            $query->where('afd.due_date', '<=', $filters['date_to']);
        }

        if (filled($filters['search'] ?? null)) {
            $query->where(function ($q) use ($filters) {
                $q->where('pt.aipt_ref', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('pt.application_title', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('c.name', 'like', '%' . $filters['search'] . '%');
            });
        }

        return $query->orderBy('afd.due_date', 'asc')->paginate(20);
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats(): array
    {
        return [
            'total_deadlines' => DB::table('pt_annual_fee_deadlines')->count(),
            'pending_deadlines' => DB::table('pt_annual_fee_deadlines')->where('status', 'pending')->count(),
            'overdue_deadlines' => DB::table('pt_annual_fee_deadlines')->where('status', 'overdue')->count(),
            'paid_deadlines' => DB::table('pt_annual_fee_deadlines')->where('status', 'paid')->count(),
            'waived_deadlines' => DB::table('pt_annual_fee_deadlines')->where('status', 'waived')->count(),
            'total_amount_due' => DB::table('pt_annual_fee_deadlines')->sum('total_amount_due'),
            'total_amount_paid' => DB::table('pt_annual_fee_payments')
                ->sum('amount_usd') ?? 0,
            'total_overdue_amount' => DB::table('pt_annual_fee_deadlines')
                ->where('status', 'overdue')
                ->sum('total_amount_due'),
            'upcoming_deadlines' => DB::table('pt_annual_fee_deadlines')
                ->where('due_date', '<=', now()->addDays(30))
                ->where('status', 'pending')
                ->count(),
        ];
    }

    public function getCountries(): Collection
    {
        return DB::table('pt_countries')->orderBy('name')->get();
    }

    /**
     * @param array $data the rule fields; allows_installments / is_active already read as booleans by the controller
     * @return array{success: bool, error?: string}
     */
    public function storeRule(array $data): array
    {
        try {
            DB::table('pt_annual_fee_rules')->insert([
                'country_id' => $data['country_id'] ?? null,
                'patent_type' => $data['patent_type'] ?? null,
                'year_from' => $data['year_from'] ?? null,
                'year_to' => $data['year_to'] ?? null,
                'fee_amount' => $data['fee_amount'] ?? null,
                'currency' => strtoupper($data['currency']),
                'due_date_rules' => json_encode($data['due_date_rules'] ?? null),
                'grace_period_days' => $data['grace_period_days'] ?? null,
                'late_fee_rules' => json_encode($data['late_fee_rules'] ?? []),
                'late_fee_percentage' => $data['late_fee_percentage'] ?? null,
                'late_fee_fixed' => $data['late_fee_fixed'] ?? null,
                'late_fee_calculation_days' => $data['late_fee_calculation_days'] ?? null,
                'additional_fees' => json_encode($data['additional_fees'] ?? []),
                'discount_rules' => json_encode($data['discount_rules'] ?? []),
                'waiver_conditions' => json_encode($data['waiver_conditions'] ?? []),
                'payment_terms' => json_encode($data['payment_terms'] ?? []),
                'allows_installments' => $data['allows_installments'],
                'installment_rules' => json_encode($data['installment_rules'] ?? []),
                'is_active' => $data['is_active'],
                'effective_from' => $data['effective_from'] ?? null,
                'effective_until' => $data['effective_until'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            return ['success' => true];

        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function findDeadlineDetails($id): ?object
    {
        return DB::table('pt_annual_fee_deadlines as afd')
            ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
            ->join('pt_countries as c', 'afd.country_id', '=', 'c.id')
            ->join('pt_annual_fee_rules as afr', 'afd.fee_rule_id', '=', 'afr.id')
            ->select([
                'afd.*',
                'pt.aipt_ref',
                'pt.application_title',
                'c.name as country_name',
                'afr.patent_type',
                'afr.currency as rule_currency',
                'afr.fee_amount as rule_fee_amount'
            ])
            ->where('afd.id', $id)
            ->first();
    }

    public function getPayments($deadlineId): Collection
    {
        return DB::table('pt_annual_fee_payments')
            ->where('deadline_id', $deadlineId)
            ->orderBy('payment_date', 'desc')
            ->get();
    }

    public function getWaivers($deadlineId): Collection
    {
        return DB::table('pt_annual_fee_waivers')
            ->where('deadline_id', $deadlineId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getInstallments($deadlineId): Collection
    {
        return DB::table('pt_annual_fee_installments')
            ->where('deadline_id', $deadlineId)
            ->orderBy('installment_number', 'asc')
            ->get();
    }

    public function getNotifications($deadlineId): Collection
    {
        return DB::table('pt_annual_fee_notifications')
            ->where('deadline_id', $deadlineId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function findRule($id): ?object
    {
        return DB::table('pt_annual_fee_rules')->find($id);
    }

    /**
     * Same fields as storeRule().
     *
     * @return array{success: bool, error?: string}
     */
    public function updateRule($id, array $data): array
    {
        try {
            DB::table('pt_annual_fee_rules')->where('id', $id)->update([
                'country_id' => $data['country_id'] ?? null,
                'patent_type' => $data['patent_type'] ?? null,
                'year_from' => $data['year_from'] ?? null,
                'year_to' => $data['year_to'] ?? null,
                'fee_amount' => $data['fee_amount'] ?? null,
                'currency' => strtoupper($data['currency']),
                'due_date_rules' => json_encode($data['due_date_rules'] ?? null),
                'grace_period_days' => $data['grace_period_days'] ?? null,
                'late_fee_rules' => json_encode($data['late_fee_rules'] ?? []),
                'late_fee_percentage' => $data['late_fee_percentage'] ?? null,
                'late_fee_fixed' => $data['late_fee_fixed'] ?? null,
                'late_fee_calculation_days' => $data['late_fee_calculation_days'] ?? null,
                'additional_fees' => json_encode($data['additional_fees'] ?? []),
                'discount_rules' => json_encode($data['discount_rules'] ?? []),
                'waiver_conditions' => json_encode($data['waiver_conditions'] ?? []),
                'payment_terms' => json_encode($data['payment_terms'] ?? []),
                'allows_installments' => $data['allows_installments'],
                'installment_rules' => json_encode($data['installment_rules'] ?? []),
                'is_active' => $data['is_active'],
                'effective_from' => $data['effective_from'] ?? null,
                'effective_until' => $data['effective_until'] ?? null,
                'notes' => $data['notes'] ?? null,
                'updated_at' => now()
            ]);

            return ['success' => true];

        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Deletes a rule unless deadlines use it.
     *
     * @return array{success: bool, reason?: string, deadline_count?: int, error?: string}
     */
    public function destroyRule($id): array
    {
        try {
            $rule = DB::table('pt_annual_fee_rules')->find($id);

            if (!$rule) {
                return ['success' => false, 'reason' => 'not_found'];
            }

            // Check if rule is being used by any deadlines
            $deadlineCount = DB::table('pt_annual_fee_deadlines')
                ->where('fee_rule_id', $id)
                ->count();

            if ($deadlineCount > 0) {
                return ['success' => false, 'reason' => 'in_use', 'deadline_count' => $deadlineCount];
            }

            DB::table('pt_annual_fee_rules')->where('id', $id)->delete();

            return ['success' => true];

        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, results?: array, error?: string}
     */
    public function tryGenerateAllDeadlines($startYear, $endYear): array
    {
        try {
            return ['success' => true, 'results' => $this->generateAllDeadlines($startYear, $endYear)];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, data?: array, error?: string}
     */
    public function tryProcessPayment($deadlineId, array $paymentData): array
    {
        try {
            return ['success' => true, 'data' => $this->processPayment($deadlineId, $paymentData)];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, data?: array, error?: string}
     */
    public function tryCreateInstallmentPlan($deadlineId, array $installmentData): array
    {
        try {
            return ['success' => true, 'data' => $this->createInstallmentPlan($deadlineId, $installmentData)];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, data?: array, error?: string}
     */
    public function tryProcessWaiverRequest($deadlineId, array $waiverData): array
    {
        try {
            return ['success' => true, 'data' => $this->processWaiverRequest($deadlineId, $waiverData)];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, data?: array, error?: string}
     */
    public function tryProcessWaiverApproval($waiverId, $approved, $notes): array
    {
        try {
            return ['success' => true, 'data' => $this->processWaiverApproval($waiverId, $approved, $notes)];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, results?: array, error?: string}
     */
    public function trySendNotifications($notificationType, $daysAhead): array
    {
        try {
            return ['success' => true, 'results' => $this->sendNotifications($notificationType, $daysAhead)];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, data?: array, error?: string}
     */
    public function tryGetAnalytics(array $filters): array
    {
        try {
            return ['success' => true, 'data' => $this->getAnalytics($filters)];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Export rows. Each filter key is used as a column of pt_annual_fee_deadlines (as before — the key is not checked).
     *
     * @return array{success: bool, data?: Collection, error?: string}
     */
    public function exportRows(array $filters): array
    {
        try {
            // Get data based on filters
            $query = DB::table('pt_annual_fee_deadlines as afd')
                ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
                ->join('pt_countries as c', 'afd.country_id', '=', 'c.id')
                ->join('pt_annual_fee_rules as afr', 'afd.fee_rule_id', '=', 'afr.id')
                ->select([
                    'afd.*',
                    'pt.aipt_ref',
                    'pt.application_title',
                    'c.name as country_name',
                    'afr.patent_type'
                ]);

            // Apply filters
            foreach ($filters as $key => $value) {
                if ($value) {
                    $query->where("afd.{$key}", $value);
                }
            }

            return ['success' => true, 'data' => $query->get()];

        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}

