<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Normalize existing acc_transactions.role_ranks by adding a 'rank' key where missing.
 * Existing records often have role_ranks like [{"role_id":2,"status":"F"}, ...] without "rank".
 * This migration adds rank = (1-based index) so they follow the same structure as the
 * multi-role-per-step workflow (one role per step for old data).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $rows = DB::table('acc_transactions')
            ->whereNotNull('role_ranks')
            ->where('role_ranks', '!=', '')
            ->get(['id', 'role_ranks']);

        foreach ($rows as $row) {
            $decoded = json_decode($row->role_ranks, true);
            if (!is_array($decoded) || empty($decoded)) {
                continue;
            }

            $needsUpdate = false;
            $normalized = [];
            foreach ($decoded as $index => $entry) {
                if (!is_array($entry) || !isset($entry['role_id'])) {
                    continue;
                }
                if (!isset($entry['rank'])) {
                    $entry['rank'] = $index + 1;
                    $needsUpdate = true;
                }
                $normalized[] = $entry;
            }

            if ($needsUpdate && !empty($normalized)) {
                DB::table('acc_transactions')
                    ->where('id', $row->id)
                    ->update(['role_ranks' => json_encode($normalized)]);
            }
        }
    }

    /**
     * Reverse the migrations (optional: we do not remove rank to avoid breaking new logic).
     */
    public function down(): void
    {
        // Optional: remove 'rank' from all role_ranks to restore old shape.
        // Left no-op so rollback doesn't alter data; uncomment below to strip rank on down.

        /*
        $rows = DB::table('acc_transactions')
            ->whereNotNull('role_ranks')
            ->get(['id', 'role_ranks']);

        foreach ($rows as $row) {
            $decoded = json_decode($row->role_ranks, true);
            if (!is_array($decoded)) continue;

            $changed = false;
            foreach ($decoded as &$entry) {
                if (is_array($entry) && array_key_exists('rank', $entry)) {
                    unset($entry['rank']);
                    $changed = true;
                }
            }
            if ($changed) {
                DB::table('acc_transactions')->where('id', $row->id)
                    ->update(['role_ranks' => json_encode(array_values($decoded))]);
            }
        }
        */
    }
};
