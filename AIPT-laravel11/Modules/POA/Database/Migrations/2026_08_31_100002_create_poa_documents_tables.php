<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('poa_templates')) {
            DB::statement('ALTER TABLE poa_templates ENGINE=InnoDB');

            Schema::table('poa_templates', function (Blueprint $table) {
                if (! Schema::hasColumn('poa_templates', 'type_id')) {
                    $table->unsignedBigInteger('type_id')->nullable()->after('template_name');
                }
                if (! Schema::hasColumn('poa_templates', 'layout')) {
                    $table->string('layout', 50)->default('single_column')->after('country_id');
                }
                if (! Schema::hasColumn('poa_templates', 'header_en')) {
                    $table->string('header_en')->nullable()->after('layout');
                }
                if (! Schema::hasColumn('poa_templates', 'header_ar')) {
                    $table->string('header_ar')->nullable()->after('header_en');
                }
                if (! Schema::hasColumn('poa_templates', 'css_styles')) {
                    $table->text('css_styles')->nullable()->after('header_ar');
                }
                if (! Schema::hasColumn('poa_templates', 'is_default')) {
                    $table->boolean('is_default')->default(false)->after('is_active');
                }
            });
        }

        Schema::dropIfExists('poa_template_clauses');

        Schema::create('poa_template_clauses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('template_id');
            $table->unsignedBigInteger('clause_id');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_required')->default(true);
            $table->timestamps();

            $table->foreign('template_id')->references('id')->on('poa_templates')->cascadeOnDelete();
            $table->foreign('clause_id')->references('id')->on('poa_clauses')->cascadeOnDelete();
            $table->unique(['template_id', 'clause_id']);
        });

        Schema::create('poa_documents', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->unsignedBigInteger('type_id');
            $table->unsignedBigInteger('template_id')->nullable();
            $table->string('applicant_name');
            $table->text('applicant_address');
            $table->enum('jointly_or_separately', ['jointly', 'separately'])->nullable();
            $table->unsignedBigInteger('duration_type_id');
            $table->unsignedSmallInteger('duration_years')->nullable();
            $table->longText('rendered_content_en')->nullable();
            $table->longText('rendered_content_ar')->nullable();
            $table->longText('rendered_html_snapshot')->nullable();
            $table->enum('status', ['draft', 'generated', 'signed', 'cancelled'])->default('draft');
            $table->string('source_module', 50)->nullable();
            $table->nullableMorphs('linkable');
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('applicant_id')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('type_id')->references('id')->on('poa_types');
            $table->foreign('template_id')->references('id')->on('poa_templates')->nullOnDelete();
            $table->foreign('duration_type_id')->references('id')->on('poa_duration_types');
            $table->foreign('created_by')->references('id')->on('users');
            $table->index('status');
            $table->index('created_at');
        });

        Schema::create('poa_document_agents', function (Blueprint $table) {
            $table->unsignedBigInteger('document_id');
            $table->unsignedBigInteger('agent_id');
            $table->primary(['document_id', 'agent_id']);
            $table->foreign('document_id')->references('id')->on('poa_documents')->cascadeOnDelete();
            $table->foreign('agent_id')->references('id')->on('poa_agents')->cascadeOnDelete();
        });

        Schema::create('poa_document_actions', function (Blueprint $table) {
            $table->unsignedBigInteger('document_id');
            $table->unsignedBigInteger('action_id');
            $table->primary(['document_id', 'action_id']);
            $table->foreign('document_id')->references('id')->on('poa_documents')->cascadeOnDelete();
            $table->foreign('action_id')->references('id')->on('poa_actions')->cascadeOnDelete();
        });

        Schema::create('poa_document_subjects', function (Blueprint $table) {
            $table->unsignedBigInteger('document_id');
            $table->unsignedBigInteger('subject_matter_id');
            $table->primary(['document_id', 'subject_matter_id']);
            $table->foreign('document_id')->references('id')->on('poa_documents')->cascadeOnDelete();
            $table->foreign('subject_matter_id')->references('id')->on('poa_subject_matters')->cascadeOnDelete();
        });

        Schema::create('poa_document_countries', function (Blueprint $table) {
            $table->unsignedBigInteger('document_id');
            $table->unsignedBigInteger('country_id');
            $table->primary(['document_id', 'country_id']);
            $table->foreign('document_id')->references('id')->on('poa_documents')->cascadeOnDelete();
            $table->foreign('country_id')->references('id')->on('countries')->cascadeOnDelete();
        });

        if (Schema::hasTable('poa_signatures')) {
            DB::statement('ALTER TABLE poa_signatures ENGINE=InnoDB');

            Schema::table('poa_signatures', function (Blueprint $table) {
                if (! Schema::hasColumn('poa_signatures', 'poa_document_id')) {
                    $table->unsignedBigInteger('poa_document_id')->nullable()->after('poa_template_id');
                    $table->foreign('poa_document_id')->references('id')->on('poa_documents')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('poa_signatures') && Schema::hasColumn('poa_signatures', 'poa_document_id')) {
            Schema::table('poa_signatures', function (Blueprint $table) {
                $table->dropForeign(['poa_document_id']);
                $table->dropColumn('poa_document_id');
            });
        }

        Schema::dropIfExists('poa_document_countries');
        Schema::dropIfExists('poa_document_subjects');
        Schema::dropIfExists('poa_document_actions');
        Schema::dropIfExists('poa_document_agents');
        Schema::dropIfExists('poa_documents');
        Schema::dropIfExists('poa_template_clauses');

        if (Schema::hasTable('poa_templates')) {
            Schema::table('poa_templates', function (Blueprint $table) {
                $columns = ['type_id', 'layout', 'header_en', 'header_ar', 'css_styles', 'is_default'];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('poa_templates', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
