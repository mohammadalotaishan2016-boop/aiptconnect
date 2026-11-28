<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAddAssociateToCaseTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        
           Schema::table('li_cases', function (Blueprint $table) {
            $table->bigInteger('associate_id')->unsigned()->index()->nullable();
            $table->foreign('associate_id')->references('id')->on('li_associates')->onDelete('cascade')->onUpdate('cascade')->after('description');
            });
       
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
       // Schema::dropIfExists('add_img_to_case');
    }
}
