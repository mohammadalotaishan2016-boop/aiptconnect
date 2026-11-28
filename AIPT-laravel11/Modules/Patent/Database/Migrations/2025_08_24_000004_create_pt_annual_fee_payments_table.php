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
        Schema::create('pt_annual_fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deadline_id')->constrained('pt_annual_fee_deadlines')->onDelete('cascade');
            $table->decimal('amount_paid', 10, 2)->comment('Amount paid');
            $table->string('currency', 3)->default('USD')->comment('Currency of payment');
            $table->decimal('exchange_rate', 16, 8)->default(1.00000000)->comment('Exchange rate to USD');
            $table->decimal('amount_usd', 10, 2)->comment('Amount in USD');
            $table->date('payment_date')->comment('Date when payment was made');
            $table->enum('payment_method', ['bank_transfer', 'credit_card', 'cash', 'other'])->default('bank_transfer');
            $table->string('transaction_reference')->nullable()->comment('Bank or payment reference');
            $table->text('notes')->nullable()->comment('Payment notes');
            $table->foreignId('recorded_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
            
            // Indexes
            $table->index(['deadline_id']);
            $table->index(['payment_date']);
            $table->index(['payment_method']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pt_annual_fee_payments');
    }
};
