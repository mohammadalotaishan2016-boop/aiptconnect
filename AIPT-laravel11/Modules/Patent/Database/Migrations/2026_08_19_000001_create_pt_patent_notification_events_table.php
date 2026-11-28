<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('pt_patent_notification_events')) {
            Schema::create('pt_patent_notification_events', function (Blueprint $table) {
                $table->id();
                $table->string('type', 50);
                $table->unsignedBigInteger('application_id')->nullable();
                // Keep indexed string columns short — utf8mb4 × 255 exceeds MySQL's 1000-byte index limit.
                $table->string('application_type', 64)->default('pt_patent_tkts');
                $table->unsignedBigInteger('deadline_fk_id')->nullable();
                $table->string('title');
                $table->text('message');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_name')->nullable();
                $table->string('actor_role')->nullable();
                $table->string('url')->nullable();
                $table->date('deadline_date')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['type', 'deadline_fk_id'], 'pt_notif_evt_type_deadline_idx');
                $table->index(['application_id', 'application_type'], 'pt_notif_evt_app_idx');
                $table->index('created_at', 'pt_notif_evt_created_idx');
            });
        } else {
            $this->repairEventsTable();
        }

        if (! Schema::hasTable('pt_patent_notification_reads')) {
            Schema::create('pt_patent_notification_reads', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id');
                $table->unsignedBigInteger('user_id');
                $table->string('user_name');
                $table->string('user_role', 64)->nullable();
                $table->timestamp('read_at');
                $table->timestamps();

                $table->unique(['event_id', 'user_id']);
                $table->index('user_role');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pt_patent_notification_reads');
        Schema::dropIfExists('pt_patent_notification_events');
    }

    /**
     * Recover from a failed first run where the table was created but indexes were not.
     */
    private function repairEventsTable(): void
    {
        DB::statement(
            "ALTER TABLE `pt_patent_notification_events`
             MODIFY `application_type` VARCHAR(64) NOT NULL DEFAULT 'pt_patent_tkts'"
        );

        $this->ensureIndex(
            'pt_patent_notification_events',
            'pt_notif_evt_type_deadline_idx',
            ['type', 'deadline_fk_id']
        );
        $this->ensureIndex(
            'pt_patent_notification_events',
            'pt_notif_evt_app_idx',
            ['application_id', 'application_type']
        );
        $this->ensureIndex(
            'pt_patent_notification_events',
            'pt_notif_evt_created_idx',
            ['created_at']
        );
    }

    private function ensureIndex(string $table, string $indexName, array $columns): void
    {
        $exists = DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $indexName)
            ->exists();

        if ($exists) {
            return;
        }

        $columnList = implode('`, `', $columns);
        DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` (`{$columnList}`)");
    }
};
