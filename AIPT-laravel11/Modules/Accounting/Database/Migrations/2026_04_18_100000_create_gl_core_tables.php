<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3: General ledger — fiscal periods, chart of accounts, journal entries (double-entry).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_fiscal_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64);
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_closed')->default(false);
            $table->timestamps();
            $table->index(['start_date', 'end_date']);
        });

        Schema::create('acc_gl_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 255);
            /** asset | liability | equity | revenue | expense */
            $table->string('type', 32);
            $table->foreignId('parent_id')->nullable()->constrained('acc_gl_accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            /** null = shared; set for branch-specific sub-accounts if needed */
            $table->foreignId('issuer_branch_id')->nullable()->constrained('acc_issuer_branches')->nullOnDelete();
            $table->timestamps();
            $table->index(['type', 'is_active']);
            $table->index('issuer_branch_id');
        });

        Schema::create('acc_journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fiscal_period_id')->nullable()->constrained('acc_fiscal_periods')->nullOnDelete();
            $table->date('entry_date');
            $table->string('reference', 64)->nullable();
            $table->string('description', 512)->nullable();
            /** draft | posted | void */
            $table->string('status', 16)->default('draft');
            $table->string('source_type', 64)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('issuer_branch_id')->nullable()->constrained('acc_issuer_branches')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['entry_date', 'status']);
            $table->index(['source_type', 'source_id']);
            $table->index('issuer_branch_id');
        });

        Schema::create('acc_journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('acc_journal_entries')->cascadeOnDelete();
            $table->foreignId('gl_account_id')->constrained('acc_gl_accounts')->restrictOnDelete();
            $table->string('memo', 512)->nullable();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->timestamps();
            $table->index('gl_account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_journal_lines');
        Schema::dropIfExists('acc_journal_entries');
        Schema::dropIfExists('acc_gl_accounts');
        Schema::dropIfExists('acc_fiscal_periods');
    }
};
