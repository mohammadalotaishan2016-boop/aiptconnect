<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiRequestMessagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_request_messages', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('request_id')->unsigned()->index();
            $table->enum('sender_type', ['client', 'staff']);
            $table->bigInteger('sender_id')->unsigned()->index()->nullable();
            $table->text('message');
            $table->timestamps();

            // Note: FK constraints omitted because parent table uses MyISAM engine
            // Manual cleanup required if records are deleted
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('li_request_messages');
    }
}



