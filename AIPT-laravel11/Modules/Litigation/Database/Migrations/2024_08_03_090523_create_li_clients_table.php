<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiClientsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('email')->unique()->nullable();
            $table->bigInteger('country_id')->unsigned()->index()->nullable();
            $table->foreign('country_id')->references('id')->on('li_countries')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('type_clients_id')->unsigned()->index()->nullable();
            $table->foreign('type_clients_id')->references('id')->on('li_client_types')->onDelete('cascade')->onUpdate('cascade');        
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade'); 
            $table->timestamps();
        });

        $countries = [
            ['client_name' => 'test client', 'email' => '1@q.com','country_id'=>1,'type_clients_id'=>1,'added_by'=>1]
        ];
    
        foreach ($countries as $key => $value) {
            DB::table('li_clients')->insert($value);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('li_clients');
    }
}
