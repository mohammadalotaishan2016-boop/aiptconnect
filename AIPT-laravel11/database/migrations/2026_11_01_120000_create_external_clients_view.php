<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS external_clients');

        DB::statement(<<<'SQL'
CREATE VIEW external_clients AS
SELECT
    MIN(id) AS id,
    MIN(client_name) AS client_name,
    department
FROM (
    SELECT id, client_name, 'Trademark' AS department
    FROM clients
    WHERE deleted_at IS NULL
      AND client_name IS NOT NULL
      AND TRIM(client_name) <> ''

    UNION

    SELECT id, client_name, 'Litigation' AS department
    FROM li_clients
    WHERE deleted_at IS NULL
      AND client_name IS NOT NULL
      AND TRIM(client_name) <> ''

    UNION

    SELECT id, client_name, 'Patent' AS department
    FROM pt_clients
    WHERE client_name IS NOT NULL
      AND TRIM(client_name) <> ''

    UNION

    SELECT id, name AS client_name, 'Accounting' AS department
    FROM acc_clients
    WHERE deleted_at IS NULL
      AND name IS NOT NULL
      AND TRIM(name) <> ''
) AS sources
GROUP BY LOWER(TRIM(client_name)), department
SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS external_clients');
    }
};
