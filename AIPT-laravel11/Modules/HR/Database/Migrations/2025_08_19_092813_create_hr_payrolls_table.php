<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrPayrollsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_payrolls', function (Blueprint $table) {
            $table->id();
            $table->string('payroll_number')->unique();
            $table->unsignedBigInteger('employee_id');
            $table->string('month_year');
            $table->date('pay_date');
            $table->decimal('basic_salary', 12, 2);
            $table->decimal('gross_salary', 12, 2);
            $table->decimal('net_salary', 12, 2);
            $table->string('currency')->default('USD');
            $table->json('allowances')->nullable();
            $table->json('deductions')->nullable();
            $table->json('overtime')->nullable();
            $table->json('bonuses')->nullable();
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('insurance_amount', 10, 2)->default(0);
            $table->enum('status', ['draft', 'processed', 'paid', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('processed_by')->references('id')->on('hr_employees')->onDelete('set null');
            
            $table->unique(['employee_id', 'month_year']);
            $table->index(['month_year', 'status']);
            $table->index(['pay_date', 'status']);
            $table->index('payroll_number');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_payrolls');
    }
}
