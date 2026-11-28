<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::table('actions_type_transactions', function (Blueprint $table) {
        $table->longText('draft')->nullable()->after('has_bills');
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('actions_type_transactions', function (Blueprint $table) {
            $table->dropColumn('draft');
        });
    }
};
