<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_requests', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->boolean('answred');
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->string('subject');
            $table->text('message');
            $table->text('response');
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('handeled_by')->unsigned()->index()->nullable();
            $table->foreign('handeled_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('related_TKT')->unsigned()->nullable();
            // $table->foreign('related_TKT')->references('id')->on('li_cases')->onDelete('cascade')->onUpdate('cascade');
            $table->index('related_TKT', 'li_requests_related_tkt_foreign');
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
        Schema::dropIfExists('pt_requests');
    }
}
