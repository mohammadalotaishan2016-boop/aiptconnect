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
       Schema::create('api_integrations', function (Blueprint $table) {
    $table->id();

    $table->string('name');

    $table->string('api_key', 64)->unique();
    $table->text('public_key')->nullable();
    $table->boolean('is_active')->default(true);

    $table->unsignedInteger('rate_limit')->default(60);

    $table->text('allowed_ips')->nullable();

    $table->timestamp('last_used_at')->nullable();

    $table->timestamps();
               

});
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('api_integrations');
    }
};
