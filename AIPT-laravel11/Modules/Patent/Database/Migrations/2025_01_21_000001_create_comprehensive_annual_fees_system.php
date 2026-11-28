<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Annual Fee Rules Table - Dynamic country-specific rules
        Schema::create('pt_annual_fee_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained('pt_countries')->onDelete('cascade');
            $table->enum('patent_type', ['patent', 'utility_model', 'design', 'copyright'])->default('patent');
            $table->integer('year_from')->comment('Starting year for this fee rule');
            $table->integer('year_to')->nullable()->comment('Ending year for this fee rule (null = ongoing)');
            $table->decimal('fee_amount', 15, 2)->comment('Base fee amount in the specified currency');
            $table->string('currency', 3)->default('USD')->comment('Currency code for the fee');
            
            // Dynamic due date calculation rules
            $table->json('due_date_rules')->comment('JSON array of due date calculation rules');
            $table->integer('grace_period_days')->default(0)->comment('Grace period in days after due date');
            
            // Late fee configuration
            $table->json('late_fee_rules')->comment('JSON array of late fee calculation rules');
            $table->decimal('late_fee_percentage', 5, 2)->default(0.00)->comment('Late fee as percentage of original fee');
            $table->decimal('late_fee_fixed', 15, 2)->default(0.00)->comment('Fixed late fee amount');
            $table->integer('late_fee_calculation_days')->default(30)->comment('Days after which late fees apply');
            
            // Additional fees and discounts
            $table->json('additional_fees')->nullable()->comment('Additional fees (maintenance, processing, etc.)');
            $table->json('discount_rules')->nullable()->comment('Discount rules for early payment, bulk payment, etc.');
            $table->json('waiver_conditions')->nullable()->comment('Conditions under which fees can be waived');
            
            // Payment terms
            $table->json('payment_terms')->nullable()->comment('Payment terms and conditions');
            $table->boolean('allows_installments')->default(false)->comment('Whether installments are allowed');
            $table->json('installment_rules')->nullable()->comment('Installment payment rules');
            
            // Status and metadata
            $table->boolean('is_active')->default(true)->comment('Whether this rule is currently active');
            $table->date('effective_from')->nullable()->comment('Rule effective start date');
            $table->date('effective_until')->nullable()->comment('Rule effective end date');
            $table->text('notes')->nullable()->comment('Additional notes about this rule');
            $table->json('metadata')->nullable()->comment('Additional metadata for complex rules');
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['country_id', 'patent_type', 'year_from'], 'idx_country_patent_year');
            $table->index(['is_active', 'effective_from', 'effective_until'], 'idx_active_dates');
            $table->index(['patent_type', 'year_from'], 'idx_patent_year');
        });

        // 2. Annual Fee Deadlines Table - Individual deadline tracking
        Schema::create('pt_annual_fee_deadlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patent_id')->constrained('pt_patent_tkts')->onDelete('cascade');
            $table->foreignId('country_id')->constrained('pt_countries')->onDelete('cascade');
            $table->foreignId('fee_rule_id')->constrained('pt_annual_fee_rules')->onDelete('cascade');
            
            $table->integer('fee_year')->comment('Year for which this fee applies');
            $table->date('filing_date')->comment('Original filing date used for calculation');
            $table->date('due_date')->comment('Calculated due date');
            $table->date('grace_period_end')->nullable()->comment('End of grace period');
            
            // Fee amounts
            $table->decimal('base_fee_amount', 15, 2)->comment('Base fee amount');
            $table->decimal('additional_fees', 15, 2)->default(0.00)->comment('Additional fees');
            $table->decimal('discount_amount', 15, 2)->default(0.00)->comment('Discount amount applied');
            $table->decimal('late_fees', 15, 2)->default(0.00)->comment('Late fees applied');
            $table->decimal('total_amount_due', 15, 2)->comment('Total amount due');
            $table->string('currency', 3)->default('USD')->comment('Currency for amounts');
            $table->decimal('exchange_rate', 16, 8)->default(1.00000000)->comment('Exchange rate to USD');
            $table->decimal('amount_usd', 15, 2)->comment('Total amount in USD');
            
            // Status tracking
            $table->enum('status', ['pending', 'paid', 'overdue', 'waived', 'cancelled', 'partially_paid'])->default('pending');
            $table->enum('payment_status', ['not_paid', 'paid', 'partial', 'refunded'])->default('not_paid');
            $table->boolean('is_waived')->default(false)->comment('Whether this fee has been waived');
            $table->text('waiver_reason')->nullable()->comment('Reason for waiver if applicable');
            
            // Payment tracking
            $table->decimal('amount_paid', 15, 2)->default(0.00)->comment('Amount paid so far');
            $table->date('paid_date')->nullable()->comment('Date when payment was completed');
            $table->date('last_payment_date')->nullable()->comment('Date of last payment');
            
            // Notifications and reminders
            $table->boolean('notification_sent')->default(false)->comment('Whether notification was sent');
            $table->date('last_notification_date')->nullable()->comment('Date of last notification');
            $table->integer('notification_count')->default(0)->comment('Number of notifications sent');
            $table->json('notification_history')->nullable()->comment('History of notifications sent');
            
            // Metadata
            $table->json('calculation_details')->nullable()->comment('Details of how amounts were calculated');
            $table->text('notes')->nullable()->comment('Additional notes');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            
            // Indexes
            $table->index(['patent_id', 'fee_year'], 'idx_patent_fee_year');
            $table->index(['country_id', 'fee_year'], 'idx_country_fee_year');
            $table->index(['status', 'due_date'], 'idx_status_due_date');
            $table->index(['payment_status', 'due_date'], 'idx_payment_status_due');
            $table->index(['due_date', 'status'], 'idx_due_date_status');
        });

        // 3. Annual Fee Payments Table - Detailed payment tracking
        Schema::create('pt_annual_fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deadline_id')->constrained('pt_annual_fee_deadlines')->onDelete('cascade');
            $table->foreignId('patent_id')->constrained('pt_patent_tkts')->onDelete('cascade');
            
            // Payment details
            $table->decimal('amount_paid', 15, 2)->comment('Amount paid in original currency');
            $table->string('currency', 3)->default('USD')->comment('Currency of payment');
            $table->decimal('exchange_rate', 16, 8)->default(1.00000000)->comment('Exchange rate to USD');
            $table->decimal('amount_usd', 15, 2)->comment('Amount paid in USD');
            $table->date('payment_date')->comment('Date of payment');
            
            // Payment method and references
            $table->enum('payment_method', [
                'bank_transfer', 'credit_card', 'debit_card', 'cash', 'check', 
                'wire_transfer', 'online_payment', 'cryptocurrency', 'other'
            ])->default('bank_transfer');
            $table->string('payment_reference', 255)->nullable()->comment('Payment reference number');
            $table->string('transaction_id', 255)->nullable()->comment('Bank/processor transaction ID');
            $table->string('check_number', 100)->nullable()->comment('Check number if applicable');
            
            // Banking details
            $table->string('bank_name', 255)->nullable()->comment('Bank name');
            $table->string('account_number', 100)->nullable()->comment('Account number (masked)');
            $table->string('routing_number', 50)->nullable()->comment('Routing number');
            $table->string('swift_code', 20)->nullable()->comment('SWIFT code');
            
            // Status and verification
            $table->enum('status', ['pending', 'confirmed', 'failed', 'refunded', 'disputed'])->default('pending');
            $table->boolean('is_verified')->default(false)->comment('Whether payment has been verified');
            $table->date('verified_date')->nullable()->comment('Date when payment was verified');
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');
            
            // Installment tracking
            $table->boolean('is_installment')->default(false)->comment('Whether this is an installment payment');
            $table->integer('installment_number')->nullable()->comment('Installment number (1, 2, 3, etc.)');
            $table->integer('total_installments')->nullable()->comment('Total number of installments');
            $table->decimal('installment_amount', 15, 2)->nullable()->comment('Amount for this installment');
            
            // Metadata
            $table->text('notes')->nullable()->comment('Additional notes about this payment');
            $table->json('payment_details')->nullable()->comment('Additional payment details');
            $table->foreignId('recorded_by')->constrained('users')->onDelete('restrict');
            
            $table->timestamps();
            
            // Indexes
            $table->index(['deadline_id', 'payment_date'], 'idx_deadline_payment_date');
            $table->index(['patent_id', 'payment_date'], 'idx_patent_payment_date');
            $table->index(['status', 'payment_date'], 'idx_payment_status_date');
            $table->index(['payment_method', 'payment_date'], 'idx_method_payment_date');
            $table->index(['is_installment', 'installment_number'], 'idx_installment');
        });

        // 4. Annual Fee Waivers Table - Fee waiver management
        Schema::create('pt_annual_fee_waivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deadline_id')->constrained('pt_annual_fee_deadlines')->onDelete('cascade');
            $table->foreignId('patent_id')->constrained('pt_patent_tkts')->onDelete('cascade');
            
            // Waiver details
            $table->enum('waiver_type', [
                'full_waiver', 'partial_waiver', 'temporary_waiver', 'administrative_waiver',
                'hardship_waiver', 'small_entity_waiver', 'government_waiver', 'other'
            ])->comment('Type of waiver');
            $table->decimal('waived_amount', 15, 2)->comment('Amount waived');
            $table->string('currency', 3)->default('USD')->comment('Currency of waived amount');
            $table->decimal('waived_amount_usd', 15, 2)->comment('Amount waived in USD');
            
            // Waiver reason and documentation
            $table->text('waiver_reason')->comment('Detailed reason for waiver');
            $table->json('supporting_documents')->nullable()->comment('Supporting document references');
            $table->text('legal_justification')->nullable()->comment('Legal justification for waiver');
            
            // Approval workflow
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->foreignId('requested_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->datetime('approved_at')->nullable()->comment('Date and time of approval');
            $table->text('approval_notes')->nullable()->comment('Notes from approver');
            
            // Effective dates
            $table->date('effective_from')->comment('Waiver effective start date');
            $table->date('effective_until')->nullable()->comment('Waiver effective end date (null = permanent)');
            
            // Metadata
            $table->text('notes')->nullable()->comment('Additional notes');
            $table->json('metadata')->nullable()->comment('Additional metadata');
            
            $table->timestamps();
            
            // Indexes
            $table->index(['deadline_id', 'status'], 'idx_waiver_deadline_status');
            $table->index(['patent_id', 'status'], 'idx_waiver_patent_status');
            $table->index(['status', 'effective_from', 'effective_until'], 'idx_waiver_status_dates');
            $table->index(['requested_by', 'created_at'], 'idx_waiver_requested');
        });

        // 5. Annual Fee Installments Table - Installment payment plans
        Schema::create('pt_annual_fee_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deadline_id')->constrained('pt_annual_fee_deadlines')->onDelete('cascade');
            $table->foreignId('patent_id')->constrained('pt_patent_tkts')->onDelete('cascade');
            
            // Installment plan details
            $table->integer('installment_number')->comment('Installment number (1, 2, 3, etc.)');
            $table->integer('total_installments')->comment('Total number of installments in plan');
            $table->decimal('installment_amount', 15, 2)->comment('Amount for this installment');
            $table->string('currency', 3)->default('USD')->comment('Currency of installment');
            $table->decimal('amount_usd', 15, 2)->comment('Installment amount in USD');
            
            // Due dates
            $table->date('due_date')->comment('Due date for this installment');
            $table->date('grace_period_end')->nullable()->comment('End of grace period');
            
            // Payment tracking
            $table->decimal('amount_paid', 15, 2)->default(0.00)->comment('Amount paid for this installment');
            $table->date('paid_date')->nullable()->comment('Date when installment was paid');
            $table->enum('status', ['pending', 'paid', 'overdue', 'cancelled'])->default('pending');
            
            // Late fees for installments
            $table->decimal('late_fees', 15, 2)->default(0.00)->comment('Late fees for this installment');
            $table->boolean('late_fees_applied')->default(false)->comment('Whether late fees have been applied');
            
            // Metadata
            $table->text('notes')->nullable()->comment('Additional notes');
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            
            $table->timestamps();
            
            // Indexes
            $table->index(['deadline_id', 'installment_number'], 'idx_installment_deadline');
            $table->index(['patent_id', 'due_date'], 'idx_installment_patent_due');
            $table->index(['status', 'due_date'], 'idx_installment_status_due');
            $table->unique(['deadline_id', 'installment_number'], 'idx_installment_unique');
        });

        // 6. Annual Fee Notifications Table - Notification tracking
        Schema::create('pt_annual_fee_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deadline_id')->constrained('pt_annual_fee_deadlines')->onDelete('cascade');
            $table->foreignId('patent_id')->constrained('pt_patent_tkts')->onDelete('cascade');
            
            // Notification details
            $table->enum('notification_type', [
                'due_date_reminder', 'overdue_notice', 'payment_confirmation', 
                'waiver_approved', 'waiver_rejected', 'installment_due', 'final_notice'
            ])->comment('Type of notification');
            $table->enum('channel', ['email', 'sms', 'postal', 'system', 'phone'])->default('email');
            
            // Recipients
            $table->json('recipients')->comment('JSON array of recipient details');
            $table->string('primary_recipient_email', 255)->nullable()->comment('Primary recipient email');
            $table->string('primary_recipient_name', 255)->nullable()->comment('Primary recipient name');
            
            // Content
            $table->string('subject', 500)->nullable()->comment('Notification subject');
            $table->longText('content')->comment('Notification content');
            $table->json('template_data')->nullable()->comment('Data used in template');
            
            // Delivery tracking
            $table->enum('status', ['pending', 'sent', 'delivered', 'failed', 'bounced'])->default('pending');
            $table->datetime('scheduled_at')->nullable()->comment('When notification is scheduled to be sent');
            $table->datetime('sent_at')->nullable()->comment('When notification was actually sent');
            $table->datetime('delivered_at')->nullable()->comment('When notification was delivered');
            
            // Response tracking
            $table->boolean('opened')->default(false)->comment('Whether notification was opened');
            $table->datetime('opened_at')->nullable()->comment('When notification was opened');
            $table->integer('open_count')->default(0)->comment('Number of times opened');
            $table->boolean('clicked')->default(false)->comment('Whether any links were clicked');
            $table->datetime('clicked_at')->nullable()->comment('When first link was clicked');
            
            // Error handling
            $table->text('error_message')->nullable()->comment('Error message if delivery failed');
            $table->json('delivery_details')->nullable()->comment('Additional delivery details');
            
            $table->timestamps();
            
            // Indexes
            $table->index(['deadline_id', 'notification_type'], 'idx_notification_deadline_type');
            $table->index(['patent_id', 'status'], 'idx_notification_patent_status');
            $table->index(['status', 'scheduled_at'], 'idx_notification_status_scheduled');
            $table->index(['primary_recipient_email', 'created_at'], 'idx_notification_recipient');
        });

        // 7. Annual Fee Analytics Table - Analytics and reporting data
        Schema::create('pt_annual_fee_analytics', function (Blueprint $table) {
            $table->id();
            $table->date('analytics_date')->comment('Date for which analytics are calculated');
            $table->foreignId('country_id')->nullable()->constrained('pt_countries')->onDelete('set null');
            $table->enum('patent_type', ['patent', 'utility_model', 'design', 'copyright'])->nullable();
            
            // Financial metrics
            $table->decimal('total_fees_due', 15, 2)->default(0.00)->comment('Total fees due');
            $table->decimal('total_fees_paid', 15, 2)->default(0.00)->comment('Total fees paid');
            $table->decimal('total_fees_overdue', 15, 2)->default(0.00)->comment('Total overdue fees');
            $table->decimal('total_late_fees', 15, 2)->default(0.00)->comment('Total late fees collected');
            $table->decimal('total_waived_amount', 15, 2)->default(0.00)->comment('Total amount waived');
            
            // Count metrics
            $table->integer('total_deadlines')->default(0)->comment('Total number of deadlines');
            $table->integer('paid_deadlines')->default(0)->comment('Number of paid deadlines');
            $table->integer('overdue_deadlines')->default(0)->comment('Number of overdue deadlines');
            $table->integer('waived_deadlines')->default(0)->comment('Number of waived deadlines');
            $table->integer('pending_deadlines')->default(0)->comment('Number of pending deadlines');
            
            // Payment method breakdown
            $table->json('payment_method_breakdown')->nullable()->comment('Breakdown by payment method');
            $table->json('currency_breakdown')->nullable()->comment('Breakdown by currency');
            
            // Time-based metrics
            $table->decimal('average_payment_delay_days', 8, 2)->nullable()->comment('Average days payment is delayed');
            $table->decimal('on_time_payment_rate', 5, 2)->nullable()->comment('Percentage of on-time payments');
            $table->decimal('waiver_rate', 5, 2)->nullable()->comment('Percentage of fees waived');
            
            // Metadata
            $table->json('additional_metrics')->nullable()->comment('Additional calculated metrics');
            $table->boolean('is_daily')->default(true)->comment('Whether this is daily analytics');
            $table->boolean('is_monthly')->default(false)->comment('Whether this is monthly analytics');
            $table->boolean('is_yearly')->default(false)->comment('Whether this is yearly analytics');
            
            $table->timestamps();
            
            // Indexes
            $table->index(['analytics_date', 'country_id', 'patent_type'], 'idx_analytics_date_country_type');
            $table->index(['analytics_date', 'is_daily', 'is_monthly', 'is_yearly'], 'idx_analytics_date_period');
            $table->unique(['analytics_date', 'country_id', 'patent_type', 'is_daily', 'is_monthly', 'is_yearly'], 'idx_analytics_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pt_annual_fee_analytics');
        Schema::dropIfExists('pt_annual_fee_notifications');
        Schema::dropIfExists('pt_annual_fee_installments');
        Schema::dropIfExists('pt_annual_fee_waivers');
        Schema::dropIfExists('pt_annual_fee_payments');
        Schema::dropIfExists('pt_annual_fee_deadlines');
        Schema::dropIfExists('pt_annual_fee_rules');
    }
};
