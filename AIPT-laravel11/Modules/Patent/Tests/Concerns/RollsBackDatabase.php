<?php

namespace Modules\Patent\Tests\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Runs a test inside a database transaction that is rolled back in tearDown, and creates the small
 * records most Patent tests need.
 *
 * Only safe for InnoDB tables: rows written to MyISAM tables are NOT removed by the rollback
 * (see SERVICES.md, section 6.3).
 */
trait RollsBackDatabase
{
    /**
     * @param string[] $tables skip the test when one of them is missing
     */
    protected function beginRolledBackTransaction(array $tables): void
    {
        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} missing — the database needs the Patent schema.");
            }
        }

        DB::beginTransaction();
    }

    protected function rollBackTransaction(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
    }

    protected function uniqueRef(string $prefix): string
    {
        return $prefix . '-' . str_replace('.', '', uniqid('', true));
    }

    /**
     * Patent department user (department 1), role 1 unless overridden.
     */
    protected function makeUser(array $attributes = []): User
    {
        $key = str_replace('.', '', uniqid('', true));

        return User::find(DB::table('users')->insertGetId(array_merge([
            'name' => 'Patent Tester', 'username' => 'pt_' . $key, 'gender' => 'male',
            'email' => 'pt_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 1, 'department_id' => 1,
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ], $attributes)));
    }

    protected function makeCountry(string $name): int
    {
        return (int) DB::table('pt_countries')->insertGetId(['name' => $name, 'code' => strtoupper(substr($name, 0, 2))]);
    }

    protected function makeMethod(string $name, int $hasDeadline = 0, string $tableType = 'pt_patent_tkts'): int
    {
        return (int) DB::table('pt_methodes')->insertGetId([
            'methode_name' => $name, 'table_type' => $tableType, 'has_deadline' => $hasDeadline,
        ]);
    }

    protected function makePatent(string $aiptRef, array $attributes = []): int
    {
        return (int) DB::table('pt_patent_tkts')->insertGetId(array_merge([
            'application_title' => 'Test ' . $aiptRef, 'aipt_ref' => $aiptRef, 'application_status' => 'Active',
            'route' => 'PCT', 'created_at' => now(), 'updated_at' => now(),
        ], $attributes));
    }

    protected function makeCountryDetail(int $tableId, int $countryId, array $attributes = []): int
    {
        return (int) DB::table('pt_country_details_tkts')->insertGetId(array_merge([
            'table_id' => $tableId, 'table_type' => 'pt_patent_tkts', 'country_id' => $countryId,
            'client_ref' => '', 'aipt_ref' => '', 'filing_no' => 'F/' . $countryId, 'filing_date' => '2026-01-01',
            'route' => 'PCT', 'created_at' => now(), 'updated_at' => now(),
        ], $attributes));
    }
}
