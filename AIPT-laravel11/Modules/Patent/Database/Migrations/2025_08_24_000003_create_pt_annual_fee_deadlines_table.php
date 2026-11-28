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
        Schema::create('pt_annual_fee_deadlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patent_id')->constrained('pt_patent_tkts')->onDelete('cascade');
            $table->foreignId('country_id')->constrained('pt_countries')->onDelete('cascade');
            $table->integer('fee_year')->comment('Year for which this fee is due');
            $table->date('due_date')->comment('Date when fee is due');
            $table->decimal('fee_amount', 10, 2)->comment('Original fee amount');
            $table->string('currency', 3)->default('USD')->comment('Currency for the fee');
            $table->enum('status', ['pending', 'paid', 'overdue', 'waived'])->default('pending');
            $table->date('paid_date')->nullable()->comment('Date when fee was paid');
            $table->decimal('paid_amount', 10, 2)->nullable()->comment('Amount actually paid');
            $table->decimal('late_fees', 10, 2)->default(0.00)->comment('Late fees charged');
            $table->decimal('total_amount_due', 10, 2)->comment('Total amount including late fees');
            $table->foreignId('invoice_id')->nullable()->constrained('acc_invoices')->onDelete('set null');
            $table->text('notes')->nullable()->comment('Additional notes');
            $table->foreignId('added_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['patent_id', 'country_id', 'fee_year']);
            $table->index(['due_date']);
            $table->index(['status']);
            $table->index(['invoice_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pt_annual_fee_deadlines');
    }
};
