<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Modules\HR\Entities\SalaryConfirmation;
use Modules\HR\Entities\Employee;

class GenerateMonthlySalaryConfirmations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hr:generate-salary-confirmations 
                            {--month= : Specific month in YYYY-MM format (defaults to previous month)}
                            {--force : Force generation even if confirmations already exist}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate monthly salary confirmations for all active employees';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting monthly salary confirmation generation...');

        // Determine the month to generate for
        $monthYear = $this->option('month');
        if (!$monthYear) {
            // Default to previous month
            $monthYear = Carbon::now()->subMonth()->format('Y-m');
        }

        // Validate month format
        if (!preg_match('/^\d{4}-\d{2}$/', $monthYear)) {
            $this->error('Invalid month format. Use YYYY-MM format (e.g., 2024-01)');
            return 1;
        }

        $this->info("Generating salary confirmations for: {$monthYear}");

        // Check if confirmations already exist for this month
        $existingCount = SalaryConfirmation::where('month_year', $monthYear)->count();
        if ($existingCount > 0 && !$this->option('force')) {
            $this->warn("Salary confirmations already exist for {$monthYear} ({$existingCount} records)");
            
            if (!$this->confirm('Do you want to continue and generate additional confirmations?')) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        // Get all active employees
        $activeEmployees = Employee::where('employment_status', 'active')->get();
        
        if ($activeEmployees->isEmpty()) {
            $this->error('No active employees found.');
            return 1;
        }

        $this->info("Found {$activeEmployees->count()} active employees");

        // Create progress bar
        $progressBar = $this->output->createProgressBar($activeEmployees->count());
        $progressBar->start();

        $generatedCount = 0;
        $skippedCount = 0;
        $errors = [];

        foreach ($activeEmployees as $employee) {
            try {
                // Check if confirmation already exists for this employee and month
                $existingConfirmation = SalaryConfirmation::where('employee_id', $employee->id)
                    ->where('month_year', $monthYear)
                    ->first();

                if ($existingConfirmation && !$this->option('force')) {
                    $skippedCount++;
                    $progressBar->advance();
                    continue;
                }

                // Determine salary amount
                $salaryAmount = $employee->salary ?? 0;
                if ($salaryAmount <= 0) {
                    $errors[] = "Employee {$employee->full_name} (ID: {$employee->id}) has no valid salary amount";
                    $skippedCount++;
                    $progressBar->advance();
                    continue;
                }

                // Create or update salary confirmation
                if ($existingConfirmation) {
                    $existingConfirmation->update([
                        'salary_amount' => $salaryAmount,
                        'updated_at' => now(),
                    ]);
                } else {
                    SalaryConfirmation::create([
                        'employee_id' => $employee->id,
                        'month_year' => $monthYear,
                        'salary_amount' => $salaryAmount,
                        'currency' => 'EGP', // Default currency
                        'payment_method' => 'bank_transfer', // Default payment method
                        'payment_date' => null, // Will be set when payment is processed
                        'notes' => "Auto-generated for {$monthYear}",
                        'status' => 'pending',
                        'created_by' => 1, // System user ID
                    ]);
                }

                $generatedCount++;
                $progressBar->advance();

            } catch (\Exception $e) {
                $errors[] = "Failed to create confirmation for {$employee->full_name} (ID: {$employee->id}): " . $e->getMessage();
                $progressBar->advance();
            }
        }

        $progressBar->finish();
        $this->newLine(2);

        // Display results
        $this->info("Generation completed!");
        $this->info("✅ Generated: {$generatedCount} confirmations");
        $this->info("⏭️  Skipped: {$skippedCount} confirmations");
        
        if (!empty($errors)) {
            $this->warn("⚠️  Errors: " . count($errors) . " occurred");
            foreach (array_slice($errors, 0, 5) as $error) {
                $this->error("  - {$error}");
            }
            if (count($errors) > 5) {
                $this->error("  ... and " . (count($errors) - 5) . " more errors");
            }
        }

        // Log the operation
        Log::info("Monthly salary confirmations generated", [
            'month' => $monthYear,
            'generated_count' => $generatedCount,
            'skipped_count' => $skippedCount,
            'error_count' => count($errors),
            'total_employees' => $activeEmployees->count(),
            'command' => 'hr:generate-salary-confirmations',
            'executed_at' => now()->toISOString(),
        ]);

        $this->info("Operation logged successfully.");
        
        return 0;
    }
}































