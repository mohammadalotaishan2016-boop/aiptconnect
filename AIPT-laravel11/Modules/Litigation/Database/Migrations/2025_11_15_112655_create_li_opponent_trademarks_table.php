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
        Schema::create('li_opponent_trademarks', function (Blueprint $table) {
            $table->id();

            $table->string('reference')->nullable();
            $table->string('opponent_name');
            $table->string('opponent_representative')->nullable();

            $table->unsignedBigInteger('case_id')->nullable()->index();
            $table->foreign('case_id')
                ->references('id')
                ->on('li_cases')
                ->onDelete('cascade');

            $table->unsignedBigInteger('client_id')->nullable()->index();
            $table->foreign('client_id')
                ->references('id')
                ->on('li_clients')
                ->nullOnDelete();

            $table->unsignedBigInteger('associate_id')->nullable()->index();
            $table->foreign('associate_id')
                ->references('id')
                ->on('li_associates')
                ->nullOnDelete();

            $table->unsignedBigInteger('methode_id')->nullable()->index();
            $table->foreign('methode_id')
                ->references('id')
                ->on('li_methodes')
                ->nullOnDelete();

            $table->unsignedBigInteger('procedure_id')->nullable()->index();
            $table->foreign('procedure_id')
                ->references('id')
                ->on('li_procedures')
                ->nullOnDelete();

            $table->unsignedBigInteger('country_id')->nullable()->index();
            $table->foreign('country_id')
                ->references('id')
                ->on('li_countries')
                ->nullOnDelete();

            $table->unsignedBigInteger('assigned_to')->nullable()->index();
            $table->foreign('assigned_to')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->string('class')->nullable();
            $table->string('filing_no')->nullable();
            $table->date('filing_date')->nullable();
            $table->date('next_hearing_date')->nullable();
            $table->date('renewal_date')->nullable();
            $table->string('status_note')->nullable();

            $table->string('logo_path')->nullable();
            $table->string('folder_path')->nullable();
            $table->string('document_link')->nullable();

            $table->unsignedBigInteger('related_trademark_id')->nullable()->index();
            $table->foreign('related_trademark_id')
                ->references('id')
                ->on('trade_mark_tickets')
                ->nullOnDelete();

            $table->text('description')->nullable();
            $table->text('client_comments')->nullable();

            $table->json('meta')->nullable();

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
        Schema::dropIfExists('li_opponent_trademarks');
    }
};
