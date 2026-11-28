<?php

namespace Modules\Patent\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Modules\Patent\Entities\AnnualFeeDeadline;
use Modules\Patent\Entities\FeeNotification;
use Modules\Patent\Entities\FeeWaiver;
use Modules\Patent\Entities\FeeInstallment;

class AnnualFeeService
{
    /**
     * Generate annual fee deadlines for all active patents
     */
    public function generateDeadlinesForAllPatents(): array
    {
        $results = [
            'total_patents' => 0,
            'deadlines_created' => 0,
            'deadlines_updated' => 0,
            'errors' => []
        ];

        try {
            DB::beginTransaction();

            $patents = DB::table('pt_patent_tkts')
                ->where('application_status', 'Active')
                ->get();

            $results['total_patents'] = $patents->count();

            foreach ($patents as $patent) {
                try {
                    $deadlinesCreated = $this->generateDeadlinesForPatent($patent);
                    $results['deadlines_created'] += $deadlinesCreated;
                } catch (\Exception $e) {
                    $results['errors'][] = "Patent ID {$patent->id}: " . $e->getMessage();
                    Log::error("Error generating deadlines for patent {$patent->id}: " . $e->getMessage());
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            $results['errors'][] = "General error: " . $e->getMessage();
            Log::error("Error in generateDeadlinesForAllPatents: " . $e->getMessage());
        }

        return $results;
    }

    /**
     * Generate deadlines for a specific patent
     */
    public function generateDeadlinesForPatent($patent): int
    {
        $deadlinesCreated = 0;

        // Get all countries for this patent
        $countries = DB::table('pt_country_fks')
            ->where('table_id', $patent->id)
            ->where('table_type', 'pt_patent_tkts')
            ->pluck('country_id');

        foreach ($countries as $countryId) {
            // Get fee rules for this country
            $rules = DB::table('pt_annual_fee_rules')
                ->where('country_id', $countryId)
                ->where('patent_type', 'patent')
                ->where('is_active', true)
                ->orderBy('year_from')
                ->get();

            foreach ($rules as $rule) {
                $deadlineCreated = $this->createDeadlineFromRule($patent, $countryId, $rule);
                if ($deadlineCreated) {
                    $deadlinesCreated++;
                }
            }
        }

        return $deadlinesCreated;
    }

    /**
     * Create deadline from rule
     */
    private function createDeadlineFromRule($patent, $countryId, $rule): bool
    {
        $dueDate = $this->calculateDueDate($patent, $rule);
        
        // Check if deadline already exists
        $exists = DB::table('pt_annual_fee_deadlines')
            ->where('patent_id', $patent->id)
            ->where('country_id', $countryId)
            ->where('fee_year', $rule->year_from)
            ->exists();

        if (!$exists) {
            DB::table('pt_annual_fee_deadlines')->insert([
                'patent_id' => $patent->id,
                'country_id' => $countryId,
                'fee_year' => $rule->year_from,
                'due_date' => $dueDate,
                'fee_amount' => $rule->fee_amount,
                'currency' => $rule->currency,
                'status' => 'pending',
                'total_amount_due' => $rule->fee_amount,
                'client_confirmation_status' => 'pending',
                'reminder_sent_count' => 0,
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            return true;
        }

        return false;
    }

    /**
     * Calculate due date based on rule
     */
    private function calculateDueDate($patent, $rule): Carbon
    {
        $baseDate = $patent->pct_date ?? $patent->created_at;
        $dueDate = Carbon::parse($baseDate);
        
        // Parse rule like "filing_date + 3 years + 6 months"
        $ruleParts = explode('+', $rule->due_date_rule);
        
        foreach ($ruleParts as $part) {
            $part = trim($part);
            if (str_contains($part, 'years')) {
                $years = (int) preg_replace('/[^0-9]/', '', $part);
                $dueDate->addYears((int) $years);
            } elseif (str_contains($part, 'months')) {
                $months = (int) preg_replace('/[^0-9]/', '', $part);
                $dueDate->addMonths((int) $months);
            } elseif (str_contains($part, 'days')) {
                $days = (int) preg_replace('/[^0-9]/', '', $part);
                $dueDate->addDays((int) $days);
            }
        }
        
        return $dueDate;
    }

    /**
     * Send notifications for deadlines
     */
    public function sendNotifications(): array
    {
        $results = [
            'notifications_sent' => 0,
            'errors' => []
        ];

        $deadlines = AnnualFeeDeadline::with(['patent', 'country'])
            ->where('status', 'pending')
            ->get();

        foreach ($deadlines as $deadline) {
            try {
                if ($deadline->shouldSendReminder()) {
                    $this->sendReminderNotification($deadline);
                    $results['notifications_sent']++;
                }
            } catch (\Exception $e) {
                $results['errors'][] = "Deadline ID {$deadline->id}: " . $e->getMessage();
                Log::error("Error sending notification for deadline {$deadline->id}: " . $e->getMessage());
            }
        }

        return $results;
    }

    /**
     * Send reminder notification
     */
    private function sendReminderNotification(AnnualFeeDeadline $deadline): void
    {
        // Create notification record
        FeeNotification::create([
            'deadline_id' => $deadline->id,
            'notification_type' => 'reminder',
            'sent_to' => $this->getClientEmail($deadline),
            'sent_via' => 'email',
            'subject' => "Annual Fee Reminder - {$deadline->patent->aipt_ref}",
            'message' => $this->generateReminderMessage($deadline),
            'sent_at' => now(),
            'status' => 'sent'
        ]);

        // Update reminder count
        $deadline->update([
            'reminder_sent_count' => $deadline->reminder_sent_count + 1,
            'last_reminder_sent' => now()
        ]);

        // TODO: Actually send email/SMS here
        // Mail::to($this->getClientEmail($deadline))->send(new AnnualFeeReminder($deadline));
    }

    /**
     * Get client email for deadline
     */
    private function getClientEmail(AnnualFeeDeadline $deadline): string
    {
        // This would typically come from client table
        // For now, return a default email
        return 'client@example.com';
    }

    /**
     * Generate reminder message
     */
    private function generateReminderMessage(AnnualFeeDeadline $deadline): string
    {
        $daysUntilDue = (int) $deadline->due_date->diffInDays(now(), false);
        
        return "Dear Client,\n\n" .
               "This is a reminder that the annual fee for patent {$deadline->patent->aipt_ref} " .
               "is due in {$daysUntilDue} days.\n\n" .
               "Amount: {$deadline->currency} {$deadline->total_amount_due}\n" .
               "Due Date: {$deadline->due_date->format('F d, Y')}\n\n" .
               "Please confirm your intention to pay this fee or contact us if you have any questions.\n\n" .
               "Best regards,\n" .
               "Patent Management Team";
    }

    /**
     * Process client confirmation
     */
    public function processClientConfirmation(int $deadlineId, string $status, string $notes = null): bool
    {
        try {
            $deadline = AnnualFeeDeadline::findOrFail($deadlineId);
            
            $deadline->update([
                'client_confirmation_status' => $status,
                'client_confirmation_date' => now(),
                'client_confirmation_notes' => $notes
            ]);

            // If client rejected, create waiver request
            if ($status === 'rejected') {
                $this->createWaiverRequest($deadline, $notes);
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Error processing client confirmation: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create waiver request
     */
    private function createWaiverRequest(AnnualFeeDeadline $deadline, string $notes = null): void
    {
        FeeWaiver::create([
            'deadline_id' => $deadline->id,
            'waiver_reason' => 'client_request',
            'waiver_amount' => $deadline->total_amount_due,
            'notes' => $notes ?? 'Client requested waiver',
            'status' => 'pending'
        ]);
    }

    /**
     * Create installment plan
     */
    public function createInstallmentPlan(int $deadlineId, array $installments): bool
    {
        try {
            DB::beginTransaction();

            $deadline = AnnualFeeDeadline::findOrFail($deadlineId);
            
            if (!$deadline->canHaveInstallments()) {
                throw new \Exception('This deadline cannot have installments');
            }

            // Delete existing installments
            $deadline->installments()->delete();

            // Create new installments
            foreach ($installments as $installment) {
                FeeInstallment::create([
                    'deadline_id' => $deadlineId,
                    'installment_number' => $installment['number'],
                    'amount' => $installment['amount'],
                    'due_date' => $installment['due_date'],
                    'status' => 'pending'
                ]);
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error creating installment plan: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats(): array
    {
        $totalDeadlines = AnnualFeeDeadline::count();
        $pendingDeadlines = AnnualFeeDeadline::where('status', 'pending')->count();
        $overdueDeadlines = AnnualFeeDeadline::where('status', 'overdue')->count();
        $paidDeadlines = AnnualFeeDeadline::where('status', 'paid')->count();
        $waivedDeadlines = AnnualFeeDeadline::where('status', 'waived')->count();
        
        $pendingConfirmation = AnnualFeeDeadline::where('client_confirmation_status', 'pending')->count();
        $totalAmountDue = AnnualFeeDeadline::where('status', '!=', 'paid')->sum('total_amount_due');
        
        $recentDeadlines = AnnualFeeDeadline::with(['patent', 'country'])
            ->where('due_date', '<=', now()->addDays(30))
            ->where('status', 'pending')
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        return [
            'total_deadlines' => $totalDeadlines,
            'pending_deadlines' => $pendingDeadlines,
            'overdue_deadlines' => $overdueDeadlines,
            'paid_deadlines' => $paidDeadlines,
            'waived_deadlines' => $waivedDeadlines,
            'pending_confirmation' => $pendingConfirmation,
            'total_amount_due' => $totalAmountDue,
            'recent_deadlines' => $recentDeadlines
        ];
    }

    /**
     * Update overdue statuses
     */
    public function updateOverdueStatuses(): int
    {
        $updated = 0;
        
        $overdueDeadlines = AnnualFeeDeadline::where('status', 'pending')
            ->where('due_date', '<', now())
            ->get();

        foreach ($overdueDeadlines as $deadline) {
            $deadline->update([
                'status' => 'overdue',
                'late_fees' => $deadline->calculateLateFees(),
                'total_amount_due' => $deadline->fee_amount + $deadline->calculateLateFees()
            ]);
            $updated++;
        }

        return $updated;
    }

    /* =========================================================================
        AnnualFeeController actions — moved from the controller as-is.
        Methods return true/false, or ['success' => bool, 'error' => ..., <data>]
        when the controller needs data or the error text.
    ========================================================================== */

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = AnnualFeeDeadline::with(['patent', 'country']);

        // Apply filters
        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['country_id'] ?? null)) {
            $query->where('country_id', $filters['country_id']);
        }

        if (filled($filters['patent_id'] ?? null)) {
            $query->where('patent_id', $filters['patent_id']);
        }

        if (filled($filters['due_date_from'] ?? null)) {
            $query->where('due_date', '>=', $filters['due_date_from']);
        }

        if (filled($filters['due_date_to'] ?? null)) {
            $query->where('due_date', '<=', $filters['due_date_to']);
        }

        return $query->orderBy('due_date', 'asc')->paginate(20);
    }

    public function countries(): Collection
    {
        return DB::table('pt_countries')->orderBy('name')->get();
    }

    public function patents(): Collection
    {
        return DB::table('pt_patent_tkts')
            ->select('id', 'aipt_ref', 'application_title')
            ->orderBy('aipt_ref')
            ->get();
    }

    public function findOrFail($id): AnnualFeeDeadline
    {
        return AnnualFeeDeadline::findOrFail($id);
    }

    public function findOrFailWithRelations($id): AnnualFeeDeadline
    {
        return AnnualFeeDeadline::with(['patent', 'country', 'payments'])
            ->findOrFail($id);
    }

    public function findPatent($patentId): ?object
    {
        return DB::table('pt_patent_tkts')->find($patentId);
    }

    public function store(array $validated): bool
    {
        try {
            DB::beginTransaction();

            $deadline = AnnualFeeDeadline::create($validated);

            // Update patent table
            DB::table('pt_patent_tkts')
                ->where('id', $validated['patent_id'])
                ->update([
                    'next_annual_fee_date' => $validated['due_date'],
                    'annual_fee_year' => $validated['fee_year'],
                    'annual_fee_status' => 'pending'
                ]);

            DB::commit();

            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating annual fee deadline: ' . $e->getMessage());

            return false;
        }
    }

    public function update(AnnualFeeDeadline $deadline, array $validated): bool
    {
        try {
            DB::beginTransaction();

            $deadline->update($validated);

            // Update patent table if status changed
            if ($deadline->wasChanged('status')) {
                DB::table('pt_patent_tkts')
                    ->where('id', $validated['patent_id'])
                    ->update([
                        'annual_fee_status' => $validated['status']
                    ]);
            }

            DB::commit();

            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating annual fee deadline: ' . $e->getMessage());

            return false;
        }
    }

    public function destroy(AnnualFeeDeadline $deadline): bool
    {
        try {
            $deadline->delete();

            return true;
        } catch (\Exception $e) {
            Log::error('Error deleting annual fee deadline: ' . $e->getMessage());

            return false;
        }
    }

    public function markAsPaid(AnnualFeeDeadline $deadline, array $validated, $userId): bool
    {
        try {
            DB::beginTransaction();

            $deadline->update([
                'status' => 'paid',
                'paid_date' => $validated['payment_date'],
                'paid_amount' => $validated['paid_amount']
            ]);

            // Create payment record
            DB::table('pt_annual_fee_payments')->insert([
                'deadline_id' => $deadline->id,
                'amount_paid' => $validated['paid_amount'],
                'currency' => $deadline->currency,
                'exchange_rate' => 1.0, // Default, can be enhanced
                'amount_usd' => $validated['paid_amount'], // Default, can be enhanced
                'payment_date' => $validated['payment_date'],
                'payment_method' => $validated['payment_method'],
                'transaction_reference' => $validated['transaction_reference'],
                'notes' => $validated['notes'],
                'recorded_by' => $userId,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Update patent totals
            DB::table('pt_patent_tkts')
                ->where('id', $deadline->patent_id)
                ->update([
                    'total_annual_fees_paid' => DB::raw('total_annual_fees_paid + ' . $validated['paid_amount']),
                    'last_annual_fee_paid_date' => $validated['payment_date']
                ]);

            DB::commit();

            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error marking annual fee as paid: ' . $e->getMessage());

            return false;
        }
    }

    public function generateDeadlines(object $patent, $userId): bool
    {
        try {
            $this->generateAnnualFeeDeadlines($patent, $userId);

            return true;
        } catch (\Exception $e) {
            Log::error('Error generating annual fee deadlines: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * @return array{success: bool, count?: int}
     */
    public function generateAll($userId): array
    {
        try {
            $patents = DB::table('pt_patent_tkts')
                ->where('application_status', 'Active')
                ->get();

            $count = 0;
            foreach ($patents as $patent) {
                $this->generateAnnualFeeDeadlines($patent, $userId);
                $count++;
            }

            return ['success' => true, 'count' => $count];

        } catch (\Exception $e) {
            Log::error('Error generating annual fee deadlines: ' . $e->getMessage());

            return ['success' => false];
        }
    }

    /**
     * Generate annual fee deadlines for a patent based on rules.
     * Near copy of generateDeadlinesForPatent(), which also sets client_confirmation_status and
     * reminder_sent_count (to their column defaults); kept separate so the controller's insert stays as it was.
     */
    private function generateAnnualFeeDeadlines($patent, $userId): void
    {
        // Get all countries for this patent
        $countries = DB::table('pt_country_fks')
            ->where('table_id', $patent->id)
            ->where('table_type', 'pt_patent_tkts')
            ->pluck('country_id');

        foreach ($countries as $countryId) {
            // Get fee rules for this country
            $rules = DB::table('pt_annual_fee_rules')
                ->where('country_id', $countryId)
                ->where('patent_type', 'patent')
                ->where('is_active', true)
                ->orderBy('year_from')
                ->get();

            foreach ($rules as $rule) {
                // Calculate due date based on rule
                $dueDate = $this->calculateDueDate($patent, $rule);

                // Check if deadline already exists
                $exists = DB::table('pt_annual_fee_deadlines')
                    ->where('patent_id', $patent->id)
                    ->where('country_id', $countryId)
                    ->where('fee_year', $rule->year_from)
                    ->exists();

                if (!$exists) {
                    DB::table('pt_annual_fee_deadlines')->insert([
                        'patent_id' => $patent->id,
                        'country_id' => $countryId,
                        'fee_year' => $rule->year_from,
                        'due_date' => $dueDate,
                        'fee_amount' => $rule->fee_amount,
                        'currency' => $rule->currency,
                        'status' => 'pending',
                        'total_amount_due' => $rule->fee_amount,
                        'created_by' => $userId,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }
        }
    }

    /**
     * @return array{success: bool, results?: array, error?: string}
     */
    public function trySendNotifications(): array
    {
        try {
            return ['success' => true, 'results' => $this->sendNotifications()];
        } catch (\Exception $e) {
            Log::error('Error sending notifications: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, updated?: int, error?: string}
     */
    public function tryUpdateOverdueStatuses(): array
    {
        try {
            return ['success' => true, 'updated' => $this->updateOverdueStatuses()];
        } catch (\Exception $e) {
            Log::error('Error updating overdue statuses: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, stats?: array, error?: string}
     */
    public function tryGetDashboardStats(): array
    {
        try {
            return ['success' => true, 'stats' => $this->getDashboardStats()];
        } catch (\Exception $e) {
            Log::error('Error getting dashboard stats: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function approveWaiver($id, $userId, $notes): array
    {
        try {
            $waiver = FeeWaiver::findOrFail($id);
            $waiver->approve($userId, $notes);

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error approving waiver: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function rejectWaiver($id, $notes): array
    {
        try {
            $waiver = FeeWaiver::findOrFail($id);
            $waiver->reject($notes);

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error rejecting waiver: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function markInstallmentPaid($id, $amount, $notes): array
    {
        try {
            $installment = FeeInstallment::findOrFail($id);
            $installment->markAsPaid($amount, $notes);

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error marking installment as paid: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Each filter passes the boolean from filled() to the closure instead of the value (known issue P-23).
     *
     * @return array{success: bool, deadlines?: \Illuminate\Database\Eloquent\Collection, error?: string}
     */
    public function exportDeadlines(array $filters): array
    {
        try {
            $deadlines = AnnualFeeDeadline::with(['patent', 'country'])
                ->when(filled($filters['status'] ?? null), function($query, $status) {
                    return $query->where('status', $status);
                })
                ->when(filled($filters['country_id'] ?? null), function($query, $countryId) {
                    return $query->where('country_id', $countryId);
                })
                ->when(filled($filters['due_date_from'] ?? null), function($query, $date) {
                    return $query->where('due_date', '>=', $date);
                })
                ->when(filled($filters['due_date_to'] ?? null), function($query, $date) {
                    return $query->where('due_date', '<=', $date);
                })
                ->orderBy('due_date')
                ->get();

            return ['success' => true, 'deadlines' => $deadlines];
        } catch (\Exception $e) {
            Log::error('Error exporting deadlines: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
