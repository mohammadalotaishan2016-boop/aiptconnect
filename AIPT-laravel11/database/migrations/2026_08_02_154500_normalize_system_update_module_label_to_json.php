<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('system_updates')) {
            return;
        }

        $rows = DB::table('system_updates')->select('id', 'module_label')->get();
        foreach ($rows as $row) {
            $v = $row->module_label;
            if ($v === null || $v === '') {
                continue;
            }

            $decoded = json_decode($v, true);
            if (is_array($decoded)) {
                continue;
            }

            DB::table('system_updates')->where('id', $row->id)->update([
                'module_label' => json_encode([trim((string) $v)]),
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('system_updates')) {
            return;
        }

        $rows = DB::table('system_updates')->select('id', 'module_label')->get();
        foreach ($rows as $row) {
            $decoded = json_decode((string) $row->module_label, true);
            if (!is_array($decoded)) {
                continue;
            }

            DB::table('system_updates')->where('id', $row->id)->update([
                'module_label' => $decoded[0] ?? null,
            ]);
        }
    }
};
