<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_documents', function (Blueprint $table) {
            $table->id();

            $table->bigInteger('attorney_id')->unsigned()->index()->nullable();
            $table->foreign('attorney_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('case_id')->unsigned()->index()->nullable();
            $table->foreign('case_id')->references('id')->on('li_cases')->onDelete('cascade')->onUpdate('cascade');

            $table->string('document_name');
            $table->string('document_type');
            $table->string('file_path');
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade'); 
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
        Schema::dropIfExists('li_documents');
    }
}
