<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Client type drives fee schedule resolution (corporate, individual, other).
     */
    public function up(): void
    {
        Schema::table('acc_clients', function (Blueprint $table) {
            $table->string('client_type', 32)->default('corporate')->after('country_id')
                ->comment('corporate|individual|other - used for fee schedule lookup');
        });
    }

    public function down(): void
    {
        Schema::table('acc_clients', function (Blueprint $table) {
            $table->dropColumn('client_type');
        });
    }
};
