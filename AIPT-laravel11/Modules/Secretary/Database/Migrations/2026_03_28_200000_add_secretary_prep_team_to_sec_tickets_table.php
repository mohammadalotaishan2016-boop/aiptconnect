<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->string('secretary_prep_team', 16)->nullable()->after('secretary_data_preparation');
            $table->index('secretary_prep_team');
        });

        // Backfill from existing JSON for tickets already saved
        if (Schema::hasColumn('sec_tickets', 'secretary_data_preparation')) {
            $rows = DB::table('sec_tickets')
                ->whereNotNull('secretary_data_preparation')
                ->get(['id', 'secretary_data_preparation']);

            foreach ($rows as $row) {
                $prep = json_decode($row->secretary_data_preparation, true);
                $team = is_array($prep) ? ($prep['team'] ?? null) : null;
                if (in_array($team, ['clients', 'agents', 'general'], true)) {
                    DB::table('sec_tickets')->where('id', $row->id)->update(['secretary_prep_team' => $team]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->dropIndex(['secretary_prep_team']);
            $table->dropColumn('secretary_prep_team');
        });
    }
};
