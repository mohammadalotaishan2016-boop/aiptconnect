<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateFeeManagementTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Fee Categories (e.g., Trademark, Patent, Legal Services, etc.)
        Schema::create('fee_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();
            $table->enum('type', ['official', 'attorney', 'both'])->default('both');
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_active']);
            $table->index('code');
        });

        // Fee Types (e.g., Filing Fee, Renewal Fee, Search Fee, etc.)
        Schema::create('fee_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('fee_categories')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 50);
            $table->text('description')->nullable();
            $table->enum('classification', ['official', 'attorney'])->default('official');
            $table->boolean('is_recurring')->default(false);
            $table->integer('recurring_period_months')->nullable();
            $table->boolean('requires_approval')->default(false);
            $table->boolean('is_taxable')->default(true);
            $table->decimal('tax_percentage', 5, 2)->default(15.00);
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable()->comment('Additional configuration and custom fields');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['category_id', 'code']);
            $table->index(['classification', 'is_active']);
            $table->index('code');
        });

        // Official Fees - Fees paid to government/official bodies
        Schema::create('official_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_type_id')->constrained('fee_types')->cascadeOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->string('jurisdiction')->nullable()->comment('State/Province if applicable');
            $table->string('official_body')->nullable()->comment('Name of the official organization');
            $table->decimal('base_amount', 14, 2);
            $table->string('currency', 3)->default('SAR');
            $table->decimal('exchange_rate', 16, 8)->default(1.00000000);
            $table->decimal('amount_in_sar', 14, 2)->storedAs('base_amount * exchange_rate');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->enum('status', ['draft', 'active', 'archived', 'superseded'])->default('draft');
            $table->foreignId('superseded_by')->nullable()->constrained('official_fees')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->json('conditions')->nullable()->comment('Special conditions or discounts');
            $table->string('reference_number')->nullable()->comment('Official reference or gazette number');
            $table->string('source_url')->nullable()->comment('Link to official source');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['fee_type_id', 'status', 'effective_from']);
            $table->index(['country_id', 'status']);
            $table->index(['effective_from', 'effective_to']);
            $table->index('currency');
        });

        // Attorney Fees - Internal service fees
        Schema::create('attorney_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_type_id')->constrained('fee_types')->cascadeOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->string('service_tier')->nullable()->comment('Standard, Premium, Express, etc.');
            $table->enum('pricing_model', ['fixed', 'hourly', 'percentage', 'tiered', 'custom'])->default('fixed');
            $table->decimal('base_amount', 14, 2);
            $table->string('currency', 3)->default('SAR');
            $table->decimal('exchange_rate', 16, 8)->default(1.00000000);
            $table->decimal('amount_in_sar', 14, 2)->storedAs('base_amount * exchange_rate');
            $table->decimal('minimum_amount', 14, 2)->nullable();
            $table->decimal('maximum_amount', 14, 2)->nullable();
            $table->decimal('hourly_rate', 14, 2)->nullable();
            $table->integer('estimated_hours')->nullable();
            $table->decimal('percentage_rate', 5, 2)->nullable()->comment('For percentage-based pricing');
            $table->json('tiered_pricing')->nullable()->comment('For tiered pricing structure');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->enum('status', ['draft', 'active', 'archived', 'superseded'])->default('draft');
            $table->foreignId('superseded_by')->nullable()->constrained('attorney_fees')->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('terms_and_conditions')->nullable();
            $table->boolean('requires_client_approval')->default(false);
            $table->boolean('is_negotiable')->default(false);
            $table->json('discounts')->nullable()->comment('Volume discounts or special offers');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['fee_type_id', 'status', 'effective_from']);
            $table->index(['country_id', 'status']);
            $table->index(['effective_from', 'effective_to']);
            $table->index(['pricing_model', 'service_tier']);
            $table->index('currency');
        });

        // Fee Schedules - Batch fee configurations for specific scenarios
        Schema::create('fee_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('fee_categories')->nullOnDelete();
            $table->enum('schedule_type', ['standard', 'promotional', 'custom', 'contract'])->default('standard');
            $table->foreignId('client_id')->nullable()->constrained('acc_clients')->nullOnDelete()->comment('For client-specific schedules');
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(0)->comment('Higher priority schedules take precedence');
            $table->json('conditions')->nullable()->comment('Auto-apply conditions');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['schedule_type', 'is_active']);
            $table->index(['valid_from', 'valid_to']);
            $table->index('client_id');
        });

        // Fee Schedule Items - Links fees to schedules
        Schema::create('fee_schedule_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('fee_schedules')->cascadeOnDelete();
            $table->foreignId('official_fee_id')->nullable()->constrained('official_fees')->cascadeOnDelete();
            $table->foreignId('attorney_fee_id')->nullable()->constrained('attorney_fees')->cascadeOnDelete();
            $table->decimal('override_amount', 14, 2)->nullable()->comment('Override the base fee amount');
            $table->decimal('discount_percentage', 5, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('markup_percentage', 5, 2)->default(0);
            $table->decimal('markup_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('schedule_id');
            $table->index('official_fee_id');
            $table->index('attorney_fee_id');
        });

        // Fee History - Audit trail for fee changes
        Schema::create('fee_histories', function (Blueprint $table) {
            $table->id();
            $table->string('model_type')->comment('OfficialFee or AttorneyFee');
            $table->unsignedBigInteger('model_id');
            $table->string('action')->comment('created, updated, activated, deactivated, superseded');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('performed_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('performed_at');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['model_type', 'model_id']);
            $table->index('performed_at');
            $table->index('performed_by');
        });

        // Fee Applications - Track which fees are applied to which transactions
        Schema::create('fee_applications', function (Blueprint $table) {
            $table->id();
            $table->string('related_type')->comment('Invoice, Transaction, Ticket, etc.');
            $table->unsignedBigInteger('related_id');
            $table->foreignId('official_fee_id')->nullable()->constrained('official_fees')->nullOnDelete();
            $table->foreignId('attorney_fee_id')->nullable()->constrained('attorney_fees')->nullOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('fee_schedules')->nullOnDelete();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 14, 2);
            $table->string('currency', 3)->default('SAR');
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_percentage', 5, 2)->default(15.00);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2);
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'applied', 'invoiced', 'paid', 'cancelled'])->default('pending');
            $table->timestamp('applied_at')->nullable();
            $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['related_type', 'related_id']);
            $table->index('status');
            $table->index('applied_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('fee_applications');
        Schema::dropIfExists('fee_histories');
        Schema::dropIfExists('fee_schedule_items');
        Schema::dropIfExists('fee_schedules');
        Schema::dropIfExists('attorney_fees');
        Schema::dropIfExists('official_fees');
        Schema::dropIfExists('fee_types');
        Schema::dropIfExists('fee_categories');
    }
}

