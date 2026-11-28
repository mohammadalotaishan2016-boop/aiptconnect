<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Associate accounts payable: bills (with line items), outgoing payments,
 * per-line payment allocations (partial pay per line, multi-bill remittances).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_associate_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('associate_id')->constrained('associates')->restrictOnDelete();
            $table->string('reference_number', 128)->nullable()->comment('Associate/vendor invoice number');
            $table->date('bill_date');
            $table->date('due_date')->nullable();
            $table->char('currency', 3)->default('USD');
            $table->string('status', 32)->default('received');
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('issuer_branch_id')->nullable()->constrained('acc_issuer_branches')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['associate_id', 'bill_date']);
            $table->index('status');
        });

        Schema::create('acc_associate_bill_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('associate_bill_id')->constrained('acc_associate_bills')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('description', 512);
            $table->decimal('quantity', 18, 4)->default(1);
            $table->decimal('unit_amount', 18, 4)->nullable();
            $table->decimal('line_total', 18, 2);
            /** null = overhead / unallocated until assigned to a client */
            $table->foreignId('acc_client_id')->nullable()->constrained('acc_clients')->nullOnDelete();
            /** optional link when this cost relates to a client invoice */
            $table->foreignId('acc_invoice_id')->nullable()->constrained('acc_invoices')->nullOnDelete();
            $table->timestamps();
            $table->index('associate_bill_id');
            $table->index('acc_client_id');
        });

        Schema::create('acc_associate_payments', function (Blueprint $table) {
            $table->id();
            $table->date('payment_date');
            $table->string('reference', 128)->nullable();
            $table->char('currency', 3)->default('USD');
            $table->decimal('exchange_rate', 18, 6)->default(1);
            $table->decimal('amount', 18, 2);
            $table->string('method', 32);
            $table->foreignId('bank_id')->nullable()->constrained('acc_banks')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('issuer_branch_id')->nullable()->constrained('acc_issuer_branches')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('payment_date');
        });

        Schema::create('acc_associate_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('associate_payment_id')->constrained('acc_associate_payments')->cascadeOnDelete();
            $table->foreignId('associate_bill_line_id')->constrained('acc_associate_bill_lines')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->timestamps();
            $table->unique(['associate_payment_id', 'associate_bill_line_id'], 'assoc_pay_line_unique');
            $table->index('associate_bill_line_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_associate_payment_allocations');
        Schema::dropIfExists('acc_associate_payments');
        Schema::dropIfExists('acc_associate_bill_lines');
        Schema::dropIfExists('acc_associate_bills');
    }
};
