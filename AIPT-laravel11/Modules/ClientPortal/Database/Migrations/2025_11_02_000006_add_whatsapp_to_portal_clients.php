<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddWhatsappToPortalClients extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('portal_clients', function (Blueprint $table) {
            $table->string('whatsapp_number')->nullable()->after('phone');
            $table->string('whatsapp_url')->nullable()->after('whatsapp_number')->comment('Custom WhatsApp chat link');
            $table->boolean('whatsapp_enabled')->default(true)->after('whatsapp_url');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('portal_clients', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_number', 'whatsapp_url', 'whatsapp_enabled']);
        });
    }
}

