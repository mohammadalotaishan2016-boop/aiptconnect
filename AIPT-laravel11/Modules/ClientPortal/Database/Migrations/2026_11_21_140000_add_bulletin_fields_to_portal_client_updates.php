<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portal_client_updates', function (Blueprint $table) {
            $table->string('section_label')->nullable()->after('title');
            $table->unsignedBigInteger('country_id')->nullable()->after('section_label');
        });
    }

    public function down(): void
    {
        Schema::table('portal_client_updates', function (Blueprint $table) {
            $table->dropColumn(['section_label', 'country_id']);
        });
    }
};
