<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enhanced Annual Fees System for Production
     * 
     * This migration adds:
     * - Client confirmation workflow
     * - Transaction integration
     * - Associate/Agent tracking
     * - Enhanced cost breakdown
     * - Currency management
     * - Audit trails
     */
    public function up(): void
    {
        // Enhance pt_annual_fee_deadlines table if columns don't exist
        // Use individual statements to avoid column reference errors
        $tableName = 'pt_annual_fee_deadlines';
        
        // Client Confirmation Workflow
        if (!Schema::hasColumn($tableName, 'client_confirmation_status')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('client_confirmation_status', 20)->default('pending');
            });
        }
        if (!Schema::hasColumn($tableName, 'client_confirmation_sent_at')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->datetime('client_confirmation_sent_at')->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'client_confirmation_responded_at')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->datetime('client_confirmation_responded_at')->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'client_confirmation_by')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('client_confirmation_by', 255)->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'client_instructions')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->text('client_instructions')->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'client_decline_reason')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->text('client_decline_reason')->nullable();
            });
        }
        
        // Cost Breakdown
        if (!Schema::hasColumn($tableName, 'official_fee')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('official_fee', 15, 2)->default(0);
            });
        }
        if (!Schema::hasColumn($tableName, 'agent_fee')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('agent_fee', 15, 2)->default(0);
            });
        }
        if (!Schema::hasColumn($tableName, 'service_fee')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('service_fee', 15, 2)->default(0);
            });
        }
        if (!Schema::hasColumn($tableName, 'surcharge')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('surcharge', 15, 2)->default(0);
            });
        }
        if (!Schema::hasColumn($tableName, 'discount_amount')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('discount_amount', 15, 2)->default(0);
            });
        }
        if (!Schema::hasColumn($tableName, 'discount_reason')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('discount_reason', 255)->nullable();
            });
        }
        
        // Currency Management
        if (!Schema::hasColumn($tableName, 'local_currency')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('local_currency', 3)->default('USD');
            });
        }
        if (!Schema::hasColumn($tableName, 'local_amount')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('local_amount', 15, 2)->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'exchange_rate_date')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->date('exchange_rate_date')->nullable();
            });
        }
        
        // Associate/Agent Tracking
        if (!Schema::hasColumn($tableName, 'associate_id')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('associate_id')->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'agent_reference')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('agent_reference', 100)->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'agent_due_date')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->date('agent_due_date')->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'agent_paid_date')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->date('agent_paid_date')->nullable();
            });
        }
        
        // Transaction Integration
        if (!Schema::hasColumn($tableName, 'transaction_id')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('transaction_id')->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'billing_status')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('billing_status', 20)->default('not_billed');
            });
        }
        
        // Grace Period and Deadlines
        if (!Schema::hasColumn($tableName, 'final_deadline')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->date('final_deadline')->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'reinstatement_deadline')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->date('reinstatement_deadline')->nullable();
            });
        }
        
        // Filing Information
        if (!Schema::hasColumn($tableName, 'filing_no')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('filing_no', 100)->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'grant_date')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->date('grant_date')->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'grant_no')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('grant_no', 100)->nullable();
            });
        }
        
        // Priority Level
        if (!Schema::hasColumn($tableName, 'priority')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('priority', 20)->default('medium');
            });
        }
        
        // Reminder Tracking
        if (!Schema::hasColumn($tableName, 'reminder_90_days')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('reminder_90_days')->default(false);
            });
        }
        if (!Schema::hasColumn($tableName, 'reminder_60_days')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('reminder_60_days')->default(false);
            });
        }
        if (!Schema::hasColumn($tableName, 'reminder_30_days')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('reminder_30_days')->default(false);
            });
        }
        if (!Schema::hasColumn($tableName, 'reminder_14_days')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('reminder_14_days')->default(false);
            });
        }
        if (!Schema::hasColumn($tableName, 'reminder_7_days')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('reminder_7_days')->default(false);
            });
        }
        
        // Audit Trail
        if (!Schema::hasColumn($tableName, 'updated_by')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('updated_by')->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'last_action')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('last_action', 100)->nullable();
            });
        }
        if (!Schema::hasColumn($tableName, 'last_action_at')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->datetime('last_action_at')->nullable();
            });
        }

        // Create Annual Fee Client Communications table
        if (!Schema::hasTable('pt_annual_fee_client_communications')) {
            Schema::create('pt_annual_fee_client_communications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('deadline_id');
                $table->unsignedBigInteger('patent_id');
                
                // Communication Type
                $table->enum('communication_type', [
                    'confirmation_request', 'reminder', 'payment_notice', 
                    'overdue_notice', 'grace_period_notice', 'final_notice',
                    'payment_confirmation', 'renewal_complete', 'decline_acknowledgment'
                ]);
                
                // Recipients
                $table->string('sent_to_email', 255)->nullable();
                $table->string('sent_to_name', 255)->nullable();
                $table->string('cc_emails', 500)->nullable();
                
                // Content
                $table->string('subject', 500);
                $table->longText('body');
                $table->json('attachments')->nullable();
                
                // Response Tracking
                $table->enum('status', ['pending', 'sent', 'delivered', 'opened', 'responded', 'failed'])->default('pending');
                $table->datetime('sent_at')->nullable();
                $table->datetime('delivered_at')->nullable();
                $table->datetime('opened_at')->nullable();
                $table->datetime('responded_at')->nullable();
                $table->text('response_content')->nullable();
                $table->string('response_by', 255)->nullable();
                
                // Metadata
                $table->text('error_message')->nullable();
                $table->unsignedBigInteger('sent_by');
                $table->timestamps();
                
                // Indexes
                $table->index(['deadline_id', 'communication_type'], 'idx_afcc_deadline_type');
                $table->index(['patent_id', 'created_at'], 'idx_afcc_patent_created');
                $table->index(['status', 'sent_at'], 'idx_afcc_status_sent');
                
                // Foreign keys
                $table->foreign('deadline_id')->references('id')->on('pt_annual_fee_deadlines')->onDelete('cascade');
                $table->foreign('patent_id')->references('id')->on('pt_patent_tkts')->onDelete('cascade');
                $table->foreign('sent_by')->references('id')->on('users')->onDelete('restrict');
            });
        }

        // Create Annual Fee History/Audit Log table
        if (!Schema::hasTable('pt_annual_fee_history')) {
            Schema::create('pt_annual_fee_history', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('deadline_id');
                
                // Action Details
                $table->string('action', 100);
                $table->string('field_changed', 100)->nullable();
                $table->text('old_value')->nullable();
                $table->text('new_value')->nullable();
                $table->text('description')->nullable();
                
                // User and Context
                $table->unsignedBigInteger('performed_by');
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                
                $table->timestamps();
                
                // Indexes
                $table->index(['deadline_id', 'created_at'], 'idx_afh_deadline_created');
                $table->index(['performed_by', 'created_at'], 'idx_afh_performer_created');
                $table->index(['action', 'created_at'], 'idx_afh_action_created');
                
                // Foreign keys
                $table->foreign('deadline_id')->references('id')->on('pt_annual_fee_deadlines')->onDelete('cascade');
                $table->foreign('performed_by')->references('id')->on('users')->onDelete('restrict');
            });
        }

        // Create Annual Fee Country Rules table for accurate fee calculations
        if (!Schema::hasTable('pt_annual_fee_country_rules')) {
            Schema::create('pt_annual_fee_country_rules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('country_id');
                
                // Fee Configuration
                $table->enum('patent_type', ['patent', 'utility_model', 'design'])->default('patent');
                $table->integer('year_number')->comment('Annuity year (1, 2, 3... 20)');
                $table->decimal('official_fee', 15, 2)->comment('Official government fee');
                $table->string('fee_currency', 3)->default('USD');
                
                // Due Date Calculation
                $table->enum('due_date_basis', ['filing_date', 'grant_date', 'priority_date'])->default('filing_date');
                $table->integer('due_month_offset')->default(12)->comment('Months from basis date');
                $table->integer('due_day')->nullable()->comment('Specific day of month if required');
                
                // Grace Period
                $table->integer('grace_period_days')->default(0);
                $table->decimal('grace_period_surcharge_percent', 5, 2)->default(0);
                $table->decimal('grace_period_surcharge_fixed', 15, 2)->default(0);
                
                // Late Payment / Reinstatement
                $table->integer('late_payment_days')->default(0);
                $table->decimal('late_payment_surcharge_percent', 5, 2)->default(0);
                $table->decimal('late_payment_surcharge_fixed', 15, 2)->default(0);
                
                // Entity Discounts
                $table->decimal('small_entity_discount', 5, 2)->default(0)->comment('Percentage discount');
                $table->decimal('micro_entity_discount', 5, 2)->default(0)->comment('Percentage discount');
                
                // Status
                $table->boolean('is_active')->default(true);
                $table->date('effective_from')->nullable();
                $table->date('effective_until')->nullable();
                $table->text('notes')->nullable();
                
                $table->timestamps();
                
                // Indexes
                $table->unique(['country_id', 'patent_type', 'year_number', 'effective_from'], 'unique_country_type_year');
                $table->index(['country_id', 'is_active']);
                
                // Foreign key
                $table->foreign('country_id')->references('id')->on('pt_countries')->onDelete('cascade');
            });
        }

        // Add indexes for better performance - wrapped in try-catch
        try {
            $indexes = collect(DB::select("SHOW INDEX FROM pt_annual_fee_deadlines"))->pluck('Key_name')->unique();
            
            if (!$indexes->contains('idx_client_confirmation')) {
                Schema::table('pt_annual_fee_deadlines', function (Blueprint $table) {
                    $table->index(['client_confirmation_status', 'due_date'], 'idx_client_confirmation');
                });
            }
            if (!$indexes->contains('idx_billing_status')) {
                Schema::table('pt_annual_fee_deadlines', function (Blueprint $table) {
                    $table->index(['billing_status', 'due_date'], 'idx_billing_status');
                });
            }
            if (!$indexes->contains('idx_priority_due')) {
                Schema::table('pt_annual_fee_deadlines', function (Blueprint $table) {
                    $table->index(['priority', 'due_date'], 'idx_priority_due');
                });
            }
        } catch (\Exception $e) {
            // Indexes may already exist or columns not ready - skip
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop new tables
        Schema::dropIfExists('pt_annual_fee_country_rules');
        Schema::dropIfExists('pt_annual_fee_history');
        Schema::dropIfExists('pt_annual_fee_client_communications');
        
        // Note: Columns added to pt_annual_fee_deadlines are not dropped to prevent data loss
        // In production, you may want to manually remove these columns if needed
    }
};

