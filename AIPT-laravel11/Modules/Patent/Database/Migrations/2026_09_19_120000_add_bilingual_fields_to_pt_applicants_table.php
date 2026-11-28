<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pt_applicants', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name');
            $table->string('name_ar')->nullable()->after('name_en');
            $table->text('address_en')->nullable()->after('name_ar');
            $table->text('address_ar')->nullable()->after('address_en');
        });

        DB::table('pt_applicants')->whereNotNull('name')->update([
            'name_en' => DB::raw('name'),
        ]);
    }

    public function down(): void
    {
        Schema::table('pt_applicants', function (Blueprint $table) {
            $table->dropColumn(['name_en', 'name_ar', 'address_en', 'address_ar']);
        });
    }
};
