<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pt_country_details_tkts', function (Blueprint $table) {
            $table->boolean('verify')->default(0)->after('assigned_to');

            $table->foreignId('verify_by')
                ->nullable()
                ->after('verify')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('verify_at')
                ->nullable()
                ->after('verify_by');
        });

        DB::table('pt_country_details_tkts')
            ->where('created_at', '<=', now()->subHours(48))
            ->update([
                'verify'   => 1,
                
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pt_country_details_tkts', function (Blueprint $table) {
            $table->dropForeign(['verify_by']);
            $table->dropColumn([
                'verify',
                'verify_by',
                'verify_at',
            ]);
        });
    }
};