<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddMissingColumnsToHrDepartmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('hr_departments', function (Blueprint $table) {
            if (!Schema::hasColumn('hr_departments', 'name')) {
                $table->string('name')->after('id');
            }
            if (!Schema::hasColumn('hr_departments', 'code')) {
                $table->string('code')->unique()->after('name');
            }
            if (!Schema::hasColumn('hr_departments', 'description')) {
                $table->text('description')->nullable()->after('code');
            }
            if (!Schema::hasColumn('hr_departments', 'location')) {
                $table->string('location')->nullable()->after('description');
            }
            if (!Schema::hasColumn('hr_departments', 'status')) {
                $table->enum('status', ['active', 'inactive', 'suspended'])->default('active')->after('location');
            }
            if (!Schema::hasColumn('hr_departments', 'manager_id')) {
                $table->unsignedBigInteger('manager_id')->nullable()->after('status');
            }
            if (!Schema::hasColumn('hr_departments', 'budget')) {
                $table->decimal('budget', 15, 2)->default(0)->after('manager_id');
            }
            if (!Schema::hasColumn('hr_departments', 'headcount')) {
                $table->integer('headcount')->default(0)->after('budget');
            }
            if (!Schema::hasColumn('hr_departments', 'founded_date')) {
                $table->date('founded_date')->nullable()->after('headcount');
            }
            if (!Schema::hasColumn('hr_departments', 'mission')) {
                $table->text('mission')->nullable()->after('founded_date');
            }
            if (!Schema::hasColumn('hr_departments', 'vision')) {
                $table->text('vision')->nullable()->after('mission');
            }
            if (!Schema::hasColumn('hr_departments', 'contact_info')) {
                $table->json('contact_info')->nullable()->after('vision');
            }
            if (!Schema::hasColumn('hr_departments', 'custom_fields')) {
                $table->json('custom_fields')->nullable()->after('contact_info');
            }
            if (!Schema::hasColumn('hr_departments', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Note: Indexes are already created by the original migration
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('hr_departments', function (Blueprint $table) {
            $table->dropColumn([
                'name', 'code', 'description', 'location', 'status', 
                'manager_id', 'budget', 'headcount', 'founded_date',
                'mission', 'vision', 'contact_info', 'custom_fields'
            ]);
            $table->dropSoftDeletes();
        });
    }
}
