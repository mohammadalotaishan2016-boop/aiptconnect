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
        Schema::create('pt_official_fee_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained('pt_countries')->onDelete('cascade');
            $table->enum('applicant_type', ['corporate', 'individual'])->default('corporate')->comment('Type of applicant: corporate or individual');
            $table->integer('fee_year')->comment('Fee year (1-20)');
            $table->integer('due_date_month')->comment('Month (1-12) when the fee is due');
            $table->decimal('official_fee', 15, 2)->default(0.00)->comment('Official fee amount');
            $table->string('currency', 3)->default('USD')->comment('Currency code');
            $table->enum('status', ['active', 'inactive'])->default('active')->comment('Rule status');
            $table->text('notes')->nullable()->comment('Additional notes');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['country_id', 'applicant_type', 'fee_year']);
            $table->index(['status']);
            $table->unique(['country_id', 'applicant_type', 'fee_year'], 'unique_country_type_year');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pt_official_fee_rules');
    }
};
