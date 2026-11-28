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

        Schema::create('pt_applicants_fks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('table_id');     // ID of ticket (from any table)
            $table->string('table_type');               // Table name (ex: pt_patent_tkts)
            $table->unsignedBigInteger('pt_applicant_id'); // Related applicant

            // Foreign key فقط للـ applicant
            $table->foreign('pt_applicant_id')
                ->references('id')
                ->on('pt_applicants')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pt_applicants_fks');
    }
};
