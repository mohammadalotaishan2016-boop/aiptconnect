<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Attorney fees may be related to a specific client (optional).
     */
    public function up(): void
    {
        Schema::table('acc_service_fees', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('acc_services_id')
                ->comment('When set, this fee applies only to this client');
            $table->foreign('client_id')->references('id')->on('acc_clients')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('acc_service_fees', function (Blueprint $table) {
            $table->dropForeign(['client_id']);
            $table->dropColumn('client_id');
        });
    }
};
