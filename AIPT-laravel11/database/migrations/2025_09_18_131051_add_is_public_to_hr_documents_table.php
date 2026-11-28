<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('hr_documents', function (Blueprint $table) {
            $table->boolean('is_public')->default(false)->after('is_confidential');
            
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('hr_documents', function (Blueprint $table) {
            $table->dropColumn('is_public');
        });
    }
};
