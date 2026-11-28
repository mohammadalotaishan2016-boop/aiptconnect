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
        Schema::create('pt_utility_model_tkts', function (Blueprint $table) {
            $table->id();
            $table->enum('application_type', ['national', 'international']);
            $table->enum('route', ['direct', 'convention']);
            $table->foreignId('service_type_id')->nullable()->constrained('pt_service_types')->nullOnDelete();
            $table->enum('activity_status', ['open', 'in_progress', 'closed']);
            $table->string('client_ref')->nullable();
            $table->string('aipt_ref')->nullable();
            $table->string('application_title');
            $table->string('filing_no')->nullable();
            $table->date('filing_date')->nullable();
            $table->string('registration_no')->nullable();
            $table->date('registration_date')->nullable();
            $table->decimal('annual_fees', 10, 2)->nullable();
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
        Schema::dropIfExists('pt_utility_model_tkts');
    }
};
