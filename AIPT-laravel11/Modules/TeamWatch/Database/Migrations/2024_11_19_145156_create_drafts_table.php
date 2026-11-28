<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateDraftsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tmw_drafts', function (Blueprint $table) {
            $table->id();
            
            $table->enum('status', ['created','assigned','rejected','sent to cleint','client responded','closed','sent to ligitation'])->default('created');

            //our client data
            $table->bigInteger('related_TKT')->unsigned()->index()->nullable();
            $table->foreign('related_TKT')->references('id')->on('trade_mark_tickets')->onUpdate('cascade');

             //similar data 
             $table->date('publication_date')->nullable();
             $table->date('filing_date')->nullable();
             $table->string('filing_no')->nullable();
             $table->bigInteger('class');
             $table->bigInteger('country_id_similar')->unsigned()->index()->nullable();
             $table->foreign('country_id_similar')->references('id')->on('countries')->onUpdate('cascade');
             $table->string('img_paths')->nullable();
             $table->string('Applicant')->nullable();
             
            //senior data
            $table->date('opposition_date')->nullable();
            $table->bigInteger('opposition_deadline')->nullable();
          
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('assigned_to')->unsigned()->index()->nullable();
            $table->foreign('assigned_to')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            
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
        Schema::dropIfExists('drafts');
    }
}
