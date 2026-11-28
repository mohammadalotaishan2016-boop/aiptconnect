<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('applicants', 'code')) {
            Schema::table('applicants', function (Blueprint $table) {
                $table->string('code', 32)->nullable()->after('name');
            });
        }

        if (!Schema::hasColumn('associates', 'code')) {
            Schema::table('associates', function (Blueprint $table) {
                $table->string('code', 32)->nullable()->after('associate_name');
            });
        }

        if (Schema::hasColumn('clients', 'code')) {
            DB::statement('ALTER TABLE `clients` MODIFY `code` VARCHAR(32) NULL');
        } else {
            Schema::table('clients', function (Blueprint $table) {
                $table->string('code', 32)->nullable()->after('client_name');
            });
        }

        $this->backfill('applicants', 'APP');
        $this->backfill('associates', 'ASC');
        $this->backfill('clients', 'CLT');

        $this->uniqueIfMissing('applicants', 'applicants_code_unique');
        $this->uniqueIfMissing('associates', 'associates_code_unique');
        $this->uniqueIfMissing('clients', 'clients_code_unique');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('applicants', 'applicants_code_unique');
        $this->dropIndexIfExists('associates', 'associates_code_unique');
        $this->dropIndexIfExists('clients', 'clients_code_unique');

        if (Schema::hasColumn('applicants', 'code')) {
            Schema::table('applicants', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }
        if (Schema::hasColumn('associates', 'code')) {
            Schema::table('associates', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }

        // Keep clients.code (it pre-existed); revert type only.
        if (Schema::hasColumn('clients', 'code')) {
            DB::statement('ALTER TABLE `clients` MODIFY `code` INT NULL');
        }
    }

    private function backfill(string $table, string $prefix): void
    {
        $rows = DB::table($table)->select('id', 'code')->orderBy('id')->get();
        $used = [];

        foreach ($rows as $row) {
            $current = trim((string) ($row->code ?? ''));
            $needsNew = $current === '' || isset($used[$current]);

            if (!$needsNew) {
                $used[$current] = true;
                continue;
            }

            $code = sprintf('%s-%06d', $prefix, (int) $row->id);
            $suffix = 0;
            $candidate = $code;
            while (isset($used[$candidate])) {
                $suffix++;
                $candidate = $code . '-' . $suffix;
            }
            $used[$candidate] = true;

            DB::table($table)->where('id', $row->id)->update(['code' => $candidate]);
        }
    }

    private function uniqueIfMissing(string $table, string $index): void
    {
        $exists = collect(DB::select("SHOW INDEX FROM `{$table}`"))
            ->contains(fn ($row) => ($row->Key_name ?? '') === $index);
        if ($exists) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($index) {
            $blueprint->unique('code', $index);
        });
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        $exists = collect(DB::select("SHOW INDEX FROM `{$table}`"))
            ->contains(fn ($row) => ($row->Key_name ?? '') === $index);
        if ($exists) {
            Schema::table($table, function (Blueprint $blueprint) use ($index) {
                $blueprint->dropUnique($index);
            });
        }
    }
};
