<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('poa_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('poa_documents', 'applicant_name_ar')) {
                $table->string('applicant_name_ar', 500)->nullable()->after('applicant_name');
            }
            if (! Schema::hasColumn('poa_documents', 'applicant_address_ar')) {
                $table->text('applicant_address_ar')->nullable()->after('applicant_address');
            }
            if (! Schema::hasColumn('poa_documents', 'rendered_payload')) {
                $table->json('rendered_payload')->nullable()->after('rendered_content_ar');
            }
        });
    }

    public function down(): void
    {
        Schema::table('poa_documents', function (Blueprint $table) {
            $drop = array_values(array_filter(
                ['applicant_name_ar', 'applicant_address_ar', 'rendered_payload'],
                fn (string $column) => Schema::hasColumn('poa_documents', $column)
            ));
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
