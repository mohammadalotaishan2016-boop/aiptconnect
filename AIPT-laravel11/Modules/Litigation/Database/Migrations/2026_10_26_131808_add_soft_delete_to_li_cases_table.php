<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('li_cases', 'deleted_at')) {
            // never written by any code, so the existing values are not real deletions
            DB::table('li_cases')->whereNotNull('deleted_at')->update(['deleted_at' => null]);
        } else {
            Schema::table('li_cases', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        Schema::table('li_cases', function (Blueprint $table) {
            $table->unsignedBigInteger('deleted_by')->nullable()->after('deleted_at');
            $table->foreign('deleted_by', 'li_cases_deleted_by_foreign')
                ->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('li_case_audit_logs', function (Blueprint $table) {
            $table->dropForeign('li_case_audit_logs_case_id_foreign');
            $table->foreign('case_id')->references('id')->on('li_cases')->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::table('li_opponent_trademarks', function (Blueprint $table) {
            $table->dropForeign('li_opponent_trademarks_case_id_foreign');
            $table->foreign('case_id')->references('id')->on('li_cases')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('li_opponent_trademarks', function (Blueprint $table) {
            $table->dropForeign('li_opponent_trademarks_case_id_foreign');
            $table->foreign('case_id')->references('id')->on('li_cases')->onDelete('cascade');
        });

        Schema::table('li_case_audit_logs', function (Blueprint $table) {
            $table->dropForeign('li_case_audit_logs_case_id_foreign');
            $table->foreign('case_id')->references('id')->on('li_cases')->onDelete('cascade')->onUpdate('cascade');
        });

        // deleted_at stays: it existed in production before this migration
        Schema::table('li_cases', function (Blueprint $table) {
            $table->dropForeign('li_cases_deleted_by_foreign');
            $table->dropColumn('deleted_by');
        });
    }
};
