<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requirments', function (Blueprint $table) {
            $table->boolean('include_fee_table')->default(true)->after('Requirements');
        });
    }

    public function down(): void
    {
        Schema::table('requirments', function (Blueprint $table) {
            $table->dropColumn('include_fee_table');
        });
    }
};
