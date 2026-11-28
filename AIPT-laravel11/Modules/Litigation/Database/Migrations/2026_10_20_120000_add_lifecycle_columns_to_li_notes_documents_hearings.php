<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * Replaces the overloaded flags used so far:
 *  - li_case_note / li_documents: "attorney_id IS NOT NULL" meant deleted  -> deleted_at / deleted_by
 *  - li_court_hearings: "updated_at IS NOT NULL" meant done              -> completed_at / completed_by
 *
 * attorney_id and updated_at are left untouched so nothing is lost.
 */
class AddLifecycleColumnsToLiNotesDocumentsHearings extends Migration
{
    public function up()
    {
        foreach (['li_case_note', 'li_documents'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable()->after('deleted_at');
                $table->foreign('deleted_by', $tableName . '_deleted_by_foreign')
                    ->references('id')->on('users')->nullOnDelete();
            });

            DB::table($tableName)
                ->whereNotNull('attorney_id')
                ->update([
                    'deleted_at' => DB::raw('COALESCE(updated_at, created_at, NOW())'),
                    'deleted_by' => DB::raw('attorney_id'),
                ]);
        }

        Schema::table('li_court_hearings', function (Blueprint $table) {
            $table->timestamp('completed_at')->nullable()->after('notes');
            $table->unsignedBigInteger('completed_by')->nullable()->after('completed_at');
            $table->foreign('completed_by', 'li_court_hearings_completed_by_foreign')
                ->references('id')->on('users')->nullOnDelete();
        });

        // Who marked a hearing done was never recorded, so completed_by stays null for old rows.
        DB::table('li_court_hearings')
            ->whereNotNull('updated_at')
            ->update(['completed_at' => DB::raw('updated_at')]);
    }

    public function down()
    {
        // Carry any changes made after the migration back into the legacy flags before dropping.
        DB::table('li_court_hearings')
            ->whereNotNull('completed_at')
            ->update(['updated_at' => DB::raw('completed_at')]);

        Schema::table('li_court_hearings', function (Blueprint $table) {
            $table->dropForeign('li_court_hearings_completed_by_foreign');
            $table->dropColumn(['completed_at', 'completed_by']);
        });

        foreach (['li_case_note', 'li_documents'] as $tableName) {
            DB::table($tableName)
                ->whereNotNull('deleted_at')
                ->whereNull('attorney_id')
                ->update(['attorney_id' => DB::raw('COALESCE(deleted_by, added_by)')]);

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropForeign($tableName . '_deleted_by_foreign');
                $table->dropColumn('deleted_by');
                $table->dropSoftDeletes();
            });
        }
    }
}
