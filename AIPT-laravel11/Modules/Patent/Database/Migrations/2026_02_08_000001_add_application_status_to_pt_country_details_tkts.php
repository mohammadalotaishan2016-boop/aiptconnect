<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pt_country_details_tkts', function (Blueprint $table) {
            if (!Schema::hasColumn('pt_country_details_tkts', 'application_status')) {
                $table->enum('application_status', [
                    'Active',
                    'Under filing',
                    'Closed',
                    'Transferred',
                    'Rejected',
                    'Inactive',
                    'Abandon',
                    'Inquiry',
                    '*****'
                ])->nullable()->after('route');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pt_country_details_tkts', function (Blueprint $table) {
            if (Schema::hasColumn('pt_country_details_tkts', 'application_status')) {
                $table->dropColumn('application_status');
            }
        });
    }
};
