<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasPrimary = collect(DB::select("SHOW INDEX FROM poa_types WHERE Key_name = 'PRIMARY'"))->isNotEmpty();
        if (! $hasPrimary) {
            $id = DB::selectOne("SELECT COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'poa_types' AND COLUMN_NAME = 'id'");
            $columnType = (string) ($id->COLUMN_TYPE ?? '');
            if (! preg_match('/^(tinyint|smallint|mediumint|int|bigint)(\(\d+\))?( unsigned)?$/i', $columnType)) {
                throw new RuntimeException('poa_types.id has an unexpected type, so AUTO_INCREMENT was not restored.');
            }
            $nullSql = strtoupper((string) ($id->IS_NULLABLE ?? 'NO')) === 'YES' ? 'NULL' : 'NOT NULL';
            // A primary key without AUTO_INCREMENT stores every new row as id 0, then the next insert
            // fails with Duplicate entry '0' for key 'PRIMARY'.
            DB::statement("ALTER TABLE poa_types MODIFY id {$columnType} {$nullSql} AUTO_INCREMENT, ADD PRIMARY KEY (id)");
        }

        Schema::create('poa_drafts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->longText('body_en');
            $table->longText('body_ar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('added_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('added_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('poa_draft_countries', function (Blueprint $table) {
            $table->unsignedBigInteger('draft_id');
            $table->unsignedBigInteger('country_id');
            $table->primary(['draft_id', 'country_id']);

            $table->foreign('draft_id')->references('id')->on('poa_drafts')->cascadeOnDelete();
            $table->foreign('country_id')->references('id')->on('countries')->cascadeOnDelete();
        });

        Schema::create('poa_country_routes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('country_id')->unique();
            $table->unsignedBigInteger('type_id');
            $table->timestamps();

            $table->foreign('country_id')->references('id')->on('countries')->cascadeOnDelete();
            $table->foreign('type_id')->references('id')->on('poa_types')->cascadeOnDelete();
        });

        Schema::create('poa_batches', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('applicant_name');
            $table->string('applicant_name_ar')->nullable();
            $table->text('applicant_address');
            $table->text('applicant_address_ar')->nullable();
            $table->string('representative_name')->nullable();
            $table->string('representative_title')->nullable();
            $table->string('source_module', 50)->nullable();
            $table->unsignedBigInteger('applicant_id')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('poa_batch_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('batch_id');
            $table->unsignedBigInteger('country_id');
            $table->unsignedBigInteger('type_id');
            $table->unsignedBigInteger('document_id')->nullable();
            $table->timestamps();

            $table->foreign('batch_id')->references('id')->on('poa_batches')->cascadeOnDelete();
            $table->foreign('country_id')->references('id')->on('countries')->cascadeOnDelete();
            $table->foreign('type_id')->references('id')->on('poa_types')->cascadeOnDelete();
            $table->foreign('document_id')->references('id')->on('poa_documents')->nullOnDelete();
            $table->unique(['batch_id', 'country_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poa_batch_items');
        Schema::dropIfExists('poa_batches');
        Schema::dropIfExists('poa_country_routes');
        Schema::dropIfExists('poa_draft_countries');
        Schema::dropIfExists('poa_drafts');
    }
};
