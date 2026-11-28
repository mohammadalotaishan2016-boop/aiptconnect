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
    Schema::create('pt_country_details_tkts', function (Blueprint $table) {
        $table->bigIncrements('id');
        $table->unsignedBigInteger('table_id'); // FK to main table
        $table->string('table_type');           // e.g. 'pt_patent_tkts', etc.
        $table->enum('route', ['Validation', 'PCT', 'Regular', 'Local', 'Other'])->nullable();
        $table->string('filing_no')->nullable();
        $table->date('filing_date')->nullable();
        $table->string('priority_no')->nullable();
        $table->date('priority_date')->nullable();
        $table->foreignId('associate_id')->nullable()->constrained('pt_associates')->nullOnDelete();
        $table->foreignId('methode_id')->nullable()->constrained('pt_methodes')->nullOnDelete();
        $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('country_id')->nullable()->constrained('pt_countries')->nullOnDelete();

        
        $table->string('attachment')->nullable()->default(json_encode(['poa' => 0,'doa' => 0, 'correct_Translation' => 0,'priority_Document' => 0 ]));               // File path or JSON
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
        Schema::dropIfExists('pt_country_details_tkts');
    }
};
