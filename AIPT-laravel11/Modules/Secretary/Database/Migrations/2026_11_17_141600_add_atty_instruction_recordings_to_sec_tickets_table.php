<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->json('atty_instruction_recordings')->nullable()->after('atty_instructions');
        });
    }

    public function down(): void
    {
        Schema::table('sec_tickets', function (Blueprint $table) {
            $table->dropColumn('atty_instruction_recordings');
        });
    }
};
