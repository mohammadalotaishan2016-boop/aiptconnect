<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Leave types as data (Leave Types & Allowance Guide), so HR can tune allowances without code changes.
 * `code` is the value stored in hr_leaves.leave_type / hr_leave_balances.leave_type.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hr_leave_types')) {
            return;
        }

        Schema::create('hr_leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name_en');
            $table->string('name_ar');
            $table->enum('category', ['standard', 'family', 'medical', 'academic', 'administrative'])->default('standard');
            // annual: the accrued annual balance; annual_deduct: consumes the annual balance (casual);
            // granted: balance granted by HR per year (comp-off); none: no balance tracking.
            $table->enum('balance_mode', ['annual', 'annual_deduct', 'granted', 'none'])->default('none');
            $table->decimal('yearly_cap', 6, 2)->nullable();
            $table->unsignedInteger('max_per_request')->nullable();
            $table->enum('max_per_request_unit', ['days', 'months'])->default('days');
            // working: Fridays and official holidays are not counted; calendar: every day counts.
            $table->enum('day_count', ['working', 'calendar'])->default('working');
            $table->boolean('is_paid')->default(true);
            $table->boolean('requires_attachment')->default(false);
            $table->boolean('once_per_service')->default(false);
            $table->unsignedInteger('min_service_years')->nullable();
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_leave_types');
    }
};
