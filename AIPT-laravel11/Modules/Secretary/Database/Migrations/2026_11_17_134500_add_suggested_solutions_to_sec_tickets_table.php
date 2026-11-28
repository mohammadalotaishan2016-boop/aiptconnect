<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->json('suggested_solutions')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->dropColumn('suggested_solutions');
        });
    }
};
