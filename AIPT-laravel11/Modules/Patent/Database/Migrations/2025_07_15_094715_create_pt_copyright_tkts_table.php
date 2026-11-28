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
        Schema::create('pt_copyright_tkts', function (Blueprint $table) {
            $table->id();
            $table->string('work_title');
            $table->enum('work_type', ['software', 'literature', 'music']);
            $table->string('client_ref')->nullable();
            $table->string('aipt_ref')->nullable();
            $table->string('filing_no')->nullable();
            $table->date('filing_date')->nullable();
            $table->string('registration_no')->nullable();
            $table->date('registration_date')->nullable();
            $table->enum('activity_status', ['open', 'in_progress', 'closed']);
            $table->foreignId('service_type_id')->nullable()->constrained('pt_service_types')->nullOnDelete();
            $table->foreignId('associate_id')->nullable()->constrained('pt_associates')->nullOnDelete();
            $table->foreignId('procedure_id')->nullable()->constrained('pt_procedures')->nullOnDelete();
            $table->foreignId('methode_id')->nullable()->constrained('pt_methodes')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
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
        Schema::dropIfExists('pt_copyright_tkts');
    }
};
