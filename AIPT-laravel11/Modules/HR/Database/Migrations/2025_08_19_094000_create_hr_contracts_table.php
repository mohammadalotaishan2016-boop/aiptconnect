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
        Schema::create('hr_contracts', function (Blueprint $table) {
            $table->id();
            
            // Contract Basic Information
            $table->string('contract_number')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('type', ['employment', 'consultancy', 'service', 'partnership', 'nda', 'other'])->default('employment');
            $table->enum('status', ['draft', 'active', 'expired', 'terminated', 'renewed', 'cancelled'])->default('draft');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            
            // Contract Parties
            $table->unsignedBigInteger('employee_id')->nullable(); // For employment contracts
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('position_id')->nullable();
            $table->string('external_party_name')->nullable(); // For non-employment contracts
            $table->string('external_party_type')->nullable(); // company, individual, government, etc.
            $table->string('external_party_contact')->nullable();
            $table->string('external_party_email')->nullable();
            $table->string('external_party_phone')->nullable();
            
            // Contract Terms
            $table->date('start_date');
            $table->date('end_date')->nullable(); // Null for indefinite contracts
            $table->date('probation_end_date')->nullable();
            $table->integer('notice_period_days')->default(30);
            $table->boolean('is_renewable')->default(false);
            $table->integer('renewal_term_months')->nullable();
            $table->integer('max_renewals')->nullable();
            
            // Financial Terms
            $table->decimal('base_salary', 12, 2)->nullable();
            $table->string('salary_currency', 3)->default('USD');
            $table->enum('salary_frequency', ['hourly', 'daily', 'weekly', 'monthly', 'annually'])->default('monthly');
            $table->decimal('bonus_amount', 12, 2)->nullable();
            $table->string('bonus_type')->nullable(); // performance, signing, retention, etc.
            $table->decimal('allowance_amount', 12, 2)->nullable();
            $table->string('allowance_type')->nullable(); // housing, transportation, meal, etc.
            
            // Work Terms
            $table->integer('working_hours_per_week')->nullable();
            $table->string('work_location')->nullable();
            $table->boolean('remote_work_allowed')->default(false);
            $table->integer('remote_work_days_per_week')->nullable();
            $table->text('work_schedule')->nullable();
            $table->text('job_responsibilities')->nullable();
            $table->text('performance_expectations')->nullable();
            
            // Benefits and Perks
            $table->json('benefits_included')->nullable(); // Array of benefit IDs
            $table->text('additional_perks')->nullable();
            $table->boolean('health_insurance')->default(false);
            $table->boolean('dental_insurance')->default(false);
            $table->boolean('vision_insurance')->default(false);
            $table->boolean('life_insurance')->default(false);
            $table->boolean('retirement_plan')->default(false);
            $table->boolean('paid_time_off')->default(false);
            $table->integer('pto_days_per_year')->nullable();
            
            // Legal and Compliance
            $table->text('legal_requirements')->nullable();
            $table->text('compliance_notes')->nullable();
            $table->string('governing_law')->nullable();
            $table->string('jurisdiction')->nullable();
            $table->text('confidentiality_terms')->nullable();
            $table->text('non_compete_terms')->nullable();
            $table->text('intellectual_property_terms')->nullable();
            
            // Contract Management
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('manager_id')->nullable(); // Responsible manager
            $table->text('approval_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            
            // Renewal and Termination
            $table->date('renewal_date')->nullable();
            $table->date('termination_date')->nullable();
            $table->string('termination_reason')->nullable();
            $table->enum('termination_type', ['voluntary', 'involuntary', 'mutual', 'expiration'])->nullable();
            $table->text('termination_notes')->nullable();
            $table->decimal('severance_pay', 12, 2)->nullable();
            
            // Documents and Attachments
            $table->string('contract_file_path')->nullable();
            $table->string('contract_file_name')->nullable();
            $table->string('contract_file_type')->nullable();
            $table->integer('contract_file_size')->nullable();
            $table->json('attachments')->nullable(); // Array of attachment file paths
            
            // Audit and Tracking
            $table->text('change_history')->nullable(); // JSON of contract modifications
            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->boolean('requires_review')->default(false);
            $table->date('next_review_date')->nullable();
            
            // Timestamps
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index(['contract_number']);
            $table->index(['type', 'status']);
            $table->index(['employee_id']);
            $table->index(['department_id']);
            $table->index(['start_date', 'end_date']);
            $table->index(['status', 'end_date']);
            $table->index(['created_by']);
            $table->index(['approved_by']);
            $table->index(['manager_id']);
            
            // Foreign Keys
            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('department_id')->references('id')->on('hr_departments')->onDelete('set null');
            $table->foreign('position_id')->references('id')->on('hr_positions')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('manager_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hr_contracts');
    }
};































