<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('poa_legal_powers')) {
            Schema::create('poa_legal_powers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 80)->unique();
                $table->string('label_en', 1000);
                $table->string('label_ar', 1000)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('poa_document_legal_powers')) {
            Schema::create('poa_document_legal_powers', function (Blueprint $table) {
                $table->unsignedBigInteger('document_id');
                $table->unsignedBigInteger('legal_power_id');
                $table->primary(['document_id', 'legal_power_id']);
                $table->foreign('document_id')->references('id')->on('poa_documents')->cascadeOnDelete();
                $table->foreign('legal_power_id')->references('id')->on('poa_legal_powers')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('poa_document_legal_powers');
        Schema::dropIfExists('poa_legal_powers');
    }
};
