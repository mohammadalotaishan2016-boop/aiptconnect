<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_ops_work_item_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_item_id')->constrained('task_ops_work_items')->cascadeOnDelete();
            $table->string('domain', 48);
            $table->timestamps();

            $table->unique(['work_item_id', 'domain'], 'to_wi_dom_wi_dom_unq');
            $table->index('domain', 'to_wi_dom_dom_idx');
        });

        if (Schema::hasColumn('task_ops_work_items', 'work_domain')) {
            foreach (DB::table('task_ops_work_items')->select('id', 'work_domain')->cursor() as $row) {
                $domain = $row->work_domain !== null && $row->work_domain !== ''
                    ? (string) $row->work_domain
                    : 'general';
                DB::table('task_ops_work_item_domains')->insert([
                    'work_item_id' => $row->id,
                    'domain' => $domain,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            Schema::table('task_ops_work_items', function (Blueprint $table) {
                $table->dropColumn('work_domain');
            });
        }
    }

    public function down(): void
    {
        Schema::table('task_ops_work_items', function (Blueprint $table) {
            $table->string('work_domain', 48)->default('general')->after('reference')->index();
        });

        foreach (
            DB::table('task_ops_work_item_domains')
                ->selectRaw('work_item_id, MIN(domain) as domain')
                ->groupBy('work_item_id')
                ->cursor() as $row
        ) {
            DB::table('task_ops_work_items')
                ->where('id', $row->work_item_id)
                ->update(['work_domain' => $row->domain]);
        }

        Schema::dropIfExists('task_ops_work_item_domains');
    }
};
