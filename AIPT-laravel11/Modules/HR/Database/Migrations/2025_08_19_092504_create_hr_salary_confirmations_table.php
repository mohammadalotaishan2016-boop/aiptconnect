<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrSalaryConfirmationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_salary_confirmations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->string('month_year');
            $table->decimal('salary_amount', 12, 2);
            $table->string('currency')->default('USD');
            $table->enum('status', ['pending', 'confirmed', 'disputed'])->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('disputed_at')->nullable();
            $table->text('dispute_reason')->nullable();
            $table->text('notes')->nullable();
            $table->string('bank_transaction_id')->nullable();
            $table->date('payment_date')->nullable();
            $table->enum('payment_method', ['bank_transfer', 'check', 'cash', 'other'])->default('bank_transfer');
            $table->json('salary_breakdown')->nullable();
            $table->json('deductions')->nullable();
            $table->json('bonuses')->nullable();
            $table->boolean('is_processed')->default(false);
            $table->timestamp('processed_at')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('processed_by')->references('id')->on('hr_employees')->onDelete('set null');
            
            $table->unique(['employee_id', 'month_year']);
            $table->index(['month_year', 'status']);
            $table->index(['employee_id', 'status']);
            $table->index('payment_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_salary_confirmations');
    }
}
