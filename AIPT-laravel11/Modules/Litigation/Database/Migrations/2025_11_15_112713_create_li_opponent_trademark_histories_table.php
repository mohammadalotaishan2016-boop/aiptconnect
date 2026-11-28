<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_opponent_trademark_histories', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('opponent_trademark_id')->index();
            $table->foreign('opponent_trademark_id')
                ->references('id')
                ->on('li_opponent_trademarks')
                ->onDelete('cascade');

            $table->string('type')->nullable();
            $table->string('status')->nullable();
            $table->text('comment')->nullable();
            $table->string('file_path')->nullable();

            $table->unsignedBigInteger('added_by')->nullable()->index();
            $table->foreign('added_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('li_opponent_trademark_histories');
    }
};
