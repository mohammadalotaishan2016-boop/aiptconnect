<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_ops_work_item_domains', function (Blueprint $table) {
            $table->timestamp('done_at')->nullable()->after('domain');
        });
    }

    public function down(): void
    {
        Schema::table('task_ops_work_item_domains', function (Blueprint $table) {
            $table->dropColumn('done_at');
        });
    }
};
