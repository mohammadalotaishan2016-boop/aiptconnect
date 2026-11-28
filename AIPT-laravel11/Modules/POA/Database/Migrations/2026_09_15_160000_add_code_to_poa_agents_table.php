<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('poa_agents') || Schema::hasColumn('poa_agents', 'code')) {
            return;
        }

        Schema::table('poa_agents', function (Blueprint $table) {
            $table->string('code', 80)->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('poa_agents') || ! Schema::hasColumn('poa_agents', 'code')) {
            return;
        }

        Schema::table('poa_agents', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
