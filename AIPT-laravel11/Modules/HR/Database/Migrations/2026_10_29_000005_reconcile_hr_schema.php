<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brings databases that skipped some HR migrations in line with the code. Every step is guarded,
 * so it is safe on databases that already have some or all of it.
 *
 * - Adds the "director" HR role and hr_departments.director_id.
 * - Adds columns the controllers already read/write (compensations, documents, recruitments,
 *   performances, benefits, work schedules).
 * - Turns enum columns whose values the code has outgrown into VARCHAR. The DB runs in
 *   non-strict mode, so an unknown enum value used to be saved as '' without any error.
 */
return new class extends Migration
{
    /** Enum columns the code writes values outside of; converted to VARCHAR(50). */
    private const LOOSEN = [
        'hr_attendances' => ['status'],
        'hr_benefits' => ['cost_type'],
        'hr_compensations' => ['status'],
        'hr_documents' => ['category', 'status', 'access_level'],
        'hr_employees' => ['employment_type', 'marital_status'],
        'hr_onboardings' => ['status'],
        'hr_payrolls' => ['status'],
        'hr_performances' => ['status'],
        'hr_recruitments' => ['status', 'priority', 'employment_type'],
        'hr_salary_confirmations' => ['payment_method'],
        'hr_training_enrollments' => ['status'],
        'hr_trainings' => ['type', 'status'],
    ];

    public function up(): void
    {
        $this->addDirectorRole();
        $this->addMissingColumns();

        foreach (self::LOOSEN as $table => $columns) {
            foreach ($columns as $column) {
                $this->enumToString($table, $column);
            }
        }
    }

    /**
     * Columns and roles added here may already hold data the old schema cannot represent,
     * so nothing is reverted.
     */
    public function down(): void
    {
        //
    }

    private function addDirectorRole(): void
    {
        $type = $this->columnInfo('hr_employees', 'hr_role')?->COLUMN_TYPE;

        if ($type && str_starts_with($type, 'enum(') && ! str_contains($type, "'director'")) {
            DB::statement("ALTER TABLE hr_employees MODIFY hr_role ENUM('hr_team', 'manager', 'director', 'employee') NOT NULL DEFAULT 'employee'");
        }
    }

    private function addMissingColumns(): void
    {
        $this->addColumns('hr_departments', [
            'director_id' => fn (Blueprint $t) => $t->foreignId('director_id')->nullable()->after('manager_id')
                ->constrained('hr_employees')->nullOnDelete(),
        ]);

        $this->addColumns('hr_compensations', [
            'compensation_type' => fn (Blueprint $t) => $t->string('compensation_type')->nullable()->after('type'),
            'reason' => fn (Blueprint $t) => $t->string('reason')->nullable(),
            'justification' => fn (Blueprint $t) => $t->text('justification')->nullable(),
            'taxable' => fn (Blueprint $t) => $t->boolean('taxable')->default(false),
            'benefits_impact' => fn (Blueprint $t) => $t->string('benefits_impact')->nullable(),
            'created_by' => fn (Blueprint $t) => $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(),
            'updated_by' => fn (Blueprint $t) => $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete(),
        ]);
        if (Schema::hasColumn('hr_compensations', 'compensation_type')) {
            DB::table('hr_compensations')->whereNull('compensation_type')->update(['compensation_type' => DB::raw('`type`')]);
        }

        $this->addColumns('hr_documents', [
            'branch_id' => fn (Blueprint $t) => $t->foreignId('branch_id')->nullable()->after('access_level')
                ->constrained('hr_branches')->nullOnDelete(),
            'document_type' => fn (Blueprint $t) => $t->string('document_type', 50)->nullable()->after('description'),
            'is_public' => fn (Blueprint $t) => $t->boolean('is_public')->default(false)->after('is_confidential'),
            'requires_signature' => fn (Blueprint $t) => $t->boolean('requires_signature')->default(false)->after('requires_acknowledgment'),
            'notes' => fn (Blueprint $t) => $t->text('notes')->nullable()->after('tags'),
            'created_by' => fn (Blueprint $t) => $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(),
            'updated_by' => fn (Blueprint $t) => $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete(),
        ]);

        $this->addColumns('hr_recruitments', [
            'branch_id' => fn (Blueprint $t) => $t->foreignId('branch_id')->nullable()->after('department_id')
                ->constrained('hr_branches')->nullOnDelete(),
        ]);

        $performanceColumns = [];
        foreach (['job_knowledge', 'quality_of_work', 'quantity_of_work', 'communication_skills', 'teamwork',
                  'initiative', 'problem_solving', 'attendance_punctuality', 'goals_achieved', 'goals_missed'] as $name) {
            $performanceColumns[$name] = fn (Blueprint $t) => $t->integer($name)->nullable();
        }
        foreach (['performance_level', 'promotion_readiness', 'salary_recommendation'] as $name) {
            $performanceColumns[$name] = fn (Blueprint $t) => $t->string($name)->nullable();
        }
        foreach (['improvement_areas', 'development_plan', 'training_recommendations', 'comments'] as $name) {
            $performanceColumns[$name] = fn (Blueprint $t) => $t->text($name)->nullable();
        }
        $performanceColumns['created_by'] = fn (Blueprint $t) => $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $performanceColumns['updated_by'] = fn (Blueprint $t) => $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        $this->addColumns('hr_performances', $performanceColumns);

        // Benefits and work schedules are filtered by department and status in the controllers;
        // NULL department = company-wide.
        foreach (['hr_benefits', 'hr_work_schedules'] as $table) {
            $this->addColumns($table, [
                'department_id' => fn (Blueprint $t) => $t->foreignId('department_id')->nullable()
                    ->constrained('hr_departments')->nullOnDelete(),
                'status' => fn (Blueprint $t) => $t->string('status', 30)->default('active'),
            ]);
        }
    }

    /**
     * @param array<string, callable(Blueprint): mixed> $columns
     */
    private function addColumns(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $column => $define) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $define($t));
            }
        }
    }

    private function enumToString(string $table, string $column): void
    {
        $info = $this->columnInfo($table, $column);

        if (! $info || $info->DATA_TYPE !== 'enum') {
            return;
        }

        $sql = "ALTER TABLE `{$table}` MODIFY `{$column}` VARCHAR(50)";
        $sql .= $info->IS_NULLABLE === 'YES' ? ' NULL' : ' NOT NULL';
        if ($info->COLUMN_DEFAULT !== null && strtoupper($info->COLUMN_DEFAULT) !== 'NULL') {
            $sql .= ' DEFAULT ' . DB::getPdo()->quote(trim($info->COLUMN_DEFAULT, "'"));
        }

        DB::statement($sql);
    }

    private function columnInfo(string $table, string $column): ?object
    {
        return DB::selectOne(
            'select DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT from information_schema.COLUMNS
             where TABLE_SCHEMA = database() and TABLE_NAME = ? and COLUMN_NAME = ?',
            [$table, $column]
        );
    }
};
