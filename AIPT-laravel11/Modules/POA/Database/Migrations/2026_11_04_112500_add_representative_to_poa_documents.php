<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('poa_documents')) {
            return;
        }

        Schema::table('poa_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('poa_documents', 'representative_name')) {
                $table->string('representative_name')->nullable()->after('applicant_address_ar');
            }
            if (! Schema::hasColumn('poa_documents', 'representative_title')) {
                $table->string('representative_title')->nullable()->after('representative_name');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('poa_documents')) {
            return;
        }

        Schema::table('poa_documents', function (Blueprint $table) {
            if (Schema::hasColumn('poa_documents', 'representative_title')) {
                $table->dropColumn('representative_title');
            }
            if (Schema::hasColumn('poa_documents', 'representative_name')) {
                $table->dropColumn('representative_name');
            }
        });
    }
};
