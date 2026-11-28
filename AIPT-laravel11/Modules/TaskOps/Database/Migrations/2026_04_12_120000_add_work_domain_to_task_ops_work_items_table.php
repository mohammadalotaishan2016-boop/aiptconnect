<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_ops_work_items', function (Blueprint $table) {
            $table->string('work_domain', 48)->default('general')->after('reference')->index();
        });

        $map = [
            'trademark_ticket' => 'trademarks',
            'patent_ticket' => 'patents',
            'secretary_ticket' => 'secretary',
            'litigation_case' => 'litigation',
        ];

        foreach ($map as $subjectType => $domain) {
            DB::table('task_ops_work_items')
                ->where('subject_type', $subjectType)
                ->update(['work_domain' => $domain]);
        }
    }

    public function down(): void
    {
        Schema::table('task_ops_work_items', function (Blueprint $table) {
            $table->dropColumn('work_domain');
        });
    }
};
