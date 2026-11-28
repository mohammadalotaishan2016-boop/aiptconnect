<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrBenefitEnrollmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_benefit_enrollments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('benefit_id');
            $table->unsignedBigInteger('employee_id');
            $table->date('enrollment_date');
            $table->date('effective_date');
            $table->date('expiry_date')->nullable();
            $table->enum('status', ['pending', 'active', 'inactive', 'rejected', 'cancelled', 'expired'])->default('pending');
            $table->decimal('employer_contribution', 10, 2);
            $table->decimal('employee_contribution', 10, 2);
            $table->decimal('coverage_amount', 15, 2)->nullable();
            $table->decimal('deductible_amount', 10, 2)->nullable();
            $table->decimal('co_pay_amount', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('benefit_id')->references('id')->on('hr_benefits')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('rejected_by')->references('id')->on('hr_employees')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('updated_by')->references('id')->on('hr_employees')->onDelete('set null');
            
            $table->unique(['benefit_id', 'employee_id']);
            $table->index(['employee_id', 'status']);
            $table->index(['benefit_id', 'status']);
            $table->index(['status', 'effective_date']);
            $table->index(['status', 'expiry_date']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_benefit_enrollments');
    }
}
































