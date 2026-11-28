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
        Schema::create('pt_annual_fee_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained('pt_countries')->onDelete('cascade');
            $table->enum('patent_type', ['patent', 'utility_model', 'design'])->default('patent');
            $table->integer('year_from')->comment('Starting year for this fee rule');
            $table->integer('year_to')->nullable()->comment('Ending year for this fee rule (null = ongoing)');
            $table->decimal('fee_amount', 10, 2)->comment('Fee amount in the specified currency');
            $table->string('currency', 3)->default('USD')->comment('Currency code for the fee');
            $table->string('due_date_rule', 100)->comment('Rule for calculating due date (e.g., "filing_date + 3 years + 6 months")');
            $table->integer('grace_period_days')->default(0)->comment('Grace period in days after due date');
            $table->decimal('late_fee_percentage', 5, 2)->default(0.00)->comment('Late fee as percentage of original fee');
            $table->decimal('late_fee_fixed', 10, 2)->default(0.00)->comment('Fixed late fee amount');
            $table->text('notes')->nullable()->comment('Additional notes about this rule');
            $table->boolean('is_active')->default(true)->comment('Whether this rule is currently active');
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['country_id', 'patent_type', 'year_from']);
            $table->index(['is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pt_annual_fee_rules');
    }
};
