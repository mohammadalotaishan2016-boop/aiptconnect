<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hr_departments', function (Blueprint $table) {
            if (! Schema::hasColumn('hr_departments', 'director_id')) {
                $table->unsignedBigInteger('director_id')->nullable()->after('manager_id');
                $table->foreign('director_id')->references('id')->on('hr_employees')->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hr_departments', function (Blueprint $table) {
            if (Schema::hasColumn('hr_departments', 'director_id')) {
                $table->dropForeign(['director_id']);
                $table->dropColumn('director_id');
            }
        });
    }
};
