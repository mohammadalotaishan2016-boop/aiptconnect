<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiRequestLinksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_request_links', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('request_id')->unsigned()->index();
            $table->bigInteger('linked_request_id')->unsigned()->index();
            $table->text('notes')->nullable();
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->timestamps();

            // Note: FK constraints omitted because parent table uses MyISAM engine
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('li_request_links');
    }
}

