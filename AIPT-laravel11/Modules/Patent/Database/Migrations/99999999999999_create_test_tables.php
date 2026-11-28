<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Create essential tables for testing without foreign key constraints
        
        // Patent tickets table
        if (!Schema::hasTable('pt_patent_tkts')) {
            Schema::create('pt_patent_tkts', function (Blueprint $table) {
                $table->id();
                $table->string('application_status')->default('Active');
                $table->unsignedBigInteger('service_type_id')->nullable();
                $table->string('client_ref')->nullable();
                $table->string('aipt_ref')->unique();
                $table->string('application_title');
                $table->string('pct_no')->nullable();
                $table->date('pct_date')->nullable();
                $table->decimal('annual_fees', 10, 2)->default(0);
                $table->date('next_annual_fee_date')->nullable();
                $table->integer('annual_fee_year')->nullable();
                $table->string('annual_fee_status')->default('pending');
                $table->decimal('total_annual_fees_paid', 10, 2)->default(0);
                $table->date('last_annual_fee_paid_date')->nullable();
                $table->unsignedBigInteger('associate_id')->nullable();
                $table->unsignedBigInteger('procedure_id')->nullable();
                $table->unsignedBigInteger('methode_id')->nullable();
                $table->string('attachment')->nullable();
                $table->unsignedBigInteger('added_by')->nullable();
                $table->timestamps();
            });
        }

        // Patent transactions table
        if (!Schema::hasTable('pt_transactions')) {
            Schema::create('pt_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('reference_no')->unique();
                $table->unsignedBigInteger('patent_id');
                $table->unsignedBigInteger('transaction_type_id');
                $table->string('aipt_ref');
                $table->string('country')->nullable();
                $table->decimal('amount', 10, 2);
                $table->decimal('amount_usd', 10, 2);
                $table->string('currency', 3);
                $table->decimal('exchange_rate', 8, 4)->default(1.0000);
                $table->date('transaction_date')->nullable();
                $table->date('deadline')->nullable();
                $table->date('bill_deadline')->nullable();
                $table->text('description')->nullable();
                $table->string('payment_method')->nullable();
                $table->string('transaction_reference')->nullable();
                $table->string('invoice_no')->nullable();
                $table->string('status')->default('pending');
                $table->string('bill_status')->default('not_billed');
                $table->boolean('has_bills')->default(false);
                $table->json('stages')->nullable();
                $table->json('role_ranks')->nullable();
                $table->unsignedBigInteger('created_by');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        // Annual fee deadlines table
        if (!Schema::hasTable('pt_annual_fee_deadlines')) {
            Schema::create('pt_annual_fee_deadlines', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('patent_id');
                $table->unsignedBigInteger('country_id');
                $table->integer('fee_year');
                $table->date('due_date');
                $table->decimal('fee_amount', 10, 2);
                $table->string('currency', 3);
                $table->string('status')->default('pending');
                $table->date('paid_date')->nullable();
                $table->decimal('paid_amount', 10, 2)->nullable();
                $table->decimal('late_fees', 10, 2)->default(0);
                $table->decimal('total_amount_due', 10, 2);
                $table->unsignedBigInteger('invoice_id')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('added_by')->nullable();
                $table->string('client_confirmation_status')->default('pending');
                $table->timestamp('client_confirmation_date')->nullable();
                $table->text('client_confirmation_notes')->nullable();
                $table->integer('reminder_sent_count')->default(0);
                $table->timestamp('last_reminder_sent')->nullable();
                $table->timestamps();
            });
        }

        // Application changes table
        if (!Schema::hasTable('pt_application_changes')) {
            Schema::create('pt_application_changes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('application_id');
                $table->string('application_type');
                $table->string('change_type');
                $table->string('field_name')->nullable();
                $table->text('old_value')->nullable();
                $table->text('new_value')->nullable();
                $table->json('metadata')->nullable();
                $table->string('section')->nullable();
                $table->string('severity')->default('low');
                $table->text('description')->nullable();
                $table->boolean('is_system_change')->default(false);
                $table->string('ip_address')->nullable();
                $table->text('user_agent')->nullable();
                $table->unsignedBigInteger('changed_by');
                $table->timestamp('changed_at');
                $table->timestamps();
            });
        }

        // Patent transaction comments table
        if (!Schema::hasTable('pt_transaction_comments')) {
            Schema::create('pt_transaction_comments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('transaction_id');
                $table->text('comment');
                $table->string('status')->default('public');
                $table->string('file_path')->nullable();
                $table->unsignedBigInteger('added_by');
                $table->timestamps();
            });
        }

        // Annual fee payments table
        if (!Schema::hasTable('pt_annual_fee_payments')) {
            Schema::create('pt_annual_fee_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('deadline_id');
                $table->decimal('amount_paid', 10, 2);
                $table->string('currency', 3);
                $table->decimal('exchange_rate', 8, 4)->default(1.0000);
                $table->decimal('amount_usd', 10, 2);
                $table->date('payment_date');
                $table->string('payment_method');
                $table->string('transaction_reference')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by');
                $table->timestamps();
            });
        }

        // Fee waivers table
        if (!Schema::hasTable('pt_fee_waivers')) {
            Schema::create('pt_fee_waivers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('deadline_id');
                $table->string('waiver_reason');
                $table->decimal('waiver_amount', 10, 2);
                $table->text('notes')->nullable();
                $table->string('status')->default('pending');
                $table->unsignedBigInteger('requested_by');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        // Fee installments table
        if (!Schema::hasTable('pt_fee_installments')) {
            Schema::create('pt_fee_installments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('deadline_id');
                $table->integer('installment_number');
                $table->decimal('amount', 10, 2);
                $table->date('due_date');
                $table->string('status')->default('pending');
                $table->decimal('paid_amount', 10, 2)->default(0);
                $table->date('paid_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // Fee notifications table
        if (!Schema::hasTable('pt_fee_notifications')) {
            Schema::create('pt_fee_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('deadline_id');
                $table->string('notification_type');
                $table->string('sent_to');
                $table->string('sent_via');
                $table->string('subject');
                $table->text('message');
                $table->timestamp('sent_at');
                $table->string('status')->default('sent');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pt_fee_notifications');
        Schema::dropIfExists('pt_fee_installments');
        Schema::dropIfExists('pt_fee_waivers');
        Schema::dropIfExists('pt_annual_fee_payments');
        Schema::dropIfExists('pt_transaction_comments');
        Schema::dropIfExists('pt_application_changes');
        Schema::dropIfExists('pt_annual_fee_deadlines');
        Schema::dropIfExists('pt_transactions');
        Schema::dropIfExists('pt_patent_tkts');
    }
};
