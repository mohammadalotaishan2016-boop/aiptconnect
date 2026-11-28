<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('li_cases', function (Blueprint $table) {
            $table->tinyInteger('transrelated')
                  ->default(0)
                  ->comment('0: No trademark, 1: Our office, 2: Opponent')
                  ->after('added_by'); // حط العمود اللي تحب بعده
        });
    }

    public function down(): void
    {
        Schema::table('li_cases', function (Blueprint $table) {
            $table->dropColumn('transrelated');
        });
    }
};
