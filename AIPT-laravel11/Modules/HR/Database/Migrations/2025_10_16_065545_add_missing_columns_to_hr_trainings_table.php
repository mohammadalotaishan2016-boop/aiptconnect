<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('hr_trainings', function (Blueprint $table) {
            // Check and add department relationship if not exists
            if (!Schema::hasColumn('hr_trainings', 'department_id')) {
                $table->unsignedBigInteger('department_id')->nullable()->after('description');
                $table->foreign('department_id')->references('id')->on('hr_departments')->onDelete('set null');
            }
            
            // Add instructor relationship (separate from varchar instructor field)
            if (!Schema::hasColumn('hr_trainings', 'instructor_id')) {
                $table->unsignedBigInteger('instructor_id')->nullable()->after('instructor');
                $table->foreign('instructor_id')->references('id')->on('hr_employees')->onDelete('set null');
            }
            
            // Add audit fields
            if (!Schema::hasColumn('hr_trainings', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable();
            }
            if (!Schema::hasColumn('hr_trainings', 'updated_by')) {
                $table->unsignedBigInteger('updated_by')->nullable();
            }
            
            // Add missing training fields
            if (!Schema::hasColumn('hr_trainings', 'materials_provided')) {
                $table->text('materials_provided')->nullable()->after('materials');
            }
            if (!Schema::hasColumn('hr_trainings', 'notes')) {
                $table->text('notes')->nullable();
            }
            if (!Schema::hasColumn('hr_trainings', 'format')) {
                $table->string('format')->nullable(); // in_person, virtual, hybrid, self_paced
            }
            if (!Schema::hasColumn('hr_trainings', 'certification_available')) {
                $table->boolean('certification_available')->default(false);
            }
            if (!Schema::hasColumn('hr_trainings', 'ce_credits')) {
                $table->decimal('ce_credits', 5, 2)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('hr_trainings', function (Blueprint $table) {
            if (Schema::hasColumn('hr_trainings', 'department_id')) {
                $table->dropForeign(['department_id']);
                $table->dropColumn('department_id');
            }
            if (Schema::hasColumn('hr_trainings', 'instructor_id')) {
                $table->dropForeign(['instructor_id']);
                $table->dropColumn('instructor_id');
            }
            if (Schema::hasColumn('hr_trainings', 'created_by')) {
                $table->dropColumn('created_by');
            }
            if (Schema::hasColumn('hr_trainings', 'updated_by')) {
                $table->dropColumn('updated_by');
            }
            if (Schema::hasColumn('hr_trainings', 'materials_provided')) {
                $table->dropColumn('materials_provided');
            }
            if (Schema::hasColumn('hr_trainings', 'notes')) {
                $table->dropColumn('notes');
            }
            if (Schema::hasColumn('hr_trainings', 'format')) {
                $table->dropColumn('format');
            }
            if (Schema::hasColumn('hr_trainings', 'certification_available')) {
                $table->dropColumn('certification_available');
            }
            if (Schema::hasColumn('hr_trainings', 'ce_credits')) {
                $table->dropColumn('ce_credits');
            }
        });
    }
};
