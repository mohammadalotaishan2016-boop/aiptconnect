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
        Schema::create('pt_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no')->unique();
            $table->foreignId('patent_id')->constrained('pt_patent_tkts')->onDelete('cascade');
            $table->foreignId('transaction_type_id')->constrained('actions_type_transactions')->onDelete('restrict');
            $table->enum('target_type', ['clients', 'associates'])->default('clients');
            $table->foreignId('target_id')->nullable(); // client_id or associate_id
            $table->string('country')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('amount_usd', 15, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->decimal('exchange_rate', 10, 4)->default(1.0000);
            $table->date('transaction_date')->nullable();
            $table->date('deadline')->nullable();
            $table->date('bill_deadline')->nullable();
            $table->text('description')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('transaction_reference')->nullable();
            $table->string('invoice_no')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'paid', 'cancelled'])->default('pending');
            $table->enum('bill_status', ['not_billed', 'billed', 'paid'])->default('not_billed');
            $table->boolean('has_bills')->default(false);
            $table->json('stages')->nullable();
            $table->json('role_ranks')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['patent_id', 'status']);
            $table->index(['transaction_date']);
            $table->index(['deadline']);
            $table->index(['country']);
            $table->index(['target_type', 'target_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pt_transactions');
    }
};
