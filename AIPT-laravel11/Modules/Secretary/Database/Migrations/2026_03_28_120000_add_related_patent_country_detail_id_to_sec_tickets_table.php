<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('related_patent_country_detail_id')->nullable()->after('related_patent_id');
            $table->index('related_patent_country_detail_id');
            $table->foreign('related_patent_country_detail_id')
                ->references('id')
                ->on('pt_country_details_tkts')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->dropForeign(['related_patent_country_detail_id']);
            $table->dropColumn('related_patent_country_detail_id');
        });
    }
};
