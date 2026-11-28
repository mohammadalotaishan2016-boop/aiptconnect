<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poa_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name_en');
            $table->string('name_ar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('poa_agents', function (Blueprint $table) {
            $table->id();
            $table->string('name_en');
            $table->string('name_ar')->nullable();
            $table->string('company_type_en')->nullable();
            $table->string('company_type_ar')->nullable();
            $table->text('address_en');
            $table->text('address_ar')->nullable();
            $table->string('civil_record_no')->nullable();
            $table->unsignedBigInteger('country_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('country_id')->references('id')->on('countries')->nullOnDelete();
            $table->index('is_active');
        });

        Schema::create('poa_actions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('label_en');
            $table->string('label_ar')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('poa_subject_matters', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('label_en');
            $table->string('label_ar')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('poa_duration_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('label_en');
            $table->string('label_ar')->nullable();
            $table->text('text_en');
            $table->text('text_ar')->nullable();
            $table->boolean('requires_years')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('poa_clauses', function (Blueprint $table) {
            $table->id();
            $table->string('clause_key', 80);
            $table->unsignedBigInteger('type_id')->nullable();
            $table->unsignedBigInteger('country_id')->nullable();
            $table->longText('content_en');
            $table->longText('content_ar')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('type_id')->references('id')->on('poa_types')->nullOnDelete();
            $table->foreign('country_id')->references('id')->on('countries')->nullOnDelete();
            $table->index(['clause_key', 'type_id', 'country_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poa_clauses');
        Schema::dropIfExists('poa_duration_types');
        Schema::dropIfExists('poa_subject_matters');
        Schema::dropIfExists('poa_actions');
        Schema::dropIfExists('poa_agents');
        Schema::dropIfExists('poa_types');
    }
};
