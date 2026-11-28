<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrBenefitsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_benefits', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['health_insurance', 'dental_insurance', 'vision_insurance', 'life_insurance', 'retirement_plan', 'paid_time_off', 'tuition_reimbursement', 'transportation', 'meal_allowance', 'other'])->default('other');
            $table->enum('category', ['mandatory', 'optional', 'voluntary'])->default('optional');
            $table->enum('cost_type', ['fixed', 'percentage', 'variable'])->default('fixed');
            $table->decimal('cost_value', 10, 2)->nullable();
            $table->string('currency')->default('USD');
            $table->enum('frequency', ['monthly', 'quarterly', 'annually', 'one_time'])->default('monthly');
            $table->boolean('is_active')->default(true);
            $table->date('effective_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->text('eligibility_criteria')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_active']);
            $table->index(['category', 'cost_type']);
            $table->index(['effective_date', 'expiry_date']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_benefits');
    }
}
