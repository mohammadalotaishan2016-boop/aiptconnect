<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Removes TaskOps OKR feature tables (OKRs were removed from the module).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('task_ops_okr_template_key_results');
        Schema::dropIfExists('task_ops_okr_template_objectives');
        Schema::dropIfExists('task_ops_okr_templates');
        Schema::dropIfExists('task_ops_okr_checkins');
        Schema::dropIfExists('task_ops_key_results');
        Schema::dropIfExists('task_ops_objectives');
        Schema::dropIfExists('task_ops_okr_cycles');
    }

    public function down(): void
    {
        // Intentionally empty: OKR feature removed from the module.
    }
};
