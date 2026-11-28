<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPoaPartyToPortalClients extends Migration
{
    public function up()
    {
        Schema::table('portal_clients', function (Blueprint $table) {
            $table->string('applicant_name', 500)->nullable()->after('address');
            $table->text('applicant_address')->nullable()->after('applicant_name');
            $table->string('representative_name')->nullable()->after('applicant_address');
            $table->string('representative_title')->nullable()->after('representative_name');
        });
    }

    public function down()
    {
        Schema::table('portal_clients', function (Blueprint $table) {
            $table->dropColumn([
                'applicant_name',
                'applicant_address',
                'representative_name',
                'representative_title',
            ]);
        });
    }
}
