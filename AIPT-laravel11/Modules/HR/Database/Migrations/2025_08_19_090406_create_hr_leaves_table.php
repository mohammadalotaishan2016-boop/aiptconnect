<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrLeavesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_leaves', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->enum('leave_type', ['vacation', 'sick_leave', 'personal_leave', 'maternity_leave', 'paternity_leave', 'bereavement_leave', 'jury_duty', 'military_leave', 'unpaid_leave', 'other'])->default('vacation');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_days', 5, 2);
            $table->enum('status', ['pending', 'manager_approved', 'hr_approved', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->text('reason');
            $table->text('description')->nullable();
            $table->text('emergency_contact')->nullable();
            $table->string('destination')->nullable();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->unsignedBigInteger('hr_approver_id')->nullable();
            $table->text('approval_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->boolean('is_emergency')->default(false);
            $table->boolean('is_compensatory')->default(false);
            $table->date('compensatory_date')->nullable();
            $table->boolean('half_day')->default(false);
            $table->enum('half_day_type', ['morning', 'afternoon'])->nullable();
            $table->json('attachments')->nullable();
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->json('custom_fields')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->unsignedBigInteger('restored_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('manager_id')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('hr_approver_id')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('approved_by')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('rejected_by')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('updated_by')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('deleted_by')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('restored_by')->references('id')->on('hr_employees')->onDelete('set null');
            
            $table->index(['employee_id', 'status']);
            $table->index(['leave_type', 'status']);
            $table->index(['start_date', 'end_date']);
            $table->index(['status', 'approved_by']);
            $table->index('total_days');
            $table->index(['manager_id', 'status']);
            $table->index(['created_by', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_leaves');
    }
}
