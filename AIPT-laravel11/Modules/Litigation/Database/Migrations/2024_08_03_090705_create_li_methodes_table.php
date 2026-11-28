<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiMethodesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_methodes', function (Blueprint $table) {
            $table->id();
            $table->string('_methode_name');
            $table->string('color');
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
        });

        
        $countries = [
            ['_methode_name' => 'test methode', 'color' => '#6DB80B','added_by'=>1],
            ['_methode_name' => 'test Open', 'color' => '#6DB80B','added_by'=>1],
            ['_methode_name' => 'test Closed', 'color' => '#6DB80B','added_by'=>1],
            ['_methode_name' => 'test Pending', 'color' => '#6DB80B','added_by'=>1],
            ['_methode_name' => 'test Appeal', 'color' => '#6DB80B','added_by'=>1]
           
        ];
    
        foreach ($countries as $key => $value) {
            DB::table('li_methodes')->insert($value);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('li_methodes');
    }
}
