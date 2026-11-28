<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration

{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
                 if (!Schema::hasTable('pt_clients')) {

        Schema::create('pt_clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
                        $table->string('email');

            $table->foreignId('country_id')->nullable()->constrained('pt_countries')->nullOnDelete();
            $table->foreignId('type_clients_id')->nullable()->constrained('pt_client_types')->nullOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pt_clients');
    }
};
