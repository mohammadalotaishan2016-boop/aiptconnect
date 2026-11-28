<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->json('secretary_data_preparation')->nullable()->after('attachments');
        });
    }

    public function down(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->dropColumn('secretary_data_preparation');
        });
    }
};
