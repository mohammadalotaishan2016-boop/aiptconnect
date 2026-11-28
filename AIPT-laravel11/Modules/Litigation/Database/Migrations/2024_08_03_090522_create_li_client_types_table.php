<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiClientTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_client_types', function (Blueprint $table) {
            $table->id();
            $table->string('type_client_name');
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
        });

        $countries = [
            ['type_client_name' => 'corporate', 'added_by' => '1'],
            ['type_client_name' => 'individual', 'added_by' => '1'],
            ['type_client_name' => 'others', 'added_by' => '1']
           
        ];
    
        foreach ($countries as $key => $value) {
            DB::table('li_client_types')->insert($value);
        }

    }

    
    

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('li_client_types');
    }
}
