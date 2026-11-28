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
        Schema::create('nice_classifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('country_id')->nullable()->comment('NULL = International/Default');
            $table->integer('class_number')->comment('Nice Class 1-45');
            $table->string('language', 10)->default('en')->comment('en, ar, etc.');
            $table->string('title')->comment('Class title');
            $table->text('description')->comment('Class description');
            $table->longText('examples')->nullable()->comment('Comma-separated product examples');
            $table->string('icon', 50)->default('fa-cube')->comment('FontAwesome icon');
            $table->string('color', 20)->default('#007bff')->comment('Display color');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable()->comment('Country-specific notes');
            $table->timestamps();
            
            // Indexes
            $table->index(['country_id', 'class_number', 'language'], 'idx_country_class_lang');
            $table->index('class_number');
            $table->index('country_id');
            
            // Foreign key
            $table->foreign('country_id')->references('id')->on('countries')->onDelete('cascade');
            
            // Unique constraint
            $table->unique(['country_id', 'class_number', 'language'], 'unique_country_class_lang');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('nice_classifications');
    }
};
